<?php

namespace Tests\Feature;

use App\Enums\EventExamMode;
use App\Enums\EventStatus;
use App\Enums\ExamStatus;
use App\Enums\QuestionOptionContentType;
use App\Enums\SubjectCode;
use App\Enums\UserRole;
use App\Models\Edition;
use App\Models\Event;
use App\Models\EventParticipant;
use App\Models\EventSession;
use App\Models\Exam;
use App\Models\JabatanSkb;
use App\Models\Material;
use App\Models\Question;
use App\Models\SkbExamAnswer;
use App\Models\SkbQuestion;
use App\Models\Subject;
use App\Models\User;
use App\Services\ExamQuestionGeneratorService;
use App\Services\SkbExamService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class EditionTest extends TestCase
{
    use RefreshDatabase;

    public function test_migration_creates_edition_2026_1_as_the_current_edition(): void
    {
        $this->assertSame('2026-1', Edition::current()->name);
    }

    public function test_new_questions_join_the_newest_open_edition(): void
    {
        $jabatan = $this->jabatan();
        $first = $this->skbQuestion($jabatan);

        $this->artisan('edition:create', ['year' => 2026, 'sequence' => 2])->assertSuccessful();
        $second = $this->skbQuestion($jabatan);

        $this->assertSame(['2026-1'], $first->editions->map->name->all());
        $this->assertSame(['2026-2'], $second->editions->map->name->all());
    }

    public function test_copy_from_links_questions_without_duplicating_them(): void
    {
        $jabatan = $this->jabatan();
        $question = $this->skbQuestion($jabatan);

        $this->artisan('edition:create', ['year' => 2026, 'sequence' => 2, '--copy-from' => '2026-1'])->assertSuccessful();

        $this->assertSame(1, SkbQuestion::query()->count());
        $this->assertEqualsCanonicalizing(['2026-1', '2026-2'], $question->fresh()->editions->map->name->all());
    }

    public function test_duplicate_or_unknown_editions_are_rejected(): void
    {
        $this->artisan('edition:create', ['year' => 2026, 'sequence' => 1])->assertFailed();
        $this->artisan('edition:create', ['year' => 2027, 'sequence' => 1, '--copy-from' => '1999-9'])->assertFailed();
    }

    public function test_archived_edition_is_no_longer_current_but_keeps_its_questions(): void
    {
        $jabatan = $this->jabatan();
        $question = $this->skbQuestion($jabatan);
        $this->artisan('edition:create', ['year' => 2026, 'sequence' => 2])->assertSuccessful();

        $this->artisan('edition:archive', ['edition' => '2026-2'])->assertSuccessful();

        $this->assertSame('2026-1', Edition::current()->name);
        $this->assertSame(1, Edition::resolve('2026-1')->skbQuestions()->count());
        $this->assertNotNull($question->fresh());

        $this->artisan('edition:archive', ['edition' => '2026-2', '--restore' => true])->assertSuccessful();
        $this->assertSame('2026-2', Edition::current()->name);
    }

    public function test_skb_attempt_draws_only_from_the_events_edition(): void
    {
        $jabatan = $this->jabatan();
        $old = collect(range(1, 3))->map(fn () => $this->skbQuestion($jabatan));

        $this->artisan('edition:create', ['year' => 2026, 'sequence' => 2])->assertSuccessful();
        $new = collect(range(1, 3))->map(fn () => $this->skbQuestion($jabatan));

        $edition = Edition::resolve('2026-2');
        [$event, $participant] = $this->skbEvent($jabatan, $edition->id);

        $attempt = app(SkbExamService::class)->startAttempt($event, $participant);

        $drawn = SkbExamAnswer::query()->where('skb_exam_attempt_id', $attempt->id)->pluck('skb_question_id')->all();
        $this->assertEqualsCanonicalizing($new->pluck('id')->all(), $drawn);
        $this->assertEmpty(array_intersect($old->pluck('id')->all(), $drawn));
    }

    public function test_skb_event_without_edition_keeps_drawing_from_every_active_question(): void
    {
        $jabatan = $this->jabatan();
        collect(range(1, 3))->each(fn () => $this->skbQuestion($jabatan));
        $this->artisan('edition:create', ['year' => 2026, 'sequence' => 2])->assertSuccessful();
        collect(range(1, 3))->each(fn () => $this->skbQuestion($jabatan));

        [$event, $participant] = $this->skbEvent($jabatan, null, count: 6);

        $attempt = app(SkbExamService::class)->startAttempt($event, $participant);

        $this->assertSame(6, SkbExamAnswer::query()->where('skb_exam_attempt_id', $attempt->id)->count());
    }

    public function test_skd_availability_is_limited_to_the_edition(): void
    {
        $this->seedSkdBank();
        $generator = app(ExamQuestionGeneratorService::class);
        $all = array_sum(array_column($generator->availability('all'), 'available'));

        $this->artisan('edition:create', ['year' => 2026, 'sequence' => 2])->assertSuccessful();
        $empty = Edition::resolve('2026-2')->id;
        $first = Edition::resolve('2026-1')->id;

        $this->assertSame(0, array_sum(array_column($generator->availability('all', $empty), 'available')));
        $this->assertSame($all, array_sum(array_column($generator->availability('all', $first), 'available')));
        $this->assertGreaterThan(0, $all);
    }

    private function jabatan(): JabatanSkb
    {
        return JabatanSkb::query()->firstOrCreate(['slug' => 'analis'], ['name' => 'Analis', 'is_active' => true]);
    }

    private function skbQuestion(JabatanSkb $jabatan): SkbQuestion
    {
        $question = SkbQuestion::query()->create([
            'jabatan_skb_id' => $jabatan->id, 'content' => '<p>Soal</p>', 'difficulty' => 'medium', 'is_active' => true,
            'created_by' => User::query()->first()?->id ?? User::factory()->create(['role' => UserRole::Admin])->id,
        ]);

        foreach (['A', 'B'] as $order => $label) {
            $question->options()->create([
                'label' => $label, 'content_type' => QuestionOptionContentType::Text,
                'content' => "Opsi {$label}", 'is_correct' => $label === 'A', 'sort_order' => $order + 1,
            ]);
        }

        return $question;
    }

    /** @return array{0: Event, 1: EventParticipant} */
    private function skbEvent(JabatanSkb $jabatan, ?int $editionId, int $count = 3): array
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $user = User::factory()->create(['role' => UserRole::Peserta]);
        $exam = Exam::query()->create([
            'title' => 'Mode Ujian', 'slug' => 'mode-ujian', 'duration_minutes' => 100,
            'status' => ExamStatus::Published, 'settings' => ['difficulty' => 'all'], 'created_by' => $admin->id,
        ]);
        $event = Event::query()->create([
            'name' => 'Mode Ujian', 'exam_id' => $exam->id, 'edition_id' => $editionId, 'status' => EventStatus::Active,
            'created_by' => $admin->id, 'is_mode_ujian' => true, 'exam_mode' => EventExamMode::Skb,
            'skb_question_count' => $count, 'skb_correct_score' => 5, 'skb_duration_minutes' => 60,
        ]);
        $session = EventSession::query()->create([
            'event_id' => $event->id, 'name' => 'Sesi 1', 'code' => EventSession::generateUniqueCode(),
            'skd_pin' => '1111', 'skb_pin' => '2222', 'status' => EventStatus::Active,
        ]);
        $participant = EventParticipant::query()->create([
            'event_id' => $event->id, 'event_session_id' => $session->id, 'user_id' => $user->id,
            'name' => 'Peserta', 'nik' => '3500000000000003', 'jabatan_label' => 'Analis', 'jabatan_skb_id' => $jabatan->id,
        ]);

        return [$event, $participant];
    }

    private function seedSkdBank(): void
    {
        foreach (SubjectCode::cases() as $code) {
            $subject = Subject::query()->create(['code' => $code, 'name' => $code->label(), 'slug' => $code->value, 'sort_order' => 1]);
            $material = Material::query()->create(['subject_id' => $subject->id, 'slug' => 'm-'.$code->value, 'name' => 'Materi', 'sort_order' => 1]);
            for ($i = 0; $i < ExamQuestionGeneratorService::COUNTS_BY_SUBJECT[$code->value]; $i++) {
                Question::query()->create(['subject_id' => $subject->id, 'material_id' => $material->id, 'content' => "Q{$i}", 'difficulty' => 'medium', 'is_active' => true]);
            }
        }
    }
}
