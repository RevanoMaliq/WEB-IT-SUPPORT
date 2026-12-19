<x-app-layout title="Kategori Perangkat">
    @include('settings._tabs')
    <div class="mb-3 flex justify-end">@can('admin')<a href="{{ route('settings.device-categories.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Tambah Kategori</a>@endcan</div>
    <div class="card overflow-hidden"><div class="table-wrap"><table class="table">
        <thead><tr><th>Kode</th><th>Nama</th><th class="hidden md:table-cell">Keterangan</th><th>Perangkat</th>@can('admin')<th></th>@endcan</tr></thead>
        <tbody>@foreach ($categories as $c)
            <tr><td class="font-mono text-xs font-semibold">{{ $c->code }}</td><td class="font-medium text-navy-900">{{ $c->name }}</td><td class="hidden text-xs md:table-cell">{{ $c->description }}</td><td><a href="{{ route('devices.index', ['category' => $c->id]) }}" class="text-royal-600 hover:underline">{{ $c->devices_count }}</a></td>
            @can('admin')<td class="text-right"><a href="{{ route('settings.device-categories.edit', $c) }}" class="text-royal-600 hover:underline">Edit</a></td>@endcan</tr>
        @endforeach</tbody>
    </table></div></div>
</x-app-layout>
