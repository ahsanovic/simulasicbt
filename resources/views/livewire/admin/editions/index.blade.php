<div>
    <x-ui.page-header title="Edisi Soal" description="Kelompokkan soal per periode (mis. 2026-1, 2026-2). Soal lama tidak pernah dihapus, hanya ditautkan ke edisi.">
        <button wire:click="openCreateModal" class="ui-btn-primary">
            <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M12 4v16m8-8H4"/></svg>
            Buat Edisi
        </button>
    </x-ui.page-header>

    <x-ui.flash-toast />

    <div class="ui-card mb-5 p-4 text-sm text-slate-600 sm:p-5">
        <p><strong class="text-slate-800">Cara kerja:</strong> setiap event memakai satu edisi, dan ujiannya hanya mengambil soal aktif dari edisi itu. Soal baru otomatis masuk ke edisi terbuka yang paling baru (bertanda "Terbaru"). Edisi yang diarsipkan tidak bisa diubah isinya dan tidak muncul di pilihan event baru.</p>
    </div>

    <div class="ui-table-wrap">
        <div class="overflow-x-auto">
            <table class="min-w-full text-sm">
                <thead>
                    <tr class="border-b border-slate-100 bg-slate-50/80">
                        <th class="px-5 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Edisi</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Soal SKD aktif</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Soal SKB aktif</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Event</th>
                        <th class="px-5 py-3.5 text-left text-xs font-semibold uppercase tracking-wider text-slate-500">Status</th>
                        <th class="px-5 py-3.5 text-right text-xs font-semibold uppercase tracking-wider text-slate-500">Aksi</th>
                    </tr>
                </thead>
                <tbody class="divide-y divide-slate-100">
                    @forelse ($editions as $edition)
                        <tr wire:key="edition-{{ $edition->id }}" class="transition hover:bg-slate-50/50">
                            <td class="px-5 py-4 font-semibold text-slate-900">Edisi {{ $edition->name }}</td>
                            <td class="px-5 py-4">
                                <div class="flex flex-wrap gap-1.5">
                                    @foreach ($subjectCodes as $code)
                                        @php
                                            $have = $skdCounts[$edition->id][$code->value] ?? 0;
                                            $need = $required[$code->value] ?? 0;
                                        @endphp
                                        <span @class(['ui-badge', 'bg-slate-100 text-slate-700' => $have >= $need, 'bg-rose-100 text-rose-700' => $have < $need]) title="Satu ujian butuh {{ $need }} soal {{ $code->label() }}">
                                            {{ $code->label() }} {{ $have }}/{{ $need }}
                                        </span>
                                    @endforeach
                                </div>
                            </td>
                            <td class="px-5 py-4 text-slate-700">{{ $edition->skb_active_count }}</td>
                            <td class="px-5 py-4 text-slate-700">{{ $edition->events_count }}</td>
                            <td class="px-5 py-4">
                                @if ($edition->archived_at)
                                    <span class="ui-badge bg-slate-100 text-slate-500">Arsip</span>
                                @else
                                    <span class="ui-badge bg-emerald-100 text-emerald-700">Terbuka</span>
                                    @if ($edition->id === $currentId)
                                        <span class="ui-badge bg-indigo-100 text-indigo-700">Terbaru</span>
                                    @endif
                                @endif
                            </td>
                            <td class="px-5 py-4 text-right whitespace-nowrap">
                                <a href="{{ route('admin.questions.index', ['editionFilter' => $edition->id]) }}" wire:navigate class="ui-btn-ghost px-3 py-1.5">Soal SKD</a>
                                @if ($edition->archived_at)
                                    <button wire:click="restore({{ $edition->id }})" class="ui-btn-ghost px-3 py-1.5">Pulihkan</button>
                                @else
                                    <button wire:click="archive({{ $edition->id }})" wire:confirm="Arsipkan edisi {{ $edition->name }}? Isinya dikunci dan edisi hilang dari pilihan event baru." class="ui-btn-ghost px-3 py-1.5">Arsipkan</button>
                                @endif
                                @if ($edition->events_count === 0)
                                    <button wire:click="delete({{ $edition->id }})" wire:confirm="Hapus edisi {{ $edition->name }}? Hanya tautan edisi yang hilang, soal tetap ada." class="ui-btn-ghost px-3 py-1.5 text-rose-600 hover:bg-rose-50">Hapus</button>
                                @endif
                            </td>
                        </tr>
                    @empty
                        <tr><td colspan="6" class="px-5 py-12 text-center text-slate-500">Belum ada edisi.</td></tr>
                    @endforelse
                </tbody>
            </table>
        </div>
    </div>

    @if ($showModal)
        <div class="fixed inset-0 z-50 flex items-end justify-center p-4 sm:items-center">
            <div class="absolute inset-0 bg-slate-900/60 backdrop-blur-sm" wire:click="closeModal"></div>
            <div class="relative max-h-[92vh] w-full max-w-md overflow-y-auto rounded-2xl bg-white shadow-2xl">
                <div class="flex items-center justify-between border-b border-slate-100 px-6 py-4">
                    <h2 class="text-lg font-bold text-slate-900">Buat Edisi Baru</h2>
                    <button type="button" wire:click="closeModal" class="rounded-lg p-2 text-slate-400 hover:bg-slate-100"><svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg></button>
                </div>
                <form wire:submit="save" class="space-y-4 p-6">
                    <div class="grid grid-cols-2 gap-3">
                        <div>
                            <label class="ui-label">Tahun</label>
                            <input type="number" wire:model="year" class="ui-input" min="2000" max="2100">
                            @error('year') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                        <div>
                            <label class="ui-label">Urutan</label>
                            <input type="number" wire:model="sequence" class="ui-input" min="1" max="99">
                            @error('sequence') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        </div>
                    </div>
                    <div>
                        <label class="ui-label">Salin isi dari</label>
                        <select wire:model="copyFromId" class="ui-select">
                            <option value="">Edisi kosong (tanpa soal)</option>
                            @foreach ($editions as $edition)
                                <option value="{{ $edition->id }}">Edisi {{ $edition->name }}</option>
                            @endforeach
                        </select>
                        @error('copyFromId') <p class="mt-1.5 text-xs text-rose-600">{{ $message }}</p> @enderror
                        <p class="mt-1.5 text-xs text-slate-500">Soal tidak digandakan, hanya ditautkan ke edisi baru. Setelah itu tambah atau keluarkan soal dari halaman Bank Soal.</p>
                    </div>
                    <div class="flex justify-end gap-2 pt-2">
                        <button type="button" wire:click="closeModal" class="ui-btn-secondary">Batal</button>
                        <button type="submit" class="ui-btn-primary">Buat Edisi</button>
                    </div>
                </form>
            </div>
        </div>
    @endif
</div>
