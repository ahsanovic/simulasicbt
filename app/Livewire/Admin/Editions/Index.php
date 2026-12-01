<?php

namespace App\Livewire\Admin\Editions;

use App\Enums\SubjectCode;
use App\Models\Edition;
use App\Services\EditionService;
use App\Services\ExamQuestionGeneratorService;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;

#[Layout('layouts.admin')]
#[Title('Edisi Soal')]
class Index extends Component
{
    public bool $showModal = false;

    public ?int $year = null;

    public ?int $sequence = null;

    public ?int $copyFromId = null;

    public function openCreateModal(): void
    {
        $latest = Edition::query()->latestFirst()->first();
        $year = (int) now()->year;

        $this->resetValidation();
        $this->year = $year;
        // Next number in this year; the first one when the year has none yet.
        $this->sequence = (int) Edition::query()->where('year', $year)->max('sequence') + 1;
        $this->copyFromId = $latest?->id;
        $this->showModal = true;
    }

    public function closeModal(): void
    {
        $this->showModal = false;
        $this->resetValidation();
    }

    public function save(): void
    {
        $this->validate([
            'year' => ['required', 'integer', 'min:2000', 'max:2100'],
            'sequence' => ['required', 'integer', 'min:1', 'max:99'],
            'copyFromId' => ['nullable', 'integer', 'exists:editions,id'],
        ]);

        try {
            $edition = app(EditionService::class)->create(
                $this->year,
                $this->sequence,
                $this->copyFromId ? Edition::query()->find($this->copyFromId) : null,
            );
        } catch (ValidationException $exception) {
            $this->setErrorBag($exception->validator->errors());

            return;
        }

        $this->closeModal();
        session()->flash('success', "Edisi {$edition->name} dibuat.".($this->copyFromId ? ' Tautan soal disalin dari edisi sumber.' : ''));
    }

    public function archive(int $editionId): void
    {
        app(EditionService::class)->archive(Edition::query()->findOrFail($editionId));
        session()->flash('success', 'Edisi diarsipkan. Soalnya tetap tersimpan.');
    }

    public function restore(int $editionId): void
    {
        app(EditionService::class)->restore(Edition::query()->findOrFail($editionId));
        session()->flash('success', 'Edisi dipulihkan.');
    }

    public function delete(int $editionId): void
    {
        $edition = Edition::query()->findOrFail($editionId);

        try {
            app(EditionService::class)->delete($edition);
        } catch (ValidationException $exception) {
            session()->flash('error', collect($exception->errors())->flatten()->first());

            return;
        }

        session()->flash('success', "Edisi {$edition->name} dihapus. Soalnya tidak ikut terhapus.");
    }

    public function render()
    {
        $service = app(EditionService::class);

        $editions = Edition::query()
            ->withCount(['events', 'skbQuestions as skb_active_count' => fn ($query) => $query->where('is_active', true)])
            ->latestFirst()
            ->get();

        return view('livewire.admin.editions.index', [
            'editions' => $editions,
            'skdCounts' => $service->skdCounts(),
            'required' => ExamQuestionGeneratorService::COUNTS_BY_SUBJECT,
            'subjectCodes' => SubjectCode::cases(),
            'currentId' => Edition::current()?->id,
        ]);
    }
}
