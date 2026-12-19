<x-app-layout title="Audit Log">
    <x-page-header title="Audit Log" subtitle="Jejak seluruh perubahan data, login, akses vault, dan export laporan. Nilai sensitif tidak pernah dicatat." />
    <x-filters search="Cari keterangan…">
        <x-filter-select name="user" :options="$users" placeholder="Semua pengguna" />
        <x-filter-select name="event" :options="\App\Models\AuditLog::EVENTS" placeholder="Semua aksi" />
        <x-filter-select name="module" :options="\App\Models\AuditLog::MODULES" placeholder="Semua modul" />
        <input type="date" name="from" value="{{ request('from') }}" class="form-input md:w-auto">
        <input type="date" name="to" value="{{ request('to') }}" class="form-input md:w-auto">
    </x-filters>
    <div class="card overflow-hidden">
        @if ($logs->isEmpty())<x-empty message="Tidak ada log." icon="shield" />@else
        <div class="table-wrap"><table class="table">
            <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Modul</th><th>Keterangan</th><th class="hidden lg:table-cell">IP</th><th></th></tr></thead>
            <tbody>@foreach ($logs as $l)
                <tr><td class="whitespace-nowrap text-xs">{{ tgl($l->created_at, 'd M Y H:i:s') }}</td><td>{{ $l->user?->name ?? 'Sistem' }}</td>
                <td><x-badge :value="in_array($l->event, ['deleted', 'force_deleted', 'login_failed', 'vault_unlock_failed']) ? 'rusak' : (in_array($l->event, ['created', 'restored']) ? 'baik' : 'info')" :label="$l->eventLabel()" /></td>
                <td class="text-xs">{{ $l->moduleLabel() }}</td><td class="max-w-md truncate">{{ $l->label }}</td><td class="hidden font-mono text-xs lg:table-cell">{{ $l->ip_address }}</td>
                <td class="text-right">@if ($l->old_values || $l->new_values)<a href="{{ route('settings.audit.show', $l) }}" class="text-royal-600 hover:underline">Detail</a>@endif</td></tr>
            @endforeach</tbody>
        </table></div>{{ $logs->links() }}@endif
    </div>
</x-app-layout>
