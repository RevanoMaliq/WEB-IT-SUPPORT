<x-app-layout title="Lokasi">
    @include('settings._tabs')
    <div class="mb-3 flex justify-end">@can('admin')<a href="{{ route('settings.locations.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Tambah Lokasi</a>@endcan</div>
    <div class="card overflow-hidden"><div class="table-wrap"><table class="table">
        <thead><tr><th>Kode</th><th>Nama</th><th>Jenis</th><th class="hidden md:table-cell">Induk</th><th class="hidden md:table-cell">PIC / Telp</th><th>Perangkat</th><th>Status</th>@can('admin')<th></th>@endcan</tr></thead>
        <tbody>@foreach ($locations as $l)
            <tr><td class="font-mono text-xs font-semibold">{{ $l->code }}</td><td class="font-medium text-navy-900">{{ $l->name }}@if ($l->address)<div class="text-xs font-normal text-gray-500">{{ $l->address }}</div>@endif</td><td>{{ $l->typeLabel() }}</td><td class="hidden md:table-cell">{{ $l->parent?->name ?? '-' }}</td><td class="hidden text-xs md:table-cell">{{ $l->pic ?? '-' }}<div>{{ $l->phone }}</div></td><td>{{ $l->devices_count }}</td><td><x-badge :value="$l->is_active ? 'aktif' : 'nonaktif'" :label="$l->is_active ? 'Aktif' : 'Nonaktif'" /></td>
            @can('admin')<td class="text-right"><a href="{{ route('settings.locations.edit', $l) }}" class="text-royal-600 hover:underline">Edit</a></td>@endcan</tr>
        @endforeach</tbody>
    </table></div>{{ $locations->links() }}</div>
</x-app-layout>
