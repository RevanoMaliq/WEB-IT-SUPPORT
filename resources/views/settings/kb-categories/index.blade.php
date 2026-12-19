<x-app-layout title="Kategori Knowledge Base">
    @include('settings._tabs')
    <div class="mb-3 flex justify-end"><a href="{{ route('settings.kb-categories.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Tambah Kategori</a></div>
    <div class="card overflow-hidden"><div class="table-wrap"><table class="table">
        <thead><tr><th>Urutan</th><th>Nama</th><th class="hidden md:table-cell">Keterangan</th><th>Artikel</th><th></th></tr></thead>
        <tbody>@foreach ($categories as $c)
            <tr><td class="text-xs">{{ $c->sort_order }}</td><td class="font-medium text-navy-900">{{ $c->name }}</td><td class="hidden text-xs md:table-cell">{{ $c->description }}</td><td><a href="{{ route('kb.index', ['category' => $c->id]) }}" class="text-royal-600 hover:underline">{{ $c->articles_count }}</a></td>
            <td class="text-right"><a href="{{ route('settings.kb-categories.edit', $c) }}" class="text-royal-600 hover:underline">Edit</a></td></tr>
        @endforeach</tbody>
    </table></div></div>
</x-app-layout>
