<x-app-layout title="Log Akses Vault">
    <x-page-header title="Log Akses Password Vault" subtitle="Siapa melihat atau menyalin password, kapan, dan dari mana." :back="route('vault.index')" />
    <div class="card overflow-hidden">
        @if ($logs->isEmpty())
            <x-empty message="Belum ada akses tercatat." icon="shield" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aksi</th><th>Kredensial</th><th class="hidden md:table-cell">IP</th></tr></thead>
                    <tbody>
                    @foreach ($logs as $l)
                        <tr>
                            <td class="whitespace-nowrap text-xs">{{ tgl($l->created_at, 'd M Y H:i:s') }}</td>
                            <td>{{ $l->user?->name ?? '-' }}</td>
                            <td><x-badge value="info" :label="\App\Models\VaultAccessLog::ACTIONS[$l->action] ?? $l->action" /></td>
                            <td><a href="{{ route('vault.access-log', ['entry' => $l->vault_entry_id]) }}" class="text-royal-600 hover:underline">{{ $l->entry?->name ?? '(dihapus)' }}</a></td>
                            <td class="hidden font-mono text-xs md:table-cell">{{ $l->ip_address }}</td>
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $logs->links() }}
        @endif
    </div>
</x-app-layout>
