{{-- Previous / Save & continue. Pinned to the bottom (thumb zone) below xl, inline from xl up.
     The Tandai toggle lives with the question tools. --}}
<div x-data
     class="max-xl:fixed max-xl:inset-x-0 max-xl:bottom-0 max-xl:z-20 max-xl:border-t max-xl:border-slate-200 max-xl:bg-white/95 max-xl:px-4 max-xl:pb-[max(0.75rem,env(safe-area-inset-bottom))] max-xl:pt-3 max-xl:backdrop-blur xl:mt-8 xl:max-w-[44rem]">
    <div class="mx-auto flex max-w-[44rem] items-center justify-between gap-3">
        <button type="button"
                wire:click="previous"
                @disabled($currentIndex === 0)
                aria-label="Soal sebelumnya"
                class="flex h-12 shrink-0 items-center justify-center gap-2 rounded-xl border border-slate-300 bg-white text-slate-700 transition hover:bg-slate-50 active:bg-slate-100 disabled:pointer-events-none disabled:opacity-30 max-xl:w-12 xl:border-transparent xl:bg-transparent xl:px-4 xl:text-sm xl:font-medium">
            <svg class="h-5 w-5 xl:h-4 xl:w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M15 19l-7-7 7-7"/></svg>
            <span class="hidden xl:inline">Sebelumnya</span>
        </button>

        {{-- Enabled from the browser-side pick; locked while the request runs so it can't be sent twice. --}}
        <button type="button"
                wire:click="next"
                wire:loading.attr="disabled"
                x-bind:disabled="! $wire.selectedOptionId"
                class="flex h-12 flex-1 items-center justify-center gap-2 rounded-xl bg-primary-600 text-[15px] font-semibold text-white shadow-sm shadow-primary-600/25 transition hover:bg-primary-500 active:bg-primary-700 disabled:cursor-not-allowed disabled:bg-primary-200 disabled:shadow-none xl:min-w-[13rem] xl:flex-none xl:px-6 xl:text-sm">
            <span wire:loading.remove wire:target="next">Simpan &amp; Lanjutkan</span>
            <span wire:loading wire:target="next">Menyimpan…</span>
            <svg wire:loading.remove wire:target="next" class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M9 5l7 7-7 7"/></svg>
            <svg wire:loading wire:target="next" class="h-4 w-4 animate-spin" fill="none" viewBox="0 0 24 24" aria-hidden="true"><circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle><path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8v4a4 4 0 00-4 4H4z"></path></svg>
        </button>

        {{-- Skip: flags the question and moves on without saving the pick. Right of "next". --}}
        <button type="button"
                wire:click="skipAndMark"
                wire:loading.attr="disabled"
                aria-label="Lewati dan tandai soal ini"
                class="flex h-12 shrink-0 items-center justify-center gap-1.5 rounded-xl border border-amber-300 bg-amber-50 px-3 text-sm font-semibold text-amber-800 transition hover:bg-amber-100 active:bg-amber-200 sm:px-4">
            <span class="sm:hidden">Lewati</span>
            <span class="hidden sm:inline">Lewati &amp; Tandai</span>
            <svg class="h-4 w-4 shrink-0" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M13 5l7 7-7 7M5 5l7 7-7 7"/></svg>
        </button>
    </div>
</div>
