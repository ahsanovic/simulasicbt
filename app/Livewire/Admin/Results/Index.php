<?php

namespace App\Livewire\Admin\Results;

use App\Data\ExamResultsExportFilters;
use App\Enums\ExportRequestStatus;
use App\Models\ExportRequest;
use App\Services\ExamResultsExportService;
use App\Support\ExamResultsQuery;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Component;
use Livewire\WithPagination;
use RuntimeException;

#[Layout('layouts.admin')]
#[Title('Hasil Ujian')]
class Index extends Component
{
    use WithPagination;

    private const PERIODS = ['1', '7', '30', 'all'];

    public string $search = '';

    public string $examTypeFilter = '';

    public string $skdTargetFilter = '';

    public string $dateFrom = '';

    public string $dateTo = '';

    /** Quick range by days ('1', '7', '30') or 'all'. Opens on 1 day so the page does not load every attempt. */
    public string $period = '1';

    public ?int $activeExportId = null;

    /** @var list<int> */
    public array $dismissedExportIds = [];

    public function updatingSearch(): void
    {
        $this->resetPage();
    }

    public function updatingExamTypeFilter(): void
    {
        $this->resetPage();
    }

    public function updatingSkdTargetFilter(): void
    {
        $this->resetPage();
    }

    public function updatingDateFrom(): void
    {
        $this->resetPage();
    }

    public function updatingDateTo(): void
    {
        $this->resetPage();
    }

    public function updatingPeriod(): void
    {
        $this->resetPage();
    }

    /** Picking an exact date range replaces the quick range. */
    public function updatedDateFrom(): void
    {
        $this->period = 'all';
    }

    public function updatedDateTo(): void
    {
        $this->period = 'all';
    }

    public function setPeriod(string $period): void
    {
        $this->period = in_array($period, self::PERIODS, true) ? $period : '1';
        $this->dateFrom = '';
        $this->dateTo = '';
        $this->resetPage();
    }

    public function resetFilters(): void
    {
        $this->reset(['search', 'examTypeFilter', 'skdTargetFilter', 'dateFrom', 'dateTo', 'period']);
        $this->resetPage();
    }

    /** First day shown by the quick range, or null for "Semua". Calendar days, today included. */
    public function periodStart(): ?string
    {
        if ($this->dateFrom !== '' || ! in_array($this->period, ['1', '7', '30'], true)) {
            return null;
        }

        return now()->subDays((int) $this->period - 1)->toDateString();
    }

    public function requestExport(ExamResultsExportService $exportService): void
    {
        $this->validate([
            'dateFrom' => ['nullable', 'date'],
            'dateTo' => [
                'nullable',
                'date',
                Rule::when(filled($this->dateFrom), ['after_or_equal:dateFrom']),
            ],
        ], [
            'dateTo.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal awal.',
        ]);

        try {
            $exportRequest = $exportService->requestExport(
                auth()->user(),
                $this->currentFilters(),
            );

            $this->activeExportId = $exportRequest->id;

            session()->flash('success', 'Export hasil ujian sedang diproses. File akan siap diunduh dalam beberapa saat.');
        } catch (RuntimeException $exception) {
            throw ValidationException::withMessages([
                'export' => $exception->getMessage(),
            ]);
        }
    }

    public function dismissExport(): void
    {
        if ($this->activeExportId !== null) {
            $this->dismissedExportIds[] = $this->activeExportId;
        }

        $this->activeExportId = null;
    }

    public function render()
    {
        $filters = $this->currentFilters();

        $attempts = ExamResultsQuery::filtered($filters)
            ->with(['exam', 'user', 'duelSession'])
            ->latest('submitted_at')
            ->paginate(15);

        $stats = ExamResultsQuery::submittedStats($filters);

        $activeExport = $this->resolveActiveExport();

        if ($activeExport) {
            $this->activeExportId = $activeExport->id;
        }

        return view('livewire.admin.results.index', [
            'attempts' => $attempts,
            'stats' => $stats,
            'activeExport' => $activeExport,
            'exportRowCount' => ExamResultsQuery::filtered($filters)->count(),
            'skdTargetOptions' => \App\Enums\SkdTarget::filterOptions(),
        ]);
    }

    private function currentFilters(): ExamResultsExportFilters
    {
        return new ExamResultsExportFilters(
            search: $this->search,
            examTypeFilter: $this->examTypeFilter,
            skdTargetFilter: $this->skdTargetFilter,
            dateFrom: $this->periodStart() ?? $this->dateFrom,
            dateTo: $this->dateTo,
        );
    }

    private function resolveActiveExport(): ?ExportRequest
    {
        $query = ExportRequest::query()
            ->where('user_id', auth()->id())
            ->where('type', ExportRequest::TYPE_EXAM_RESULTS_SUMMARY)
            ->when($this->dismissedExportIds !== [], fn ($builder) => $builder->whereNotIn('id', $this->dismissedExportIds))
            ->latest();

        if ($this->activeExportId) {
            $export = (clone $query)->whereKey($this->activeExportId)->first();

            if ($export) {
                return $export;
            }
        }

        return (clone $query)
            ->where(function ($statusQuery) {
                $statusQuery->whereIn('status', [
                    ExportRequestStatus::Pending,
                    ExportRequestStatus::Processing,
                ])->orWhere('created_at', '>=', now()->subHours(48));
            })
            ->first();
    }
}
