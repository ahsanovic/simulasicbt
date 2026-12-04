@if ($this->currentQuestion)
    @php
        $code = $this->currentQuestion->subject->code->value;
        $isMarked = $this->answerStates[$currentIndex]['is_marked'] ?? false;
    @endphp
    <div class="max-w-[44rem]">
        <div class="flex flex-wrap items-center gap-2">
            <x-peserta.exam-question-badges :question="$this->currentQuestion" />
        </div>

        {{-- Tools: always visible, labelled (phones included). --}}
        <div class="mt-3 flex flex-wrap items-center gap-2">
            @if ($code === 'tiu')
                <button type="button"
                        x-data
                        x-on:click="$dispatch('open-scratchpad')"
                        class="inline-flex h-10 items-center gap-2 rounded-lg border border-amber-200 bg-amber-50 px-3 text-sm font-semibold text-amber-800 transition hover:bg-amber-100 active:bg-amber-200">
                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor" stroke-width="2" aria-hidden="true">
                        <path stroke-linecap="round" stroke-linejoin="round" d="M15.232 5.232l3.536 3.536m-2.036-5.036a2.5 2.5 0 113.536 3.536L6.5 21.036H3v-3.572L16.732 3.732z"/>
                    </svg>
                    Coret-coret
                </button>
            @endif
            <button type="button"
                    wire:click="toggleMark"
                    aria-pressed="{{ $isMarked ? 'true' : 'false' }}"
                    @class([
                        'inline-flex h-10 items-center gap-2 rounded-lg border px-3 text-sm font-semibold transition',
                        'border-amber-300 bg-amber-100 text-amber-900 hover:bg-amber-200' => $isMarked,
                        'border-slate-200 bg-white text-slate-600 hover:bg-slate-50' => ! $isMarked,
                    ])>
                <svg class="h-4 w-4" viewBox="0 0 24 24" fill="{{ $isMarked ? 'currentColor' : 'none' }}" stroke="currentColor" stroke-width="1.8" stroke-linejoin="round" aria-hidden="true"><path d="M12 3.5l2.6 5.3 5.9.9-4.25 4.15 1 5.85L12 17l-5.25 2.7 1-5.85L3.5 9.7l5.9-.9L12 3.5z"/></svg>
                {{ $isMarked ? 'Hapus Tanda' : 'Tandai Soal' }}
            </button>
        </div>

        <div class="prose-exam mt-5 text-[1.0625rem] leading-[1.75] sm:text-lg">
            {!! html_for_display($this->currentQuestion->content) !!}
        </div>

        <fieldset class="mt-7 space-y-2.5">
            <legend class="sr-only">Pilihan jawaban</legend>
            @foreach ($this->currentQuestion->options as $option)
                @php $isEliminated = in_array($option->id, $this->currentEliminatedOptionIds, true); @endphp
                {{-- Picking is browser-only (deferred wire:model): instant highlight, no request. --}}
                <label wire:key="opt-{{ $option->id }}" @class(['exam-option', 'exam-option-eliminated' => $isEliminated])>
                    <span class="exam-option-letter">{{ $option->label }}</span>
                    <input type="radio"
                           name="option"
                           value="{{ $option->id }}"
                           wire:model="selectedOptionId"
                           @checked($selectedOptionId === $option->id)
                           @disabled($isEliminated)
                           class="sr-only">
                    <span @class([
                        'flex-1 pt-1 text-[15px] leading-relaxed text-slate-800',
                        'line-through' => $isEliminated,
                    ])>
                        @if ($option->isImage())
                            <img src="{{ $option->imageUrl() }}" alt="Pilihan {{ $option->label }}" class="max-h-48 max-w-full rounded-lg object-contain">
                        @else
                            {!! $option->content !!}
                        @endif
                    </span>
                </label>
            @endforeach
        </fieldset>
    </div>
@endif
