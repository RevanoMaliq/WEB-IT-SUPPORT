<x-app-layout title="Maintenance">
    <x-page-header title="Maintenance" subtitle="Jadwal dan riwayat pemeliharaan perangkat.">
        <x-slot:actions>
            @can('manage')<a href="{{ route('maintenances.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Jadwalkan Maintenance</a>@endcan
        </x-slot:actions>
    </x-page-header>
    <div class="mb-3 flex gap-1 overflow-x-auto border-b border-line">
        @foreach (['' => 'Semua', 'dijadwalkan' => 'Dijadwalkan', 'terlambat' => 'Terlambat', 'selesai' => 'Selesai', 'ditunda' => 'Ditunda'] as $k => $v)
            <a href="{{ route('maintenances.index', array_merge(request()->except('page', 'status'), $k ? ['status' => $k] : [])) }}" class="tab {{ (string) request('status') === $k ? 'active' : '' }}">{{ $v }}</a>
        @endforeach
    </div>
    <x-filters search="Judul, tindakan, catatan…">
        <input type="hidden" name="status" value="{{ request('status') }}">
        <x-filter-select name="location" :options="$locations" placeholder="Semua lokasi" />
        <x-filter-select name="type" :options="config('smileit.maintenance_types')" placeholder="Semua jenis" />
    </x-filters>
    <div class="card overflow-hidden">
        @if ($items->isEmpty())
            <x-empty message="Belum ada data maintenance." icon="wrench" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Jadwal</th><th>Kegiatan</th><th class="hidden md:table-cell">Lokasi / Perangkat</th><th class="hidden lg:table-cell">Checklist</th><th class="hidden lg:table-cell">Biaya</th><th>Status</th><th class="hidden md:table-cell">Berikutnya</th></tr></thead>
                    <tbody>
                    @foreach ($items as $m)
                        <tr class="relative cursor-pointer">
                            <td class="whitespace-nowrap text-xs {{ $m->isOverdue() ? 'font-semibold text-red-600' : '' }}"><a href="{{ route('maintenances.show', $m) }}" class="block rounded after:absolute after:inset-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-royal-500">{{ tgl($m->scheduled_date) }}@if ($m->performed_date)<div class="text-gray-500">Dilaksanakan {{ tgl($m->performed_date) }}</div>@endif</a></td>
                            <td><div class="font-medium text-navy-900">{{ $m->title }}</div><div class="text-xs text-gray-500">{{ $m->typeLabel() }}{{ $m->technician ? ' · '.$m->technician->name : '' }}</div></td>
                            <td class="hidden md:table-cell">{{ $m->location->name }}<div class="text-xs text-gray-500">{{ $m->device?->name }}</div></td>
                            <td class="hidden lg:table-cell text-xs">{{ $m->checklistProgress() }}</td>
                            <td class="hidden lg:table-cell text-xs">{{ $m->cost > 0 ? rupiah($m->cost) : '-' }}</td>
                            <td>@if ($m->isOverdue())<x-badge value="kritis" label="Terlambat" />@else<x-badge :value="$m->status" :label="$m->statusLabel()" />@endif</td>
                            <td class="hidden md:table-cell text-xs">{{ tgl($m->next_schedule_date) }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $items->links() }}
        @endif
    </div>
</x-app-layout>
