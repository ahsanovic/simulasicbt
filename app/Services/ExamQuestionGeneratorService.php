<?php

namespace App\Services;

use App\Enums\SubjectCode;
use App\Models\Material;
use App\Models\Question;
use App\Support\QuestionPool;
use App\Support\TiuQuota;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

class ExamQuestionGeneratorService
{
    public const TOTAL_QUESTIONS = 110;

    /** @var array<string, int> */
    public const COUNTS_BY_SUBJECT = [
        SubjectCode::Twk->value => 30,
        SubjectCode::Tiu->value => 35,
        SubjectCode::Tkp->value => 45,
    ];

    /** @var list<SubjectCode> */
    public const SUBJECT_ORDER = [
        SubjectCode::Twk,
        SubjectCode::Tiu,
        SubjectCode::Tkp,
    ];

    /**
     * @return array<string, array{required: int, available: int}>
     */
    public function availability(string $difficulty = 'all', int|array|null $editions = null): array
    {
        $editionIds = $this->editionIds($editions);
        $result = [];

        foreach (self::SUBJECT_ORDER as $code) {
            $required = self::COUNTS_BY_SUBJECT[$code->value];
            $result[$code->value] = [
                'required' => $required,
                'available' => $this->baseQuery($code, $difficulty, $editionIds)->count(),
            ];
        }

        return $result;
    }

    /**
     * Each subject block is spread over the sub-materi (and difficulties) in
     * proportion to the bank, and questions in $avoidIds (already seen by this
     * user) are only used when the unseen ones run out.
     *
     * @param  list<int>  $avoidIds
     * @return Collection<int, int> question IDs in exam order
     */
    public function generate(string $difficulty = 'all', int|array|null $editions = null, array $avoidIds = []): Collection
    {
        $editionIds = $this->editionIds($editions);
        $picked = $this->pickFromPool($difficulty, $editionIds, $avoidIds) ?? $this->pickFromDatabase($difficulty, $editionIds, $avoidIds);
        $sortOrder = 1;

        return collect($picked)
            ->flatten()
            ->map(function ($id) use (&$sortOrder) {
                return ['id' => (int) $id, 'sort_order' => $sortOrder++];
            })
            ->values();
    }

