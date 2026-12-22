@php $s = $data['summary']; $qs = request()->only('from', 'to', 'location', 'user'); @endphp
<x-app-layout title="Laporan">
    <x-page-header title="Aktivitas & Laporan" subtitle="Rekap pekerjaan, permasalahan, solusi, maintenance, dan tindak lanjut untuk HR/management.">
        <x-slot:actions>
            <a href="{{ route('reports.pdf', $qs) }}" class="btn btn-navy"><x-icon name="download" class="h-4 w-4" /> Export PDF</a>
            <a href="{{ route('reports.excel', $qs) }}" class="btn btn-success"><x-icon name="download" class="h-4 w-4" /> Export Excel</a>
        </x-slot:actions>
    </x-page-header>

    <form method="GET" class="card mb-5 flex flex-col gap-2 p-3 md:flex-row md:flex-wrap md:items-end">
        <div><label class="form-label text-xs">Dari</label><input type="date" name="from" value="{{ $data['from']->toDateString() }}" class="form-input"></div>
        <div><label class="form-label text-xs">Sampai</label><input type="date" name="to" value="{{ $data['to']->toDateString() }}" class="form-input"></div>
        <div><label class="form-label text-xs">Lokasi</label><x-filter-select name="location" :options="$locations" placeholder="Semua lokasi" /></div>
        <div><label class="form-label text-xs">Petugas</label><x-filter-select name="user" :options="$users" placeholder="Semua petugas" /></div>
        <button class="btn btn-primary">Tampilkan</button>
        <div class="flex gap-1 md:ml-auto">
            <a class="btn btn-secondary btn-sm" href="{{ route('reports.index', ['from' => today()->toDateString(), 'to' => today()->toDateString()] + request()->only('location', 'user')) }}">Hari ini</a>
            <a class="btn btn-secondary btn-sm" href="{{ route('reports.index', ['from' => today()->startOfWeek()->toDateString(), 'to' => today()->toDateString()] + request()->only('location', 'user')) }}">Minggu ini</a>
            <a class="btn btn-secondary btn-sm" href="{{ route('reports.index', ['from' => today()->startOfMonth()->toDateString(), 'to' => today()->toDateString()] + request()->only('location', 'user')) }}">Bulan ini</a>
            <a class="btn btn-secondary btn-sm" href="{{ route('reports.index', ['from' => today()->subMonthNoOverflow()->startOfMonth()->toDateString(), 'to' => today()->subMonthNoOverflow()->endOfMonth()->toDateString()] + request()->only('location', 'user')) }}">Bulan lalu</a>
        </div>
    </form>

    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat label="Aktivitas tercatat" :value="$s['activities']" icon="clipboard" tone="navy" :note="null" />
        <x-stat label="Total jam kerja tercatat" :value="round($s['activity_minutes'] / 60, 1).' jam'" icon="clock" tone="royal" />
        <x-stat label="Masalah baru / selesai" :value="$s['issues_new'].' / '.$s['issues_resolved']" icon="bug" tone="red" :note="$s['issues_open'] ? $s['issues_open'].' masih aktif' : null" />
        <x-stat label="Maintenance selesai" :value="$s['maint_done']" icon="wrench" tone="emerald" :note="$s['maint_cost'] ? 'Biaya '.rupiah($s['maint_cost']) : null" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        @foreach ([['Aktivitas per Kategori', $data['byCategory']->mapWithKeys(fn ($v, $k) => [config('smileit.activity_categories.'.$k, $k) => $v])], ['Aktivitas per Petugas', $data['byUser']], ['Masalah per Kategori', $data['issuesByCategory']->mapWithKeys(fn ($v, $k) => [config('smileit.issue_categories.'.$k, $k) => $v])]] as [$label, $rows])
            <div class="card">
                <div class="card-header"><h2 class="card-title">{{ $label }}</h2></div>
                <div class="card-body space-y-2">
                    @php $max = max($rows->max() ?? 1, 1); @endphp
                    @forelse ($rows as $k => $v)
                        <div><div class="flex justify-between text-xs"><span class="text-gray-600">{{ $k }}</span><span class="font-semibold">{{ $v }}</span></div><div class="mt-1 h-1.5 rounded-full bg-gray-100"><div class="h-1.5 rounded-full bg-royal-500" style="width: {{ round($v / $max * 100) }}%"></div></div></div>
                    @empty
                        <p class="text-sm text-gray-500">Tidak ada data.</p>
                    @endforelse
                </div>
            </div>
        @endforeach
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="card-header"><h2 class="card-title">Permasalahan & Solusi pada Periode</h2><span class="text-xs text-gray-500">{{ $data['issues']->count() }}</span></div>
        @if ($data['issues']->isEmpty())
            <p class="px-5 py-4 text-sm text-gray-500">Tidak ada.</p>
        @else
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Kode</th><th>Tanggal</th><th>Lokasi</th><th>Permasalahan</th><th class="hidden lg:table-cell">Solusi</th><th>Status</th></tr></thead>
                <tbody>@foreach ($data['issues'] as $i)
                    <tr><td class="font-mono text-xs"><a href="{{ route('issues.show', $i) }}" class="text-royal-600 hover:underline">{{ $i->code }}</a></td><td class="whitespace-nowrap text-xs">{{ tgl($i->reported_at) }}</td><td>{{ $i->location->name }}</td><td>{{ $i->title }}</td><td class="hidden max-w-sm text-xs lg:table-cell">{{ \Illuminate\Support\Str::limit($i->solution, 120) }}</td><td><x-badge :value="$i->status" :label="$i->statusLabel()" /></td></tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-2">
        <div class="card overflow-hidden">
            <div class="card-header"><h2 class="card-title">Maintenance pada Periode</h2><span class="text-xs text-gray-500">{{ $data['maintenances']->count() }}</span></div>
            @forelse ($data['maintenances'] as $m)
                <a href="{{ route('maintenances.show', $m) }}" class="flex items-center gap-3 border-b border-gray-50 px-5 py-2 text-sm last:border-0 hover:bg-gray-50"><span class="w-20 shrink-0 text-xs text-gray-500">{{ tgl($m->scheduled_date, 'd M') }}</span><span class="flex-1 truncate">{{ $m->title }}</span><x-badge :value="$m->status" :label="$m->statusLabel()" /></a>
            @empty
                <p class="px-5 py-4 text-sm text-gray-500">Tidak ada.</p>
            @endforelse
        </div>
        <div class="card overflow-hidden">
            <div class="card-header"><h2 class="card-title">Tindak Lanjut Terbuka</h2><span class="text-xs text-gray-500">{{ $data['followUps']->count() }}</span></div>
            @forelse ($data['followUps'] as $a)
                <div class="border-b border-gray-50 px-5 py-2 text-sm last:border-0"><div class="font-medium text-navy-900">{{ $a->title }}</div><div class="text-xs text-amber-700">{{ $a->follow_up }}</div><div class="text-xs text-gray-500">{{ tgl($a->date) }} · {{ $a->user?->name }}</div></div>
            @empty
                <p class="px-5 py-4 text-sm text-gray-500">Tidak ada tindak lanjut terbuka.</p>
            @endforelse
        </div>
    </div>

    <div class="card mt-6 overflow-hidden">
        <div class="card-header"><h2 class="card-title">Detail Aktivitas</h2><span class="text-xs text-gray-500">{{ $data['activities']->count() }}</span></div>
        @if ($data['activities']->isEmpty())
            <p class="px-5 py-4 text-sm text-gray-500">Tidak ada.</p>
        @else
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Tanggal</th><th>Petugas</th><th>Kategori</th><th>Pekerjaan</th><th class="hidden md:table-cell">Durasi</th><th>Status</th></tr></thead>
                <tbody>@foreach ($data['activities'] as $a)
                    <tr><td class="whitespace-nowrap text-xs">{{ tgl($a->date) }}</td><td>{{ $a->user?->name }}</td><td class="text-xs">{{ $a->categoryLabel() }}</td><td>{{ $a->title }}</td><td class="hidden text-xs md:table-cell">{{ $a->durationLabel() }}</td><td><x-badge :value="$a->status" :label="$a->statusLabel()" /></td></tr>
                @endforeach</tbody>
            </table></div>
        @endif
    </div>
</x-app-layout>
