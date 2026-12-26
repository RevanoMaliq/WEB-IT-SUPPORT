<x-app-layout title="Inventaris IT">
    <x-page-header title="Inventaris IT" subtitle="Komputer, server, printer, CCTV, MikroTik, switch, CPE, dan perangkat lainnya.">
        <x-slot:actions>
            @can('manage')<a href="{{ route('devices.labels', request()->only('q', 'location', 'category', 'status')) }}" target="_blank" class="btn btn-secondary"><x-icon name="qr" class="h-4 w-4" /> Cetak Label QR</a>@endcan
            @can('manage')<a href="{{ route('devices.create', ['location' => request('location')]) }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Tambah Perangkat</a>@endcan
        </x-slot:actions>
    </x-page-header>

    <x-filters search="Kode aset, nama, merk, SN, IP, MAC, pengguna…">
        <x-filter-select name="location" :options="$locations" placeholder="Semua lokasi" />
        <x-filter-select name="category" :options="$categories" placeholder="Semua kategori" />
        <x-filter-select name="condition" :options="config('smileit.device_conditions')" placeholder="Semua kondisi" />
        <x-filter-select name="status" :options="config('smileit.device_statuses')" placeholder="Semua status" />
    </x-filters>

    <div class="card overflow-hidden">
        @if ($devices->isEmpty())
            <x-empty message="Belum ada perangkat yang sesuai filter." icon="cpu" />
        @else
            {{-- Tabel desktop --}}
            <div class="table-wrap hidden md:block">
                <table class="table">
                    <thead><tr><th>Kode Aset</th><th>Perangkat</th><th>Kategori</th><th>Lokasi</th><th>Pengguna</th><th>IP</th><th>Kondisi</th><th>Status</th></tr></thead>
                    <tbody>
                    @foreach ($devices as $d)
                        <tr class="relative cursor-pointer">
                            <td class="font-mono text-xs font-semibold text-navy-800"><a href="{{ route('devices.show', $d) }}" class="block rounded after:absolute after:inset-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-royal-500">{{ $d->asset_code }}</a></td>
                            <td><div class="font-medium text-navy-900">{{ $d->name }}</div><div class="text-xs text-gray-500">{{ trim($d->brand.' '.$d->model) }}</div></td>
                            <td>{{ $d->category->name }}</td>
                            <td>{{ $d->location->name }}@if ($d->room)<div class="text-xs text-gray-500">{{ $d->room }}</div>@endif</td>
                            <td>{{ $d->assigned_to ?? '-' }}</td>
                            <td class="font-mono text-xs">{{ $d->ip_address ?? '-' }}</td>
                            <td><x-badge :value="$d->condition" :label="$d->conditionLabel()" /></td>
                            <td><x-badge :value="$d->status" :label="$d->statusLabel()" /></td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{-- Kartu mobile --}}
            <div class="divide-y divide-line md:hidden">
                @foreach ($devices as $d)
                    <a href="{{ route('devices.show', $d) }}" class="block px-4 py-3">
                        <div class="flex items-start justify-between gap-2">
                            <div class="min-w-0">
                                <div class="font-mono text-xs font-semibold text-royal-700">{{ $d->asset_code }}</div>
                                <div class="truncate font-medium text-navy-900">{{ $d->name }}</div>
                                <div class="text-xs text-gray-500">{{ $d->category->name }} · {{ $d->location->name }}{{ $d->assigned_to ? ' · '.$d->assigned_to : '' }}</div>
                            </div>
                            <x-badge :value="$d->condition" :label="$d->conditionLabel()" />
                        </div>
                    </a>
                @endforeach
            </div>
            {{ $devices->links() }}
        @endif
    </div>
</x-app-layout>
