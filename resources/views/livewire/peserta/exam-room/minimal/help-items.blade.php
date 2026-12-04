{{-- Item Bantuan, compact: one labelled row of chips (simulasi only, hidden in Mode Ujian). --}}
@if ($helpItemsEnabled)
    <div class="max-w-[44rem] rounded-xl border border-amber-200 bg-amber-50/70 px-4 py-3"
         x-data="{
            seconds: 0,
            alerted: false,
            interval: null,
            resetTimer() {
                this.seconds = 0;
                this.alerted = false;
                clearInterval(this.interval);
                if (! @js($skipTrackerActive)) {
                    return;
                }
                this.interval = setInterval(() => {
                    this.seconds++;
                    if (this.seconds >= 60 && !this.alerted) {
                        this.alerted = true;
                        if (window.showToast) {
                            window.showToast('warning', 'Kamu sudah 1 menit di soal ini. Lewati dulu demi mengamankan poin soal lain!');
                        }
                    }
                }, 1000);
            }
         }"
         x-init="resetTimer()"
         @question-changed.window="resetTimer()">
        <div class="flex flex-wrap items-center gap-x-3 gap-y-2">
            <p class="text-xs font-semibold uppercase tracking-[0.08em] text-amber-800">Item Bantuan</p>

            @if ($skipTrackerActive)
                <span class="ui-badge bg-amber-100 text-amber-800">⏱️ Skip Tracker aktif</span>
            @elseif (($inventory[\App\Enums\HelpItem::SkipTracker->value] ?? 0) > 0)
                <button type="button"
                        wire:click="activateSkipTracker"
                        wire:confirm="Aktifkan Skip Tracker untuk simulasi ini? (1 item akan dipakai)"
                        class="inline-flex h-9 items-center rounded-lg border border-amber-300 bg-white px-3 text-xs font-semibold text-amber-900 transition hover:bg-amber-100">
                    ⏱️ Aktifkan Skip Tracker
                </button>
            @else
                <span class="ui-badge bg-white/70 text-slate-500">⏱️ Skip Tracker: stok habis</span>
            @endif

            @if ($this->canUseFiftyFifty)
                <button type="button"
                        wire:click="useFiftyFifty"
                        wire:confirm="Gunakan 50:50 di soal ini? (1 item akan dipakai)"
                        class="inline-flex h-9 items-center rounded-lg border border-amber-300 bg-white px-3 text-xs font-semibold text-amber-900 transition hover:bg-amber-100">
                    🎯 50:50 Eliminator
                </button>
            @elseif (count($this->currentEliminatedOptionIds) > 0)
                <span class="ui-badge bg-emerald-100 text-emerald-800">🎯 50:50 sudah dipakai di soal ini</span>
            @elseif (($inventory[\App\Enums\HelpItem::FiftyFifty->value] ?? 0) > 0)
                <span class="ui-badge bg-white/70 text-slate-500">🎯 50:50: hanya TWK/TIU</span>
            @else
                <span class="ui-badge bg-white/70 text-slate-500">🎯 50:50: stok habis</span>
            @endif

            <button type="button"
                    wire:click="goToShop"
                    wire:confirm="Timer simulasi tetap berjalan. Buka toko koin?"
                    class="ml-auto text-xs font-semibold text-primary-600 hover:text-primary-700">
                Toko →
            </button>
        </div>

        @if ($skipTrackerActive)
            <div class="mt-3 flex flex-wrap items-center justify-between gap-3 border-t border-amber-200 pt-3">
                <p class="text-sm text-amber-900">Terjebak di soal ini? Tandai dulu, lalu loncat ke soal belum dijawab.</p>
                <button type="button" wire:click="skipAndMarkQuestion" class="ui-btn-primary shrink-0 text-xs">Tandai &amp; Lewati</button>
            </div>
        @endif
    </div>
@endif
