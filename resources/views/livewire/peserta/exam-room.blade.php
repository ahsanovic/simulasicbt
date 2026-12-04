{{-- Single, unconditional root element so Livewire always binds wire:id here
     and every wire:click inside (option selection, navigation, submit) works.
     The name-confirmation screen and the exam are swapped INSIDE this root. --}}
<div wire:key="exam-room-{{ $attemptId }}">
@if ($needsNameConfirmation)
    @include('livewire.peserta.exam-room.confirm-name')
@else
<div class="{{ $isModeUjian ? 'min-h-screen bg-slate-100' : 'exam-minimal min-h-screen bg-gradient-to-b from-primary-50/70 via-slate-50 to-slate-50' }}"
     @if ($stressTestEnabled)
         x-data="examStressTest({
             enabled: true,
             redZoneSeconds: 600,
             questionThreshold: 60,
             currentQuestionNumber: {{ $currentIndex + 1 }},
             remainingSeconds: {{ max(0, $this->remainingSeconds) }},
         })"
         x-on:exam-timer-tick.window="handleTimerTick($event)"
         x-on:question-changed.window="handleQuestionChanged($event)"
         :class="{ 'ring-4 ring-inset ring-rose-500/40 transition-shadow duration-150': showRedZoneFlash }"
     @endif>

    @unless ($timeUp)
        {{-- Deadline sync, start offset randomised per participant (see exam-timer.js). --}}
        <div x-data="examDeadlinePoll(30000)" class="hidden"></div>
    @endunless

    @if ($isModeUjian)
        <x-peserta.mode-ujian-guard />
    @endif

    <x-ui.flash-toast />
    <x-peserta.exam-connection-banner attempt-key="skd-{{ $attemptId }}" :answer-version="$answerVersionBase" />
    <x-peserta.exam-time-up-overlay :time-up="$timeUp" :result-url="$resultUrl" />

    @if ($isModeUjian)
        {{-- Mode Ujian (official exam) keeps the proven layout untouched. --}}
        @include('livewire.peserta.exam-room.header')

        <main class="mx-auto max-w-screen-2xl px-4 py-6 sm:px-6 lg:px-8 lg:py-8" data-exam-content>
            <div class="grid gap-6 xl:grid-cols-[260px_1fr] 2xl:grid-cols-[280px_1fr]">
                @include('livewire.peserta.exam-room.navigation')

                <div class="space-y-5 min-w-0">
                    @include('livewire.peserta.exam-room.progress')
                    @include('livewire.peserta.exam-room.question')
                    @include('livewire.peserta.exam-room.actions')
                </div>
            </div>
        </main>
    @else
        {{-- Minimal layout for simulasi / drill / remedial. `sheet` = phone question list. --}}
        @include('livewire.peserta.exam-room.minimal.header')

        <main x-data="{ sheet: false }"
              @open-question-list.window="sheet = true; $nextTick(() => $root.querySelector('[data-cur]')?.scrollIntoView({ block: 'center' }))"
              class="mx-auto max-w-6xl px-4 pb-32 pt-5 sm:px-6 xl:pb-12 xl:pt-8">
            <div class="grid gap-5 xl:grid-cols-[208px_minmax(0,1fr)] xl:gap-14">
                @include('livewire.peserta.exam-room.minimal.navigation')

                <div class="min-w-0 space-y-5">
                    @include('livewire.peserta.exam-room.minimal.help-items')
                    @include('livewire.peserta.exam-room.minimal.question')
                    @include('livewire.peserta.exam-room.minimal.actions')
                </div>
            </div>
        </main>
    @endif

    @if (! $isModeUjian && $this->currentQuestion?->subject->code->value === 'tiu')
        @include('livewire.peserta.exam-room.scratchpad')
    @endif
    @include('livewire.peserta.exam-room.last-question-modal')
</div>
@endif
</div>
