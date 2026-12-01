<?php

namespace App\Services;

use App\Models\Edition;
use App\Support\QuestionPool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Creates editions and moves questions in and out of them. Questions are only
 * linked, never copied or deleted, so old editions keep their questions.
 */
class EditionService
{
    /** Pivot table and key per question bank. */
    private const BANKS = [
        'skd' => ['table' => 'edition_question', 'key' => 'question_id'],
        'skb' => ['table' => 'edition_skb_question', 'key' => 'skb_question_id'],
    ];

    public function create(int $year, int $sequence, ?Edition $copyFrom = null): Edition
    {
        if ($year < 2000 || $year > 2100 || $sequence < 1) {
            throw ValidationException::withMessages(['year' => 'Tahun harus 2000-2100 dan urutan minimal 1.']);
        }

        if (Edition::query()->where('year', $year)->where('sequence', $sequence)->exists()) {
            throw ValidationException::withMessages(['sequence' => "Edisi {$year}-{$sequence} sudah ada."]);
        }

        $edition = DB::transaction(function () use ($year, $sequence, $copyFrom) {
            $edition = Edition::query()->create(['year' => $year, 'sequence' => $sequence]);

            if ($copyFrom !== null) {
                DB::statement('INSERT INTO edition_question (edition_id, question_id) SELECT ?, question_id FROM edition_question WHERE edition_id = ?', [$edition->id, $copyFrom->id]);
                DB::statement('INSERT INTO edition_skb_question (edition_id, skb_question_id) SELECT ?, skb_question_id FROM edition_skb_question WHERE edition_id = ?', [$edition->id, $copyFrom->id]);
            }

            return $edition;
        });

        $this->bustPools();

        return $edition;
    }

    public function archive(Edition $edition): void
    {
        $edition->update(['archived_at' => now()]);
        $this->bustPools();
    }

    public function restore(Edition $edition): void
    {
        $edition->update(['archived_at' => null]);
        $this->bustPools();
    }

    /** An edition nobody uses can go; its question links go with it, the questions stay. */
    public function delete(Edition $edition): void
    {
        if ($edition->events()->exists()) {
            throw ValidationException::withMessages(['edition' => "Edisi {$edition->name} dipakai event dan tidak bisa dihapus. Arsipkan saja."]);
        }

        $edition->delete();
        $this->bustPools();
    }

    /**
     * Link questions to an edition. Returns how many links were new.
     *
     * @param  'skd'|'skb'  $bank
     * @param  iterable<int>  $questionIds
     */
    public function attach(Edition $edition, string $bank, iterable $questionIds): int
    {
        $this->assertOpen($edition);
        ['table' => $table, 'key' => $key] = self::BANKS[$bank];

        $added = 0;

        foreach (collect($questionIds)->map(fn ($id) => (int) $id)->unique()->chunk(500) as $chunk) {
            $rows = $chunk->map(fn (int $id) => ['edition_id' => $edition->id, $key => $id])->values()->all();
            $added += DB::table($table)->insertOrIgnore($rows);
        }

        $this->bustPools($bank);

        return $added;
    }

    /**
     * Unlink questions from an edition. Returns how many links were removed.
     *
     * @param  'skd'|'skb'  $bank
     * @param  iterable<int>  $questionIds
     */
    public function detach(Edition $edition, string $bank, iterable $questionIds): int
    {
        $this->assertOpen($edition);
        ['table' => $table, 'key' => $key] = self::BANKS[$bank];

        $removed = 0;

        foreach (collect($questionIds)->map(fn ($id) => (int) $id)->unique()->chunk(500) as $chunk) {
            $removed += DB::table($table)->where('edition_id', $edition->id)->whereIn($key, $chunk->all())->delete();
        }

        $this->bustPools($bank);

        return $removed;
    }

    /** @return list<int> */
    public function idsOf(Builder $query): array
    {
        return $query->reorder()->pluck($query->getModel()->getQualifiedKeyName())->map(fn ($id) => (int) $id)->all();
    }

    /** Active, non-deleted SKD questions per edition and subject code: [editionId => [code => count]]. */
    public function skdCounts(): array
    {
        $rows = DB::table('edition_question')
            ->join('questions', 'questions.id', '=', 'edition_question.question_id')
            ->join('subjects', 'subjects.id', '=', 'questions.subject_id')
            ->whereNull('questions.deleted_at')
            ->where('questions.is_active', true)
            ->groupBy('edition_question.edition_id', 'subjects.code')
            ->selectRaw('edition_question.edition_id as edition_id, subjects.code as code, count(*) as total')
            ->get();

        $counts = [];

        foreach ($rows as $row) {
            $counts[(int) $row->edition_id][$row->code] = (int) $row->total;
        }

        return $counts;
    }

    private function assertOpen(Edition $edition): void
    {
        if ($edition->archived_at !== null) {
            throw ValidationException::withMessages(['edition' => "Edisi {$edition->name} diarsipkan dan tidak bisa diubah. Pulihkan dulu."]);
        }
    }

    private function bustPools(?string $bank = null): void
    {
        foreach ($bank === null ? ['skd', 'skb'] : [$bank] as $type) {
            QuestionPool::bust($type);
        }
    }
}
