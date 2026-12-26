@php
    $q = $selectedLocation ? ['location' => $selectedLocation] : [];
    $locationName = $selectedLocation ? $locations->firstWhere('id', $selectedLocation)?->name : null;
    $headline = match (true) {
        $stats['issues_critical'] > 0 => $stats['issues_critical'].' masalah mendesak menunggu',
        $stats['issues_active'] > 0 => $stats['issues_active'].' masalah aktif, tidak ada yang mendesak',
        $stats['maint_overdue'] > 0 => $stats['maint_overdue'].' maintenance terlambat',
        $stats['devices_problem'] > 0 => $stats['devices_problem'].' perangkat perlu perhatian',
        default => 'Tidak ada masalah aktif',
    };
    $condTone = ['baik' => 'st-ok', 'perlu_perhatian' => 'st-warn', 'dalam_perbaikan' => 'st-prog', 'rusak' => 'st-bad'];
    $mapLimit = 150;
    $shown = $locations->flatMap(fn ($loc) => ($mapDevices[$loc->id] ?? collect())->take($mapLimit)->map(fn ($d) => [
        'id' => $d->id,
        'code' => $d->asset_code,
        'name' => $d->name,
        'category' => $d->category?->name,
        'place' => $loc->name.($d->room ? ', '.$d->room : ''),
        'user' => $d->assigned_to,
        'condition' => $d->conditionLabel(),
        'tone' => $condTone[$d->condition] ?? 'st-off',
        'issues' => $d->active_issues_count,
        'url' => route('devices.show', $d),
        'issuesUrl' => route('issues.index', ['device' => $d->id]),
        'reportUrl' => Gate::allows('manage') ? route('issues.create', ['device' => $d->id]) : null,
    ]))->values();
