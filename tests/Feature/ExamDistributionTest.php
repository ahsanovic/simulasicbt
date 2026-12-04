<?php

namespace Tests\Feature;

use App\Enums\ExamAttemptStatus;
use App\Enums\ExamStatus;
use App\Enums\SubjectCode;
use App\Models\Exam;
use App\Models\ExamAnswer;
use App\Models\ExamAttempt;
use App\Models\Material;
use App\Models\Question;
use App\Models\Subject;
use App\Models\User;
use App\Services\ExamQuestionGeneratorService;
use App\Services\SeenQuestionService;
use App\Support\TiuQuota;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ExamDistributionTest extends TestCase
{
    use RefreshDatabase;

    /** @var array<string, array<int, int>> subject code => material id => question ids */
    private array $bank = [];

    /**
     * @param  array<string, array<int, int>>  $sizes  subject code => list of material sizes
     */
    private function seedBank(array $sizes): void
    {
        $order = 1;

        foreach ($sizes as $code => $materials) {
            $subject = Subject::query()->create(['code' => SubjectCode::from($code), 'name' => strtoupper($code), 'slug' => $code, 'sort_order' => $order++]);

            foreach ($materials as $index => $size) {
                $material = Material::query()->create(['subject_id' => $subject->id, 'slug' => "{$code}-{$index}", 'name' => "{$code} {$index}", 'sort_order' => $index]);

                for ($i = 0; $i < $size; $i++) {
                    $question = Question::query()->create([
                        'subject_id' => $subject->id,
                        'material_id' => $material->id,
                        'content' => "{$code} {$index} #{$i}",
                        'difficulty' => 'easy',
                        'is_active' => true,
                    ]);
                    $this->bank[$code][$material->id][] = $question->id;
                }
            }
        }
    }

    private function materialOf(int $questionId): int
    {
        return (int) Question::query()->whereKey($questionId)->value('material_id');
    }

    public function test_every_material_contributes_proportionally(): void
    {
        $this->seedBank(['twk' => [60, 30, 10], 'tiu' => [70], 'tkp' => [90]]);

        for ($run = 0; $run < 5; $run++) {
            $ids = app(ExamQuestionGeneratorService::class)->generate()->pluck('id');
            $twk = $ids->take(30)->map(fn ($id) => $this->materialOf($id))->countBy()->sortKeys()->values()->all();

            $this->assertSame([18, 9, 3], $twk);
        }
    }

    public function test_second_attempt_has_no_repeat_when_bank_is_twice_the_need(): void
    {
        $this->seedBank(['twk' => [40, 20], 'tiu' => [70], 'tkp' => [90]]);
        $generator = app(ExamQuestionGeneratorService::class);

        $first = $generator->generate()->pluck('id')->all();
        $second = $generator->generate('all', null, $first)->pluck('id')->all();

        $this->assertCount(110, $second);
        $this->assertSame([], array_intersect($first, $second));
    }

    public function test_still_starts_when_bank_exactly_matches_the_need(): void
    {
        $this->seedBank(['twk' => [30], 'tiu' => [35], 'tkp' => [45]]);
        $generator = app(ExamQuestionGeneratorService::class);

        $first = $generator->generate()->pluck('id')->all();
        $second = $generator->generate('all', null, $first)->pluck('id')->all();

        $this->assertCount(110, $second);
        $this->assertEqualsCanonicalizing($first, $second);
    }

    public function test_database_fallback_is_balanced_and_avoids_seen(): void
    {
        config(['exam.question_pool' => false]);
        $this->seedBank(['twk' => [40, 20], 'tiu' => [70], 'tkp' => [90]]);
        $generator = app(ExamQuestionGeneratorService::class);

        $first = $generator->generate()->pluck('id')->all();
        $second = $generator->generate('all', null, $first)->pluck('id')->all();

        $this->assertSame([], array_intersect($first, $second));
        $this->assertSame([20, 10], collect($second)->take(30)->map(fn ($id) => $this->materialOf($id))->countBy()->sortKeys()->values()->all());
    }

    public function test_block_order_is_still_twk_tiu_tkp(): void
    {
        $this->seedBank(['twk' => [40], 'tiu' => [50], 'tkp' => [60]]);

        $ids = app(ExamQuestionGeneratorService::class)->generate()->pluck('id');
        $subjects = $ids->map(fn ($id) => Question::query()->with('subject')->find($id)->subject->code->value)->all();

        $this->assertSame(array_merge(array_fill(0, 30, 'twk'), array_fill(0, 35, 'tiu'), array_fill(0, 45, 'tkp')), $subjects);
    }

    public function test_tiu_block_has_fixed_quota_per_submateri_in_the_agreed_order(): void
    {
        $slugs = array_keys(TiuQuota::SLUGS);
        $this->seedBank(['twk' => [40], 'tiu' => array_fill(0, 10, 12), 'tkp' => [60]]);

        // give the seeded TIU materials the real slugs, in creation order
        $materials = Material::query()->whereHas('subject', fn ($q) => $q->where('code', 'tiu'))->orderBy('id')->get();
        foreach ($materials as $i => $material) {
            $material->update(['slug' => $slugs[$i]]);
        }
        $slugOf = $materials->pluck('slug', 'id');

        $expected = [];
        foreach (TiuQuota::SLUGS as $slug => $n) {
            $expected = array_merge($expected, array_fill(0, $n, $slug));
        }

        foreach ([true, false] as $pool) {
            config(['exam.question_pool' => $pool]);

            $ids = app(ExamQuestionGeneratorService::class)->generate()->pluck('id');
            $tiu = $ids->slice(30, 35)->map(fn ($id) => $slugOf[$this->materialOf($id)])->values()->all();

            $this->assertSame($expected, $tiu);
            $this->assertCount(110, $ids->unique());
        }
    }

    public function test_seen_questions_come_from_finished_full_attempts_only(): void
    {
        $this->seedBank(['twk' => [3], 'tiu' => [1], 'tkp' => [1]]);
        $user = User::factory()->create();
        $other = User::factory()->create();
        $exam = Exam::query()->create(['slug' => 'x', 'title' => 'X', 'duration_minutes' => 100, 'status' => ExamStatus::Published, 'settings' => ['difficulty' => 'all']]);
        [$done, $running, $theirs] = collect(range(0, 2))->map(fn ($i) => array_values($this->bank['twk'])[0][$i])->all();

        $attempt = fn (User $u, ExamAttemptStatus $status, int $questionId) => tap(ExamAttempt::query()->create([
            'exam_id' => $exam->id, 'user_id' => $u->id, 'started_at' => now(), 'expires_at' => now()->addHour(), 'status' => $status,
        ]), fn ($a) => ExamAnswer::query()->create(['exam_attempt_id' => $a->id, 'question_id' => $questionId, 'sort_order' => 1]));

        $attempt($user, ExamAttemptStatus::Submitted, $done);
        $attempt($user, ExamAttemptStatus::InProgress, $running);
        $attempt($other, ExamAttemptStatus::Submitted, $theirs);

        $this->assertSame([$done], app(SeenQuestionService::class)->questionIds($user->id));
        $this->assertSame([], app(SeenQuestionService::class)->questionIds(User::factory()->create()->id));
    }
}
