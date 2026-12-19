<x-app-layout title="Dashboard">
    <x-page-header title="Dashboard" subtitle="Ringkasan kondisi IT {{ $selectedLocation ? '· '.$locations->firstWhere('id', $selectedLocation)?->name : 'semua lokasi' }} — {{ now()->translatedFormat('l, d F Y') }}" />

    {{-- Filter lokasi --}}
    <div class="mb-5 flex gap-2 overflow-x-auto pb-1">
        <a href="{{ route('dashboard') }}" class="btn btn-sm {{ ! $selectedLocation ? 'btn-navy' : 'btn-secondary' }}">Semua Lokasi</a>
        @foreach ($locations as $loc)
            <a href="{{ route('dashboard', ['location' => $loc->id]) }}" class="btn btn-sm {{ $selectedLocation === $loc->id ? 'btn-navy' : 'btn-secondary' }}">{{ $loc->name }}</a>
        @endforeach
    </div>

    @php $q = $selectedLocation ? ['location' => $selectedLocation] : []; @endphp
    <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
        <x-stat label="Total perangkat" :value="$stats['devices']" icon="cpu" tone="navy" :href="route('devices.index', $q)" :note="$stats['devices_problem'] ? $stats['devices_problem'].' perlu perhatian/rusak' : null" />
        <x-stat label="Permasalahan aktif" :value="$stats['issues_active']" icon="bug" tone="red" :href="route('issues.index', $q)" :note="collect([$stats['tickets_new'] ? $stats['tickets_new'].' tiket baru' : null, $stats['issues_critical'] ? $stats['issues_critical'].' tinggi/kritis' : null])->filter()->implode(' · ') ?: null" />
        <x-stat label="Maintenance 14 hari ke depan" :value="$stats['maint_due']" icon="wrench" tone="amber" :href="route('maintenances.index', $q + ['status' => 'dijadwalkan'])" :note="$stats['maint_overdue'] ? $stats['maint_overdue'].' terlambat' : null" />
        <x-stat label="Masalah selesai bulan ini" :value="$stats['issues_resolved_month']" icon="check-circle" tone="emerald" />
    </div>

    <div class="mt-6 grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-header">
                <h2 class="card-title">Permasalahan Aktif</h2>
                <a href="{{ route('issues.index', $q) }}" class="text-xs font-medium text-royal-600 hover:underline">Lihat semua</a>
            </div>
            @forelse ($activeIssues as $i)
                <a href="{{ route('issues.show', $i) }}" class="flex items-start gap-3 border-b border-gray-50 px-4 py-3 last:border-0 hover:bg-gray-50 sm:px-5">
                    <x-badge :value="$i->priority" :label="$i->priorityLabel()" class="mt-0.5" />
                    <div class="min-w-0 flex-1">
                        <div class="truncate text-sm font-medium text-navy-900">{{ $i->title }}</div>
                        <div class="truncate text-xs text-gray-500">{{ $i->code }} · {{ $i->location->name }}{{ $i->device ? ' · '.$i->device->name : '' }} · {{ tgl($i->reported_at) }}</div>
                    </div>
                    <x-badge :value="$i->status" :label="$i->statusLabel()" />
                </a>
            @empty
                <x-empty message="Tidak ada permasalahan aktif. 🎉" icon="check-circle" />
            @endforelse
        </div>

        <div class="card">
            <div class="card-header"><h2 class="card-title">Kondisi Perangkat</h2></div>
            <div class="card-body space-y-3">
                @php $total = max($stats['devices'], 1); $condColors = ['baik' => 'bg-emerald-500', 'perlu_perhatian' => 'bg-amber-400', 'dalam_perbaikan' => 'bg-orange-500', 'rusak' => 'bg-red-500']; @endphp
                @foreach (config('smileit.device_conditions') as $key => $label)
                    @php $n = $conditions[$key] ?? 0; @endphp
                    <a href="{{ route('devices.index', $q + ['condition' => $key]) }}" class="block">
                        <div class="mb-1 flex justify-between text-xs"><span class="text-gray-600">{{ $label }}</span><span class="font-semibold text-navy-800">{{ $n }}</span></div>
                        <div class="h-2 rounded-full bg-gray-100"><div class="h-2 rounded-full {{ $condColors[$key] }}" style="width: {{ round($n / $total * 100) }}%"></div></div>
                    </a>
                @endforeach
                <div class="border-t border-gray-100 pt-3">
                    <div class="mb-2 text-xs font-semibold uppercase tracking-wide text-gray-400">Per kategori</div>
                    <div class="flex flex-wrap gap-1.5">
                        @forelse ($byCategory as $c)
                            <a href="{{ route('devices.index', $q + ['category' => $c->id]) }}" class="badge bg-navy-50 text-navy-700 ring-1 ring-navy-100 hover:bg-navy-100">{{ $c->name }} · {{ $c->devices_count }}</a>
                        @empty
                            <span class="text-xs text-gray-400">Belum ada perangkat terdaftar.</span>
                        @endforelse
                    </div>
                </div>
            </div>
        </div>

        <div class="card">
            <div class="card-header">
                <h2 class="card-title">Jadwal Maintenance</h2>
                <a href="{{ route('maintenances.index', $q) }}" class="text-xs font-medium text-royal-600 hover:underline">Semua</a>
            </div>
            @forelse ($upcomingMaint as $m)
                <a href="{{ route('maintenances.show', $m) }}" class="flex items-center gap-3 border-b border-gray-50 px-4 py-3 last:border-0 hover:bg-gray-50 sm:px-5">
                    <div class="w-12 shrink-0 rounded-lg py-1 text-center {{ $m->isOverdue() ? 'bg-red-50 text-red-700' : 'bg-royal-50 text-royal-700' }}">
                        <div class="text-base font-semibold leading-none">{{ $m->scheduled_date->format('d') }}</div>
                        <div class="text-[10px] uppercase">{{ $m->scheduled_date->translatedFormat('M') }}</div>
                    </div>
                    <div class="min-w-0">
                        <div class="truncate text-sm font-medium text-navy-900">{{ $m->title }}</div>
                        <div class="truncate text-xs {{ $m->isOverdue() ? 'text-red-600' : 'text-gray-500' }}">{{ $m->isOverdue() ? 'Terlambat · ' : '' }}{{ $m->location->name }}</div>
                    </div>
                </a>
            @empty
                <x-empty message="Tidak ada jadwal dalam 30 hari." icon="calendar" />
            @endforelse
        </div>

        <div class="card lg:col-span-2">
            <div class="card-header">
                <h2 class="card-title">Aktivitas Terbaru</h2>
                <div class="flex items-center gap-3">
                    <span class="text-xs text-gray-500">Hari ini: {{ $stats['activities_today'] }}</span>
                    @can('manage')<a href="{{ route('activities.create') }}" class="btn btn-primary btn-sm"><x-icon name="plus" class="h-4 w-4" /> Catat</a>@endcan
                </div>
            </div>
            @forelse ($recentActivities as $a)
                <div class="flex items-start gap-3 border-b border-gray-50 px-4 py-3 last:border-0 sm:px-5">
                    <div class="flex h-8 w-8 shrink-0 items-center justify-center rounded-full bg-navy-50 text-[11px] font-semibold text-navy-700">{{ $a->user?->initials() }}</div>
                    <div class="min-w-0 flex-1">
                        <div class="text-sm text-navy-900"><span class="font-medium">{{ $a->title }}</span></div>
                        <div class="text-xs text-gray-500">{{ $a->user?->name }} · {{ $a->categoryLabel() }} · {{ $a->location?->name ?? '-' }} · {{ tgl($a->date) }}</div>
                    </div>
                    @if ($a->status === 'berlanjut')<x-badge value="berlanjut" label="Follow up" />@endif
                </div>
            @empty
                <x-empty message="Belum ada catatan aktivitas." icon="clipboard" />
            @endforelse
        </div>

        <div class="card lg:col-span-3">
            <div class="card-header"><h2 class="card-title">Ringkasan per Lokasi</h2></div>
            <div class="grid grid-cols-2 divide-x divide-y divide-gray-100 sm:grid-cols-4 sm:divide-y-0">
                @foreach ($locations as $loc)
                    <a href="{{ route('dashboard', ['location' => $loc->id]) }}" class="p-4 hover:bg-gray-50">
                        <div class="text-xs text-gray-500">{{ $loc->typeLabel() }}</div>
                        <div class="font-medium text-navy-900">{{ $loc->name }}</div>
                        <div class="mt-1 text-xs text-gray-600">{{ $loc->devices()->count() }} perangkat · <span class="{{ ($issuesPerLocation[$loc->id] ?? 0) ? 'font-semibold text-red-600' : '' }}">{{ $issuesPerLocation[$loc->id] ?? 0 }} masalah aktif</span></div>
                    </a>
                @endforeach
            </div>
        </div>
    </div>
</x-app-layout>