    public function assertSufficientQuestions(string $difficulty = 'all', int|array|null $editions = null): void
    {
        $errors = [];

        foreach ($this->availability($difficulty, $editions) as $code => $stats) {
            if ($stats['available'] < $stats['required']) {
                $errors['difficulty'] = $this->insufficientMessage(SubjectCode::from($code), $stats['available'], $stats['required']);
                break;
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /**
     * Random IDs per subject from the shared cached pools: no ORDER BY RAND()
     * over the bank for every participant who presses "Mulai". The pick is
     * re-checked against the database in one indexed query; null (use the
     * database) when the pool is off, unreachable, too small or stale.
     *
     * @return list<list<int>>|null
     */
    /**
     * One edition id, a list of them (a mix) or none (every active question),
     * as a sorted list without duplicates.
     *
     * @return list<int>
     */
    private function editionIds(int|array|null $editions): array
    {
        $ids = array_values(array_unique(array_filter(array_map('intval', (array) $editions))));
        sort($ids);

        return $ids;
    }

    private function pickFromPool(string $difficulty, array $editionIds, array $avoidIds = []): ?array
    {
        $picked = [];

        foreach (self::SUBJECT_ORDER as $code) {
            $required = self::COUNTS_BY_SUBJECT[$code->value];
            $pool = QuestionPool::map('skd', "{$code->value}:{$difficulty}:e".($editionIds === [] ? 'all' : implode('-', $editionIds)), fn () => $this->groupMap($code, $difficulty, $editionIds));

            if ($pool === null || count($pool) < $required) {
                return null; // the database path gives the exact "bank too small" answer
            }

            $picked[] = $this->drawBlock($code, $pool, $required, $avoidIds);
        }

        // Every pick must still be active, of the requested difficulty and of
        // the subject block it was drawn for: a bulk update that skipped the
        // model events (e.g. a question moved to another subject) leaves the
        // cached pool stale.
        $subjectOf = Question::query()
            ->join('subjects', 'subjects.id', '=', 'questions.subject_id')
            ->whereKey(array_merge(...$picked))
            ->where('questions.is_active', true)
            ->when($difficulty !== 'all', fn ($query) => $query->where('questions.difficulty', $difficulty))
            ->when($editionIds !== [], fn ($query) => $query->whereExists(fn ($edition) => $edition
                ->selectRaw('1')
                ->from('edition_question')
                ->whereColumn('edition_question.question_id', 'questions.id')
                ->whereIn('edition_question.edition_id', $editionIds)))
            ->pluck('subjects.code', 'questions.id');

        foreach (self::SUBJECT_ORDER as $block => $code) {
            foreach ($picked[$block] as $id) {
                if (($subjectOf[$id] ?? null) !== $code->value) {
                    QuestionPool::bust('skd');

                    return null;
                }
            }
        }

        return $picked;
    }

    /**
     * The original pick: only the IDs (not every question's content), and the
     * bank is checked from what it picked, so no separate COUNT is needed.
     *
     * @return list<list<int>>
     */
    private function pickFromDatabase(string $difficulty, array $editionIds, array $avoidIds = []): array
    {
        $picked = [];

        foreach (self::SUBJECT_ORDER as $code) {
            $required = self::COUNTS_BY_SUBJECT[$code->value];

            $groups = $this->groupMap($code, $difficulty, $editionIds);

            if (count($groups) < $required) {
                throw ValidationException::withMessages([
                    'difficulty' => $this->insufficientMessage($code, count($groups), $required),
                ]);
            }

            $picked[] = $this->drawBlock($code, $groups, $required, $avoidIds);
        }

        return $picked;
    }

    /**
     * question id => "material|difficulty" for the active bank of one subject.
     * Questions without a material share the group "0".
     *
     * @return array<int, string>
     */
    private function groupMap(SubjectCode $code, string $difficulty, array $editionIds): array
    {
        $map = [];

        foreach ($this->baseQuery($code, $difficulty, $editionIds)->toBase()->get(['questions.id', 'questions.material_id', 'questions.difficulty']) as $row) {
            $map[(int) $row->id] = ((int) $row->material_id).'|'.$row->difficulty;
        }

        return $map;
    }

    /**
     * One subject block. TIU has a fixed number of questions per sub-materi, in
     * a fixed order; TWK and TKP are spread over the bank in proportion.
     *
     * @param  array<int, string>  $groups
     * @param  list<int>  $avoidIds
     * @return list<int>
     */
    private function drawBlock(SubjectCode $code, array $groups, int $required, array $avoidIds): array
    {
        if ($code !== SubjectCode::Tiu) {
            return QuestionPool::sampleBalanced($groups, $required, $avoidIds);
        }

        $slugs = Material::query()
            ->join('subjects', 'subjects.id', '=', 'materials.subject_id')
            ->where('subjects.code', SubjectCode::Tiu->value)
            ->pluck('materials.slug', 'materials.id')
            ->all();

        return TiuQuota::pick($groups, $slugs, $required, $avoidIds);
    }

    private function insufficientMessage(SubjectCode $code, int $available, int $required): string
    {
        return "Bank soal {$code->label()} tidak cukup. Tersedia {$available} soal, dibutuhkan {$required}.";
    }

    private function baseQuery(SubjectCode $code, string $difficulty, array $editionIds = [])
    {
        return Question::query()
            ->where('is_active', true)
            ->when($editionIds !== [], fn ($query) => $query->whereHas('editions', fn ($edition) => $edition->whereIn('editions.id', $editionIds)))
            ->whereHas('subject', fn ($query) => $query->where('code', $code))
            ->when($difficulty !== 'all', fn ($query) => $query->where('difficulty', $difficulty));
    }
}
