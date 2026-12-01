{{-- Edition checkboxes in the question form. Only open editions can be changed. --}}
<div>
    <label class="ui-label">Edisi Soal</label>
    <div class="flex flex-wrap gap-x-5 gap-y-2 rounded-xl border border-slate-200 p-3">
        @forelse ($editions->whereNull('archived_at') as $edition)
            <label class="flex items-center gap-2 text-sm text-slate-700" wire:key="edition-pick-{{ $edition->id }}">
                <input type="checkbox" wire:model="edition_ids" value="{{ $edition->id }}" class="h-4 w-4 rounded border-slate-300 text-primary-600">
                Edisi {{ $edition->name }}
            </label>
        @empty
            <span class="text-xs text-slate-500">Belum ada edisi terbuka.</span>
        @endforelse
    </div>
    <p class="mt-1.5 text-xs text-slate-500">Satu soal boleh ada di beberapa edisi. Edisi arsip tidak bisa diubah dari sini.</p>
</div>
