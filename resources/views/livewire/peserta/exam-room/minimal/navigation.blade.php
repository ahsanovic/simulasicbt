{{-- Question navigator. ONE grid in the DOM (it is re-sent on every action):
     a sticky rail from xl up, a bottom sheet below xl. The labelled bar makes the
     sheet discoverable on phones. Needs `sheet` from the x-data on <main>. --}}
@php $markedCount = $this->answers->where('is_marked', true)->count(); @endphp

<button type="button"
        @click="sheet = true; $nextTick(() => $root.querySelector('[data-cur]')?.scrollIntoView({ block: 'center' }))"
        aria-haspopup="dialog"
        class="flex w-full items-center gap-3 rounded-xl border border-primary-200 bg-white px-4 py-3 text-left shadow-sm transition active:bg-primary-50 xl:hidden">
    <svg class="h-5 w-5 shrink-0 text-primary-600" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="1.8" aria-hidden="true"><path stroke-linecap="round" stroke-linejoin="round" d="M4 5h6v6H4zM14 5h6v6h-6zM4 15h6v6H4zM14 15h6v6h-6z"/></svg>
    <span class="min-w-0 flex-1">
        <span class="block text-sm font-semibold text-slate-900">Daftar Soal</span>
        <span class="block text-xs tabular-nums text-slate-500">{{ $this->answeredCount }} terjawab · {{ $this->unansweredCount }} belum @if ($markedCount > 0)· {{ $markedCount }} ditandai @endif</span>
    </span>
    <span class="shrink-0 rounded-full bg-primary-50 px-2.5 py-1 text-xs font-semibold text-primary-700">Buka</span>
</button>

<div x-cloak x-show="sheet" x-transition.opacity class="fixed inset-0 z-[55] bg-slate-900/40 xl:hidden" @click="sheet = false" aria-hidden="true"></div>

<aside role="dialog" aria-label="Daftar soal"
       :class="sheet ? '' : 'max-xl:translate-y-full max-xl:invisible'"
       class="max-xl:fixed max-xl:inset-x-0 max-xl:bottom-0 max-xl:z-[60] max-xl:max-h-[82vh] max-xl:overflow-y-auto max-xl:overscroll-contain max-xl:[scrollbar-width:none] max-xl:[&::-webkit-scrollbar]:hidden max-xl:rounded-t-2xl max-xl:bg-white max-xl:px-5 max-xl:pb-[max(1.25rem,env(safe-area-inset-bottom))] max-xl:pt-0 max-xl:shadow-2xl max-xl:transition-[transform,visibility] max-xl:duration-200 xl:sticky xl:top-24 xl:h-fit">
    {{-- Header stays pinned while the numbers scroll under it (phones). --}}
    <div class="max-xl:sticky max-xl:top-0 max-xl:z-10 max-xl:-mx-5 max-xl:bg-white/95 max-xl:px-5 max-xl:pb-2 max-xl:pt-3 max-xl:backdrop-blur">
        <div class="mx-auto mb-2 h-1 w-9 rounded-full bg-slate-300 xl:hidden"></div>
        <div class="flex items-baseline justify-between">
            <h2 class="text-xs font-semibold uppercase tracking-[0.08em] text-slate-400">Daftar soal</h2>
            <button type="button" @click="sheet = false" class="-mr-2 h-10 rounded-lg px-3 text-sm font-medium text-slate-500 hover:bg-slate-100 xl:hidden">Tutup</button>
        </div>
    </div>

    <div class="mt-3 grid grid-cols-6 gap-2 sm:grid-cols-8 xl:grid-cols-5 xl:gap-1.5">
        @foreach ($this->answers as $index => $answer)
            {{-- Short class names (see app.css .qm): this grid is re-sent on every action. --}}
            <button type="button" wire:key="n{{ $index }}" wire:click="goToQuestion({{ $index }})" @click="sheet = false"
                    aria-label="Soal {{ $index + 1 }}"
                    class="qm {{ $answer->selected_option_id ? 'qm-a' : 'qm-e' }}{{ $answer->is_marked ? ' qm-m' : '' }}{{ $currentIndex === $index ? ' qm-c' : '' }}"
                    @if ($currentIndex === $index) data-cur @endif>
                {{ $index + 1 }}
            </button>
        @endforeach
    </div>

    <dl class="mt-5 space-y-1.5 text-xs text-slate-500">
        <div class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm bg-primary-600"></span> Terjawab <span class="ml-auto tabular-nums text-slate-700">{{ $this->answeredCount }}</span></div>
        <div class="flex items-center gap-2"><span class="h-3 w-3 rounded-sm border border-slate-300 bg-white"></span> Belum <span class="ml-auto tabular-nums text-slate-700">{{ $this->unansweredCount }}</span></div>
        <div class="flex items-center gap-2"><span class="h-1.5 w-1.5 rounded-full bg-amber-500"></span> Ditandai <span class="ml-auto tabular-nums text-slate-700">{{ $markedCount }}</span></div>
    </dl>
</aside>
