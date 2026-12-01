<?php

namespace App\Livewire\Concerns;

use App\Models\Edition;
use App\Services\EditionService;
use App\Support\QuestionPool;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Url;

/**
 * Edition filter, bulk add/remove and the per-question edition picker for the
 * question bank pages. The component supplies the bank ('skd' or 'skb') and
 * the list query with its filters applied.
 */
trait ManagesQuestionEditions
{
    /** '' = every edition, 'none' = questions in no edition, otherwise an edition id. */
    #[Url]
    public string $editionFilter = '';

    /** Question ids ticked on the current page. */
    public array $selected = [];

    /** Edition the bulk actions work on. */
    public ?int $bulkEditionId = null;

    /** Editions ticked in the question form. */
    public array $edition_ids = [];

    /** @return 'skd'|'skb' */
    abstract protected function editionBank(): string;

    /** The question list with search and filters applied, before paging. */
    abstract protected function filteredQuestionQuery(): Builder;

    public function updatedEditionFilter(): void
    {
        $this->selected = [];
        $this->resetPage();
    }

    public function updatedBulkEditionId(): void
    {
        $this->bulkEditionId = $this->bulkEditionId ?: null;
    }

    protected function applyEditionFilter(Builder $query): Builder
    {
        return $query->when($this->editionFilter === 'none', fn ($q) => $q->whereDoesntHave('editions'))
            ->when(ctype_digit($this->editionFilter), fn ($q) => $q->whereHas('editions', fn ($edition) => $edition->whereKey((int) $this->editionFilter)));
    }

    public function addSelectedToEdition(): void
    {
        $this->runBulk(fn (Edition $edition) => app(EditionService::class)->attach($edition, $this->editionBank(), $this->selected), 'ditambahkan ke');
        $this->selected = [];
    }

    public function removeSelectedFromEdition(): void
    {
        $this->runBulk(fn (Edition $edition) => app(EditionService::class)->detach($edition, $this->editionBank(), $this->selected), 'dikeluarkan dari');
        $this->selected = [];
    }

    public function addFilteredToEdition(): void
    {
        $this->runBulk(fn (Edition $edition) => app(EditionService::class)->attach($edition, $this->editionBank(), $this->filteredIds()), 'ditambahkan ke');
    }

    public function removeFilteredFromEdition(): void
    {
        $this->runBulk(fn (Edition $edition) => app(EditionService::class)->detach($edition, $this->editionBank(), $this->filteredIds()), 'dikeluarkan dari');
    }

    /** Pre-tick the newest open edition for a new question, as the model does on create. */
    protected function defaultEditionIds(): array
    {
        $current = Edition::current();

        return $current === null ? [] : [$current->id];
    }

    protected function loadEditionIds(Model $question): void
    {
        $this->edition_ids = $question->editions()->pluck('editions.id')->map(fn ($id) => (int) $id)->all();
    }

    /**
     * Make the question's open editions match the form. Links to archived
     * editions stay as they are: the form cannot show or change them.
     */
    protected function syncEditionIds(Model $question): void
    {
        $open = Edition::query()->active()->pluck('id')->all();
        $chosen = array_values(array_intersect(array_map('intval', $this->edition_ids), $open));
        $frozen = $question->editions()->whereNotNull('archived_at')->pluck('editions.id')->all();

        $question->editions()->sync(array_merge($chosen, $frozen));

        // The pool is rebuilt only once the new links are committed.
        DB::afterCommit(fn () => QuestionPool::bust($this->editionBank()));
    }

    protected function editionMessage(string $message): void
    {
        session()->flash('success', $message);
    }

    private function filteredIds(): array
    {
        return app(EditionService::class)->idsOf($this->filteredQuestionQuery());
    }

    private function runBulk(callable $action, string $verb): void
    {
        $edition = $this->bulkEditionId ? Edition::query()->find($this->bulkEditionId) : null;

        if ($edition === null) {
            session()->flash('error', 'Pilih edisi tujuan terlebih dahulu.');

            return;
        }

        try {
            $count = $action($edition);
        } catch (ValidationException $exception) {
            session()->flash('error', collect($exception->errors())->flatten()->first());

            return;
        }

        $this->editionMessage("{$count} soal {$verb} edisi {$edition->name}.");
    }
}
