<x-app-layout title="Pengguna & Hak Akses">
    <x-page-header title="Pengguna & Hak Akses" subtitle="Administrator IT: akses penuh · Staff IT: kelola data operasional & vault level staff · Management: hanya baca, tanpa data sensitif.">
        <x-slot:actions><a href="{{ route('settings.users.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Tambah Pengguna</a></x-slot:actions>
    </x-page-header>
    <x-filters search="Nama atau email…"><x-filter-select name="role" :options="config('smileit.roles')" placeholder="Semua role" /></x-filters>
    <div class="card overflow-hidden"><div class="table-wrap"><table class="table">
        <thead><tr><th>Nama</th><th class="hidden md:table-cell">Email</th><th>Role</th><th class="hidden lg:table-cell">Login terakhir</th><th>Status</th><th></th></tr></thead>
        <tbody>@foreach ($users as $u)
            <tr><td><div class="font-medium text-navy-900">{{ $u->name }}</div><div class="text-xs text-gray-500">{{ $u->position }}</div></td><td class="hidden md:table-cell">{{ $u->email }}</td><td><x-badge :value="$u->role" :label="$u->roleLabel()" /></td>
            <td class="hidden text-xs lg:table-cell">{{ $u->last_login_at ? tgl($u->last_login_at, 'd M Y H:i') : 'Belum pernah' }}</td>
            <td><x-badge :value="$u->is_active ? 'aktif' : 'nonaktif'" :label="$u->is_active ? 'Aktif' : 'Nonaktif'" /></td>
            <td class="text-right"><a href="{{ route('settings.users.edit', $u) }}" class="text-royal-600 hover:underline">Edit</a></td></tr>
        @endforeach</tbody>
    </table></div>{{ $users->links() }}</div>
</x-app-layout>
