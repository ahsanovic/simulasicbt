{{-- Minimal exam header (simulasi, drill, remedial). Mode Ujian keeps exam-room/header. --}}
<header class="sticky top-0 z-30 border-b border-primary-100 bg-white/90 backdrop-blur">
    <div class="mx-auto flex h-14 max-w-6xl items-center gap-3 px-4 sm:px-6">
        <div class="min-w-0 flex-1 leading-tight">
            <p class="truncate text-sm font-semibold tabular-nums text-slate-900">
                Soal {{ $currentIndex + 1 }}<span class="font-normal text-slate-400"> / {{ $this->answers->count() }}</span>
                <span class="ml-2 hidden font-normal text-slate-500 sm:inline">
                    @if ($isDrill) Drill · @elseif ($isRemedial) Remedial · @endif{{ $examTitle }}
                </span>
            </p>
            <p class="mt-0.5 truncate text-[11px] tabular-nums text-slate-500">
                {{ $this->answeredCount }} terjawab · {{ $this->unansweredCount }} belum
                @if (($markedCount = $this->answers->where('is_marked', true)->count()) > 0)· {{ $markedCount }} ditandai @endif
            </p>
        </div>

        {{-- Phones/tablets: opens the question sheet from the always-visible header. --}}
        <button type="button"
                x-data
                @click="$dispatch('open-question-list')"
                aria-haspopup="dialog"
                aria-label="Buka daftar soal"
                class="flex h-9 shrink-0 items-center gap-1.5 rounded-lg border border-primary-200 bg-primary-50 px-2.5 text-sm font-medium text-primary-700 transition active:bg-primary-100 xl:hidden">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5h6v6H4zM14 5h6v6h-6zM4 15h6v6H4zM14 15h6v6h-6z"/></svg>
            <span>Daftar</span>
        </button>

        <div wire:ignore x-data="examTimer({{ max(0, $this->remainingSeconds) }}, {
            stressMode: @js($stressTestEnabled),
            clockPressureSeconds: 1800,
            syncDeadline: true,
        })">
            <p class="rounded-lg px-3 py-1 text-[17px] font-semibold tabular-nums tracking-tight transition-colors"
               :class="isClockPressure ? 'animate-pulse bg-rose-100 text-rose-700' : 'bg-primary-50 text-primary-700'"
               aria-label="Sisa waktu"
               x-text="formattedTime"></p>
        </div>

        <button type="button"
                wire:click="submitExam"
                wire:confirm="{{ $isDrill ? 'Selesaikan drill soal ini?' : ($isRemedial ? 'Selesaikan ujian remedial ini?' : 'Selesaikan simulasi ini? Skor akan disimpan dan Anda dapat mengulang lagi nanti.') }}"
                class="h-9 shrink-0 rounded-lg border border-primary-200 bg-white px-3 text-sm font-medium text-primary-700 transition hover:bg-primary-50 active:bg-primary-100">
            Selesai
        </button>
    </div>

    {{-- Progress: a hairline, not a card --}}
    <div class="h-[2px] bg-primary-100" role="progressbar" aria-valuenow="{{ $this->progressPercent }}" aria-valuemin="0" aria-valuemax="100" aria-label="Progres pengerjaan">
        <div class="h-full bg-gradient-to-r from-primary-500 to-teal-400 transition-all duration-500 ease-out" style="width: {{ $this->progressPercent }}%"></div>
    </div>
</header>
