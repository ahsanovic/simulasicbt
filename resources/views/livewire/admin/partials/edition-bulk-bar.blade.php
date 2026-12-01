{{-- Bulk add/remove of questions to an edition. Needs $editions; the component uses ManagesQuestionEditions. --}}
<div class="ui-card mb-5 flex flex-col gap-3 p-4 sm:flex-row sm:flex-wrap sm:items-center">
    <span class="text-sm font-semibold text-slate-700">Kelola edisi</span>
    <select wire:model.live="bulkEditionId" class="ui-select sm:w-56">
        <option value="">Pilih edisi tujuan</option>
        @foreach ($editions->whereNull('archived_at') as $edition)
            <option value="{{ $edition->id }}">Edisi {{ $edition->name }}</option>
        @endforeach
    </select>
    <div class="flex flex-wrap gap-2">
        <button type="button" wire:click="addSelectedToEdition" @disabled(! $bulkEditionId || $selected === []) class="ui-btn-secondary disabled:opacity-50">
            Tambah terpilih ({{ count($selected) }})
        </button>
        <button type="button" wire:click="removeSelectedFromEdition" wire:confirm="Keluarkan soal terpilih dari edisi ini? Soalnya tidak dihapus." @disabled(! $bulkEditionId || $selected === []) class="ui-btn-secondary disabled:opacity-50">
            Keluarkan terpilih
        </button>
        <button type="button" wire:click="addFilteredToEdition" wire:confirm="Tambahkan SEMUA soal hasil filter (semua halaman) ke edisi ini?" @disabled(! $bulkEditionId) class="ui-btn-secondary disabled:opacity-50">
            Tambah semua hasil filter
        </button>
        <button type="button" wire:click="removeFilteredFromEdition" wire:confirm="Keluarkan SEMUA soal hasil filter (semua halaman) dari edisi ini? Soalnya tidak dihapus." @disabled(! $bulkEditionId) class="ui-btn-secondary text-rose-600 disabled:opacity-50">
            Keluarkan semua hasil filter
        </button>
    </div>
</div>
