<?php

namespace Tests\Feature\Admin;

use App\Enums\EventStatus;
use App\Enums\QuestionOptionContentType;
use App\Enums\UserRole;
use App\Livewire\Admin\Editions\Index as EditionsIndex;
use App\Livewire\Admin\JabatanSkb\SoalIndex;
use App\Livewire\Admin\Questions\Index as QuestionsIndex;
use App\Models\Edition;
use App\Models\Event;
use App\Models\JabatanSkb;
use App\Models\Material;
use App\Models\Question;
use App\Models\SkbQuestion;
use App\Models\Subject;
use App\Models\User;
use App\Enums\SubjectCode;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class EditionAdminTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();

        $this->admin = User::factory()->create(['role' => UserRole::Admin]);
    }

    public function test_edition_page_lists_editions_with_subject_counts(): void
    {
        $this->question();

        $this->actingAs($this->admin)->get(route('admin.editions.index'))
            ->assertOk()
            ->assertSee('Edisi 2026-1')
            ->assertSee('TWK 1/');
    }

    public function test_admin_creates_an_edition_copying_another(): void
    {
        $question = $this->question();

        Livewire::actingAs($this->admin)->test(EditionsIndex::class)
            ->call('openCreateModal')
            ->set('year', 2026)
            ->set('sequence', 2)
            ->set('copyFromId', Edition::resolve('2026-1')->id)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertEqualsCanonicalizing(['2026-1', '2026-2'], $question->fresh()->editions->map->name->all());
        $this->assertSame(1, Question::query()->count());
    }

    public function test_duplicate_edition_is_rejected(): void
    {
        Livewire::actingAs($this->admin)->test(EditionsIndex::class)
            ->call('openCreateModal')
            ->set('year', 2026)
            ->set('sequence', 1)
            ->call('save')
            ->assertHasErrors(['sequence']);
    }

    public function test_archive_restore_and_delete_guard(): void
    {
        $this->question();
        $first = Edition::resolve('2026-1');
        $this->artisan('edition:create', ['year' => 2026, 'sequence' => 2])->assertSuccessful();
        $second = Edition::resolve('2026-2');

        $page = Livewire::actingAs($this->admin)->test(EditionsIndex::class);

        $page->call('archive', $second->id);
        $this->assertNotNull($second->fresh()->archived_at);
        $this->assertSame('2026-1', Edition::current()->name);

        $page->call('restore', $second->id);
        $this->assertNull($second->fresh()->archived_at);

        $this->event($first->id);
        $page->call('delete', $first->id);
        $this->assertNotNull(Edition::find($first->id));

        $page->call('delete', $second->id);
        $this->assertNull(Edition::find($second->id));
        $this->assertSame(1, Question::query()->count());
    }

    public function test_bulk_add_and_remove_selected_questions(): void
    {
        $a = $this->question();
        $b = $this->question();
        $this->artisan('edition:create', ['year' => 2026, 'sequence' => 2])->assertSuccessful();
        $target = Edition::resolve('2026-2');

        $page = Livewire::actingAs($this->admin)->test(QuestionsIndex::class)
            ->set('bulkEditionId', $target->id)
            ->set('selected', [(string) $a->id])
            ->call('addSelectedToEdition');

        $this->assertSame(1, $target->questions()->count());
        $this->assertTrue($target->questions()->whereKey($a->id)->exists());

        $page->set('selected', [(string) $a->id])->call('removeSelectedFromEdition');
        $this->assertSame(0, $target->questions()->count());

        $page->call('addFilteredToEdition');
        $this->assertEqualsCanonicalizing([$a->id, $b->id], $target->questions()->pluck('questions.id')->all());
    }

    public function test_archived_edition_cannot_be_changed_in_bulk(): void
    {
        $a = $this->question();
        $this->artisan('edition:create', ['year' => 2026, 'sequence' => 2])->assertSuccessful();
        $target = Edition::resolve('2026-2');
        $this->artisan('edition:archive', ['edition' => '2026-2'])->assertSuccessful();

        Livewire::actingAs($this->admin)->test(QuestionsIndex::class)
            ->set('bulkEditionId', $target->id)
            ->set('selected', [(string) $a->id])
            ->call('addSelectedToEdition');

        $this->assertSame(0, $target->questions()->count());
    }

    public function test_edition_filter_limits_the_list(): void
    {
        $old = $this->question();
        $this->artisan('edition:create', ['year' => 2026, 'sequence' => 2])->assertSuccessful();
        $new = $this->question();
        $loose = $this->question();
        $loose->editions()->detach();

        $component = Livewire::actingAs($this->admin)->test(QuestionsIndex::class);

        $component->set('editionFilter', (string) Edition::resolve('2026-2')->id);
        $this->assertSame([$new->id], $component->instance()->render()->getData()['questions']->pluck('id')->all());

        $component->set('editionFilter', 'none');
        $this->assertSame([$loose->id], $component->instance()->render()->getData()['questions']->pluck('id')->all());
    }

    public function test_question_form_syncs_open_editions_and_keeps_archived_links(): void
    {
        $question = $this->question();
        $this->artisan('edition:create', ['year' => 2026, 'sequence' => 2])->assertSuccessful();
        $this->artisan('edition:create', ['year' => 2026, 'sequence' => 3])->assertSuccessful();
        $this->artisan('edition:archive', ['edition' => '2026-1'])->assertSuccessful();
        $two = Edition::resolve('2026-2');

        Livewire::actingAs($this->admin)->test(QuestionsIndex::class)
            ->call('openEditModal', $question->id)
            ->set('edition_ids', [$two->id])
            ->call('save', '<p>Soal diubah</p>')
            ->assertHasNoErrors();

        // 2026-1 (archived) is kept, 2026-2 is added, 2026-3 stays out.
        $this->assertEqualsCanonicalizing(['2026-1', '2026-2'], $question->fresh()->editions->map->name->all());
    }

    public function test_skb_bank_supports_filter_and_bulk(): void
    {
        $jabatan = JabatanSkb::query()->create(['name' => 'Analis', 'slug' => 'analis', 'is_active' => true]);
        $question = SkbQuestion::query()->create([
            'jabatan_skb_id' => $jabatan->id, 'content' => '<p>Soal</p>', 'difficulty' => 'medium',
            'is_active' => true, 'created_by' => $this->admin->id,
        ]);
        $this->artisan('edition:create', ['year' => 2026, 'sequence' => 2])->assertSuccessful();
        $target = Edition::resolve('2026-2');

        Livewire::actingAs($this->admin)->test(SoalIndex::class, ['jabatanSkb' => $jabatan])
            ->set('bulkEditionId', $target->id)
            ->call('addFilteredToEdition');

        $this->assertTrue($target->skbQuestions()->whereKey($question->id)->exists());
    }

    public function test_exam_package_draws_from_a_mix_of_editions(): void
    {
        $generator = app(\App\Services\ExamQuestionGeneratorService::class);
        $this->seedFullBank();
        $first = Edition::resolve('2026-1');
        $this->artisan('edition:create', ['year' => 2026, 'sequence' => 2])->assertSuccessful();
        $second = Edition::resolve('2026-2');
        $this->artisan('edition:create', ['year' => 2026, 'sequence' => 3])->assertSuccessful();
        $third = Edition::resolve('2026-3');

        $count = fn ($ids) => array_sum(array_column($generator->availability('all', $ids), 'available'));
        $all = $count($first->id);

        $this->assertGreaterThan(0, $all);
        $this->assertSame(0, $count($second->id));
        // Mix: the empty edition adds nothing, the full one supplies the questions.
        $this->assertSame($all, $count([$first->id, $second->id]));

        // Link half of the bank to edition 3: a mix of 2 and 3 sees only that half.
        $half = Question::query()->orderBy('id')->limit(10)->pluck('id');
        app(\App\Services\EditionService::class)->attach($third, 'skd', $half);
        $this->assertSame(10, $count([$second->id, $third->id]));
        $this->assertSame($all, $count([$first->id, $third->id]));
        $this->assertSame($all, $count([]));
    }

    public function test_exam_form_stores_the_ticked_editions(): void
    {
        $this->seedFullBank();
        $this->artisan('edition:create', ['year' => 2026, 'sequence' => 2, '--copy-from' => '2026-1'])->assertSuccessful();
        $ids = [Edition::resolve('2026-1')->id, Edition::resolve('2026-2')->id];

        Livewire::actingAs($this->admin)->test(\App\Livewire\Admin\Exams\Index::class)
            ->call('openCreateModal')
            ->set('title', 'Paket Campuran')
            ->set('edition_ids', $ids)
            ->call('save')
            ->assertHasNoErrors();

        $exam = \App\Models\Exam::query()->where('title', 'Paket Campuran')->firstOrFail();
        $this->assertEqualsCanonicalizing($ids, $exam->editionIds());
    }

    public function test_exam_form_blocks_an_edition_without_enough_questions(): void
    {
        $this->seedFullBank();
        $this->artisan('edition:create', ['year' => 2026, 'sequence' => 2])->assertSuccessful();

        Livewire::actingAs($this->admin)->test(\App\Livewire\Admin\Exams\Index::class)
            ->call('openCreateModal')
            ->set('title', 'Paket Kosong')
            ->set('edition_ids', [Edition::resolve('2026-2')->id])
            ->call('save')
            ->assertHasErrors();
    }

    private function seedFullBank(): void
    {
        foreach (\App\Enums\SubjectCode::cases() as $code) {
            $subject = Subject::query()->create(['code' => $code, 'name' => $code->label(), 'slug' => $code->value, 'sort_order' => 1]);
            $material = Material::query()->create(['subject_id' => $subject->id, 'slug' => 'm-'.$code->value, 'name' => 'Materi', 'sort_order' => 1]);

            for ($i = 0; $i < \App\Services\ExamQuestionGeneratorService::COUNTS_BY_SUBJECT[$code->value]; $i++) {
                Question::query()->create(['subject_id' => $subject->id, 'material_id' => $material->id, 'content' => "Q{$i}", 'difficulty' => 'medium', 'is_active' => true]);
            }
        }
    }

    private function question(): Question
    {
        $subject = Subject::query()->firstOrCreate(['code' => SubjectCode::Twk], ['name' => 'TWK', 'slug' => 'twk', 'sort_order' => 1]);
        $material = Material::query()->firstOrCreate(['subject_id' => $subject->id, 'slug' => 'm'], ['name' => 'Materi', 'sort_order' => 1]);

        $question = Question::query()->create([
            'subject_id' => $subject->id, 'material_id' => $material->id, 'content' => '<p>Soal</p>',
            'difficulty' => 'medium', 'is_active' => true, 'created_by' => $this->admin->id,
        ]);

        foreach (['A', 'B'] as $order => $label) {
            $question->options()->create([
                'label' => $label, 'content_type' => QuestionOptionContentType::Text,
                'content' => "Opsi {$label}", 'is_correct' => $label === 'A', 'sort_order' => $order + 1,
            ]);
        }

        return $question;
    }

    private function event(int $editionId): Event
    {
        return Event::query()->create([
            'name' => 'Event', 'edition_id' => $editionId, 'status' => EventStatus::Active, 'created_by' => $this->admin->id,
        ]);
    }
}
