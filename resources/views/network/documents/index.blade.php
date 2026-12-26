<x-app-layout title="Dokumen Jaringan">
    @include('network._tabs', ['actions' => Gate::allows('manage') ? new Illuminate\Support\HtmlString('<a href="'.route('network.documents.create').'" class="btn btn-primary">+ Tambah Dokumen</a>') : null])
    <x-filters search="Judul atau isi dokumen…">
        <x-filter-select name="location" :options="$locations" placeholder="Semua lokasi" />
        <x-filter-select name="type" :options="Gate::allows('view-sensitive') ? config('smileit.network_doc_types') : ['topologi' => 'Topologi Jaringan']" placeholder="Semua jenis" />
    </x-filters>
    <div class="card overflow-hidden">
        @if ($docs->isEmpty())
            <x-empty message="Belum ada dokumen. Unggah topologi, dokumentasi konfigurasi, atau backup konfigurasi perangkat." icon="document" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Judul</th><th>Jenis</th><th class="hidden md:table-cell">Lokasi / Perangkat</th><th class="hidden sm:table-cell">Versi / Tanggal</th><th class="hidden md:table-cell">File</th></tr></thead>
                    <tbody>
                    @foreach ($docs as $d)
                        <tr class="relative cursor-pointer">
                            <td class="font-medium text-navy-900"><a href="{{ route('network.documents.show', $d) }}" class="block rounded after:absolute after:inset-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-royal-500">{{ $d->title }}</a></td>
                            <td><x-badge :value="$d->type" :label="$d->typeLabel()" /></td>
                            <td class="hidden md:table-cell">{{ $d->location?->name ?? '-' }}<div class="text-xs text-gray-500">{{ $d->device?->name }}</div></td>
                            <td class="hidden sm:table-cell text-xs">{{ $d->version ?? '-' }}<div class="text-gray-500">{{ tgl($d->document_date) }}</div></td>
                            <td class="hidden md:table-cell text-xs">{{ $d->attachments_count }} file</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $docs->links() }}
        @endif
    </div>
</x-app-layout>
