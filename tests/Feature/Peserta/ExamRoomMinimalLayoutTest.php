<?php

namespace Tests\Feature\Peserta;

use App\Enums\SubjectCode;
use App\Livewire\Peserta\ExamRoom;
use Livewire\Livewire;

/**
 * The minimal layout is for simulasi / drill / remedial only. Mode Ujian (the
 * official exam) must keep the proven layout byte-for-byte in behaviour.
 */
class ExamRoomMinimalLayoutTest extends ExamDeadlineEnforcementTest
{
    public function test_simulasi_uses_the_minimal_layout_with_a_labelled_question_list_and_tools(): void
    {
        $ctx = $this->createSkdAttempt(expiresInMinutes: 30, subject: SubjectCode::Tiu);

        Livewire::actingAs($ctx['user'])
            ->test(ExamRoom::class, ['exam' => $ctx['exam']])
            // Phone users must see that the list is a thing to open.
            ->assertSee('Daftar')
            ->assertSee('terjawab')
            // Also reachable from the sticky header, left of the timer.
            ->assertSeeHtml("\$dispatch('open-question-list')")
            // Scratchpad stays reachable from the question itself, with a label.
            ->assertSee('Coret-coret')
            ->assertSee('Tandai Soal')
            ->assertSeeHtml('Simpan &amp; Lanjutkan')
            ->assertSeeHtml('wire:click="toggleMark"')
            ->assertSeeHtml('wire:click="previous"')
            ->assertSeeHtml('wire:click="next"')
            ->assertSeeHtml('wire:click="submitExam"')
            ->assertSeeHtml('wire:click="goToQuestion(0)"')
            ->assertDontSee('Navigasi Soal');
    }

    public function test_skip_and_mark_flags_the_question_and_moves_on_without_saving_the_pick(): void
    {
        $ctx = $this->createSkdAttempt(expiresInMinutes: 30, subject: SubjectCode::Tiu);

        $component = Livewire::actingAs($ctx['user'])
            ->test(ExamRoom::class, ['exam' => $ctx['exam']])
            ->assertSeeHtml('wire:click="skipAndMark"')
            ->assertSee('Lewati');

        $total = count($component->get('answerStates'));
        $this->assertGreaterThan(1, $total, 'fixture needs more than one question');

        $firstAnswerId = $component->get('answerStates')[0]['id'];

        $component
            ->call('skipAndMark')
            ->assertSet('currentIndex', 1);

        $this->assertDatabaseHas('exam_answers', [
            'id' => $firstAnswerId,
            'is_marked' => true,
            'selected_option_id' => null,
        ]);
    }

    public function test_mode_ujian_keeps_the_original_layout(): void
    {
        $ctx = $this->createSkdAttempt(expiresInMinutes: 30, modeUjian: true, subject: SubjectCode::Tiu);

        Livewire::actingAs($ctx['user'])
            ->test(ExamRoom::class, ['exam' => $ctx['exam']])
            ->assertSee('Navigasi Soal')
            ->assertSee('Selesai Ujian')
            ->assertSee('Progress Pengerjaan')
            ->assertSeeHtml('data-exam-content')
            ->assertSeeHtml('data-exam-protection')
            ->assertDontSee('Daftar Soal')
            ->assertDontSee('Coret-coret')
            ->assertDontSeeHtml('qm-');
    }
}
