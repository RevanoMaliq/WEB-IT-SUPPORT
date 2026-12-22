<x-app-layout title="Permasalahan & Solusi">
    <x-page-header title="Permasalahan & Solusi" subtitle="Rekap gangguan, penyebab, troubleshooting, dan solusi — cari solusi dari kasus sebelumnya.">
        <x-slot:actions>
            @can('manage')<a href="{{ route('issues.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Catat Permasalahan</a>@endcan
        </x-slot:actions>
    </x-page-header>

    <div class="mb-3 flex gap-1 overflow-x-auto border-b border-gray-200">
        @foreach (['aktif' => 'Aktif', 'tiket' => 'Tiket Karyawan', 'resolved' => 'Selesai', 'closed' => 'Ditutup', 'semua' => 'Semua'] as $k => $v)
            <a href="{{ route('issues.index', array_merge(request()->except('page', 'status'), ['status' => $k])) }}" class="tab {{ $status === $k ? 'active' : '' }}">{{ $v }}@if ($k === 'tiket' && $ticketCount)<span class="ml-1 rounded-full bg-red-500 px-1.5 text-xs text-white">{{ $ticketCount }}</span>@endif</a>
        @endforeach
    </div>

    <x-filters search="Kode, judul, gejala, penyebab, solusi…">
        <input type="hidden" name="status" value="{{ $status }}">
        <x-filter-select name="location" :options="$locations" placeholder="Semua lokasi" />
        <x-filter-select name="category" :options="config('smileit.issue_categories')" placeholder="Semua kategori" />
        <x-filter-select name="priority" :options="config('smileit.issue_priorities')" placeholder="Semua prioritas" />
        <input type="date" name="from" value="{{ request('from') }}" class="form-input md:w-auto" title="Dari tanggal">
        <input type="date" name="to" value="{{ request('to') }}" class="form-input md:w-auto" title="Sampai tanggal">
    </x-filters>

    <div class="card overflow-hidden">
        @if ($issues->isEmpty())
            <x-empty message="Tidak ada permasalahan yang sesuai." icon="bug" />
        @else
            <div class="table-wrap hidden md:block">
                <table class="table">
                    <thead><tr><th>Kode / Tanggal</th><th>Permasalahan</th><th>Lokasi / Perangkat</th><th>Prioritas</th><th>Status</th><th>PIC</th></tr></thead>
                    <tbody>
                    @foreach ($issues as $i)
                        <tr class="relative cursor-pointer">
                            <td class="whitespace-nowrap"><a href="{{ route('issues.show', $i) }}" class="block font-mono text-xs font-semibold text-navy-800 after:absolute after:inset-0 focus:outline-none focus-visible:ring-2 focus-visible:ring-royal-500 rounded">{{ $i->code }}</a><div class="text-xs text-gray-500">{{ tgl($i->reported_at) }}</div></td>
                            <td class="max-w-md"><div class="font-medium text-navy-900">@if ($i->isTicket())<span class="badge mr-1 bg-royal-100 text-royal-800">Tiket</span>@endif{{ $i->title }}</div><div class="line-clamp-1 text-xs text-gray-500">{{ $i->solution ? 'Solusi: '.$i->solution : $i->problem }}</div></td>
                            <td><div>{{ $i->location->name }}</div><div class="text-xs text-gray-500">{{ $i->device?->name ?? $i->categoryLabel() }}</div></td>
                            <td><x-badge :value="$i->priority" :label="$i->priorityLabel()" /></td>
                            <td><x-badge :value="$i->status" :label="$i->statusLabel()" /></td>
                            <td class="text-xs">{{ $i->handler?->name ?? '-' }}@if ($i->isTicket())<div class="text-gray-500">Pelapor: {{ $i->reporter }}</div>@endif</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            <div class="divide-y divide-gray-100 md:hidden">
                @foreach ($issues as $i)
                    <a href="{{ route('issues.show', $i) }}" class="block px-4 py-3">
                        <div class="flex items-center justify-between gap-2 text-xs"><span class="font-mono font-semibold text-royal-700">{{ $i->code }}</span><x-badge :value="$i->status" :label="$i->statusLabel()" /></div>
                        <div class="mt-1 font-medium text-navy-900">{{ $i->title }}</div>
                        <div class="text-xs text-gray-500">{{ tgl($i->reported_at) }} · {{ $i->location->name }} · {{ $i->priorityLabel() }}</div>
                    </a>
                @endforeach
            </div>
            {{ $issues->links() }}
        @endif
    </div>
</x-app-layout>
