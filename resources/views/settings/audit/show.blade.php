<x-app-layout title="Detail Audit">
    <x-page-header :title="$log->eventLabel().' · '.$log->moduleLabel()" :subtitle="$log->label" :back="route('settings.audit.index')" />
    <div class="card mb-4 card-body grid gap-2 text-sm sm:grid-cols-2">
        <div><span class="text-gray-500">Waktu:</span> {{ tgl($log->created_at, 'd M Y H:i:s') }}</div>
        <div><span class="text-gray-500">Pengguna:</span> {{ $log->user?->name ?? 'Sistem' }}</div>
        <div><span class="text-gray-500">IP:</span> {{ $log->ip_address ?? '-' }}</div>
        <div class="truncate"><span class="text-gray-500">URL:</span> {{ $log->url ?? '-' }}</div>
    </div>
    @php $keys = collect(array_keys($log->old_values ?? []))->merge(array_keys($log->new_values ?? []))->unique(); @endphp
    <div class="card overflow-hidden"><div class="table-wrap"><table class="table">
        <thead><tr><th>Kolom</th><th>Sebelum</th><th>Sesudah</th></tr></thead>
        <tbody>@foreach ($keys as $k)
            <tr><td class="font-mono text-xs">{{ $k }}</td><td class="text-xs text-red-700">{{ is_array($v = $log->old_values[$k] ?? null) ? json_encode($v) : $v }}</td><td class="text-xs text-emerald-700">{{ is_array($v = $log->new_values[$k] ?? null) ? json_encode($v) : $v }}</td></tr>
        @endforeach</tbody>
    </table></div></div>
</x-app-layout>