@endphp
<x-app-layout title="Dashboard">
    <div class="mb-6">
        <h1 class="text-2xl font-semibold text-balance text-navy-900 sm:text-3xl">{{ $headline }}</h1>
        <p class="mt-1 text-sm text-gray-500">{{ now()->translatedFormat('l, d F Y') }} · {{ $locationName ?? 'Semua lokasi' }}@if ($locationName) · <a href="{{ route('dashboard') }}" class="text-royal-600 hover:underline">Tampilkan semua lokasi</a>@endif</p>
    </div>

    <div class="mb-8 grid grid-cols-2 gap-x-6 gap-y-5 lg:grid-cols-4">
        <x-stat label="Permasalahan aktif" :value="$stats['issues_active']" :href="route('issues.index', $q)" alert :note="collect([$stats['tickets_new'] ? $stats['tickets_new'].' tiket baru' : null, $stats['issues_critical'] ? $stats['issues_critical'].' tinggi/kritis' : null])->filter()->implode(' · ') ?: null" />
        <x-stat label="Maintenance 14 hari ke depan" :value="$stats['maint_due']" :href="route('maintenances.index', $q + ['status' => 'dijadwalkan'])" alert :note="$stats['maint_overdue'] ? $stats['maint_overdue'].' terlambat' : null" />
        <x-stat label="Total perangkat" :value="$stats['devices']" :href="route('devices.index', $q)" alert :note="$stats['devices_problem'] ? $stats['devices_problem'].' perlu perhatian/rusak' : null" />
        <x-stat label="Masalah selesai bulan ini" :value="$stats['issues_resolved_month']" />
    </div>

    {{-- Peta perangkat per lokasi: satu kotak = satu perangkat --}}
    <section x-data="deviceMap(@js($shown))" @keydown.escape.window="close()" class="mb-8">
        <div class="mb-3 flex flex-wrap items-baseline justify-between gap-x-6 gap-y-2">
            <h2 class="text-base font-semibold text-navy-900">Lokasi dan perangkat</h2>
            <div class="flex flex-wrap gap-x-4 gap-y-1">
                @foreach (config('smileit.device_conditions') as $key => $label)
                    <a href="{{ route('devices.index', $q + ['condition' => $key]) }}" class="st {{ $condTone[$key] }} py-1 !text-gray-600 hover:underline"
                       @mouseenter="highlight = '{{ $condTone[$key] }}'" @mouseleave="highlight = null">{{ $label }} <span class="font-semibold tabular-nums text-navy-900">{{ $conditions[$key] ?? 0 }}</span></a>
                @endforeach
            </div>
        </div>
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($locations as $loc)
                @php
                    $all = $mapDevices[$loc->id] ?? collect();
                    $active = $issuesPerLocation[$loc->id] ?? 0;
                    $on = $selectedLocation === $loc->id;
                @endphp
                <div class="card flex flex-col p-3 sm:p-4 {{ $on ? 'ring-2 !ring-royal-600' : '' }}">
                    <a href="{{ $on ? route('dashboard') : route('dashboard', ['location' => $loc->id]) }}" class="group block" @if ($on) aria-current="true" @endif title="{{ $on ? 'Tampilkan semua lokasi' : 'Tampilkan hanya '.$loc->name }}">
                        <span class="block font-semibold text-navy-900 group-hover:text-royal-600">{{ $loc->name }}</span>
                        <span class="mt-0.5 block text-sm {{ $active ? 'text-red-600' : 'text-gray-500' }}">{{ $active ? $active.' masalah aktif' : 'Tidak ada masalah' }}</span>
                    </a>
                    @if ($all->isNotEmpty())
                        <div class="mt-3 flex flex-wrap gap-1.5">
                            @foreach ($all->take($mapLimit) as $d)
                                <a href="{{ route('devices.show', $d) }}" class="dev {{ $condTone[$d->condition] ?? 'st-off' }}" title="{{ $d->name }} · {{ $d->conditionLabel() }}" aria-label="{{ $d->name }}, {{ $d->conditionLabel() }}"
                                   @click="show({{ $d->id }}, $event)" :class="{ 'is-open': openId === {{ $d->id }}, 'is-dim': highlight && highlight !== '{{ $condTone[$d->condition] ?? 'st-off' }}' }"></a>
                            @endforeach
                        </div>
                        @if ($all->count() > $mapLimit)
                            <a href="{{ route('devices.index', ['location' => $loc->id]) }}" class="mt-2 text-xs text-royal-600 hover:underline">+{{ $all->count() - $mapLimit }} lainnya</a>
                        @endif
                    @endif
                    <div class="mt-auto pt-3 text-xs text-gray-500">{{ $all->count() }} perangkat · {{ $loc->typeLabel() }}</div>
                </div>
            @endforeach
        </div>
        @if ($byCategory->isNotEmpty())
            <div class="mt-3 flex flex-wrap items-baseline gap-x-4 gap-y-1 text-sm">
                @foreach ($byCategory as $c)
                    <a href="{{ route('devices.index', $q + ['category' => $c->id]) }}" class="text-gray-500 hover:text-royal-600 hover:underline">{{ $c->name }} <span class="font-medium tabular-nums text-gray-700">{{ $c->devices_count }}</span></a>
                @endforeach
            </div>
        @else
            <p class="mt-3 text-sm text-gray-500">Belum ada perangkat terdaftar.</p>
        @endif

        {{-- Ringkasan perangkat yang diklik: panel kanan di layar lebar, dari bawah di HP --}}
        <div x-show="current" x-cloak x-transition.opacity.duration.150ms class="fixed inset-0 z-[60] bg-black/50 lg:hidden" @click="close()"></div>
        <aside x-show="current" x-cloak role="dialog" aria-label="Ringkasan perangkat"
               x-transition:enter="transition duration-200 ease-out" x-transition:enter-start="translate-y-6 opacity-0 lg:translate-x-6 lg:translate-y-0" x-transition:enter-end="translate-x-0 translate-y-0 opacity-100"
               class="fixed inset-x-0 bottom-0 z-[70] flex max-h-[85vh] flex-col overflow-y-auto rounded-t-2xl bg-raised p-5 shadow-2xl ring-1 ring-gray-300 lg:inset-y-0 lg:left-auto lg:right-0 lg:max-h-none lg:w-96 lg:rounded-none">
            <template x-if="current">
                <div class="flex flex-1 flex-col">
                    <div class="flex items-center gap-1">
                        <button type="button" class="btn btn-ghost btn-sm" @click="step(-1)" aria-label="Perangkat sebelumnya"><x-icon name="chevron-down" class="h-5 w-5 rotate-90" /></button>
                        <button type="button" class="btn btn-ghost btn-sm" @click="step(1)" aria-label="Perangkat berikutnya"><x-icon name="chevron-down" class="h-5 w-5 -rotate-90" /></button>
                        <span class="text-xs tabular-nums text-gray-500" x-text="position + ' dari ' + devices.length"></span>
                        <button type="button" x-ref="close" class="btn btn-ghost btn-sm ml-auto" @click="close()" aria-label="Tutup"><x-icon name="x" /></button>
                    </div>
                    <h3 class="mt-4 text-xl font-semibold text-balance text-navy-900" x-text="current.name"></h3>
                    <div class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-1"><span class="font-mono text-sm text-gray-500" x-text="current.code"></span><span class="st" :class="current.tone" x-text="current.condition"></span></div>
                    <dl class="mt-4 divide-y divide-gray-200">
                        <div class="dl-row"><dt>Lokasi</dt><dd x-text="current.place"></dd></div>
                        <div class="dl-row"><dt>Kategori</dt><dd x-text="current.category || '-'"></dd></div>
                        <div class="dl-row"><dt>Pengguna</dt><dd x-text="current.user || '-'"></dd></div>
                        <div class="dl-row"><dt>Masalah aktif</dt><dd><a x-show="current.issues" :href="current.issuesUrl" class="font-medium text-red-600 hover:underline" x-text="current.issues + ' masalah'"></a><span x-show="! current.issues">Tidak ada</span></dd></div>
                    </dl>
                    <div class="mt-5 flex flex-col gap-2 lg:mt-auto">
                        <a :href="current.url" class="btn btn-primary py-2.5">Buka halaman perangkat</a>
                        <a x-show="current.reportUrl" :href="current.reportUrl" class="btn btn-secondary py-2.5">Catat masalah</a>
                    </div>
                </div>
            </template>
        </aside>
    </section>

    {{-- Masalah aktif menurut status --}}
    <section class="mb-8">
        <div class="mb-3 flex items-baseline justify-between gap-4">
            <h2 class="text-base font-semibold text-navy-900">Permasalahan aktif</h2>
            <a href="{{ route('issues.index', $q) }}" class="text-sm text-royal-600 hover:underline">Lihat semua</a>
        </div>
        @if ($stats['issues_active'] === 0)
            <div class="card"><x-empty message="Tidak ada permasalahan aktif." icon="check-circle" /></div>
        @else
            <div class="grid items-start gap-3 lg:grid-cols-3">
                @foreach ($issuesByStatus as $status => $group)
                    <div class="card overflow-hidden">
                        <a href="{{ route('issues.index', $q + ['status' => $status]) }}" class="flex items-baseline justify-between gap-2 px-4 py-3 hover:bg-gray-50">
                            <span class="card-title">{{ config('smileit.issue_statuses.'.$status) }}</span>
                            <span class="text-sm tabular-nums text-gray-500">{{ $group['total'] }}</span>
                        </a>
                        @forelse ($group['items'] as $i)
                            <a href="{{ route('issues.show', $i) }}" class="block border-t border-line px-4 py-3 hover:bg-gray-50">
                                <span class="line-clamp-2 text-sm font-medium text-navy-900">{{ $i->title }}</span>
                                <span class="mt-1 flex flex-wrap items-center gap-x-3 gap-y-0.5 text-xs text-gray-500">
                                    <x-badge :value="$i->priority" :label="$i->priorityLabel()" />
                                    <span>{{ $i->location->name }}{{ $i->device ? ', '.$i->device->name : '' }}</span>
                                    <span>{{ tgl($i->reported_at, 'd M') }}</span>
                                </span>
                            </a>
                        @empty
                            <p class="border-t border-line px-4 py-3 text-sm text-gray-500">Kosong</p>
                        @endforelse
                        @if ($group['total'] > $group['items']->count())
                            <a href="{{ route('issues.index', $q + ['status' => $status]) }}" class="block border-t border-line px-4 py-2.5 text-sm text-royal-600 hover:bg-gray-50">{{ $group['total'] - $group['items']->count() }} lainnya</a>
                        @endif
                    </div>
                @endforeach
            </div>
        @endif
    </section>

    <div class="grid items-start gap-x-8 gap-y-8 lg:grid-cols-5">
        <section class="lg:col-span-2">
            <div class="mb-3 flex items-baseline justify-between gap-4">
                <h2 class="text-base font-semibold text-navy-900">Jadwal maintenance</h2>
                <a href="{{ route('maintenances.index', $q) }}" class="text-sm text-royal-600 hover:underline">Lihat semua</a>
            </div>
            <div class="card divide-y divide-line overflow-hidden">
                @forelse ($upcomingMaint as $m)
                    <a href="{{ route('maintenances.show', $m) }}" class="flex items-center gap-4 px-4 py-3 hover:bg-gray-50">
                        <span class="w-9 shrink-0 text-center {{ $m->isOverdue() ? 'text-red-600' : 'text-navy-900' }}">
                            <span class="block text-lg font-semibold leading-none tabular-nums">{{ $m->scheduled_date->format('d') }}</span>
                            <span class="block text-xs">{{ $m->scheduled_date->translatedFormat('M') }}</span>
                        </span>
                        <span class="min-w-0">
                            <span class="block truncate text-sm font-medium text-navy-900">{{ $m->title }}</span>
                            <span class="block truncate text-xs {{ $m->isOverdue() ? 'text-red-600' : 'text-gray-500' }}">{{ $m->isOverdue() ? 'Terlambat · ' : '' }}{{ $m->location->name }}</span>
                        </span>
                    </a>
                @empty
                    <x-empty message="Tidak ada jadwal dalam 30 hari." icon="calendar" />
                @endforelse
            </div>
        </section>

        <section class="lg:col-span-3">
            <div class="mb-3 flex items-baseline justify-between gap-4">
                <h2 class="text-base font-semibold text-navy-900">Aktivitas terbaru</h2>
                <span class="flex items-baseline gap-4 text-sm text-gray-500">Hari ini: {{ $stats['activities_today'] }} @can('manage')<a href="{{ route('activities.create') }}" class="text-royal-600 hover:underline">Catat aktivitas</a>@endcan</span>
            </div>
            <div class="card divide-y divide-line overflow-hidden">
                @forelse ($recentActivities as $a)
                    <div class="flex items-start justify-between gap-3 px-4 py-3">
                        <div class="min-w-0">
                            <div class="text-sm font-medium text-navy-900">{{ $a->title }}</div>
                            <div class="mt-0.5 text-xs text-gray-500">{{ $a->user?->name }} · {{ $a->categoryLabel() }} · {{ $a->location?->name ?? '-' }} · {{ tgl($a->date) }}</div>
                        </div>
                        @if ($a->status === 'berlanjut')<x-badge value="berlanjut" label="Follow up" />@endif
                    </div>
                @empty
                    <x-empty message="Belum ada catatan aktivitas." icon="clipboard" />
                @endforelse
            </div>
        </section>
    </div>
</x-app-layout>
