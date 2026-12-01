<select wire:model.live="editionFilter" class="ui-select">
    <option value="">Semua Edisi</option>
    @foreach ($editions as $edition)
        <option value="{{ $edition->id }}">Edisi {{ $edition->name }}{{ $edition->archived_at ? ' (arsip)' : '' }}</option>
    @endforeach
    <option value="none">Tanpa edisi</option>
</select>
