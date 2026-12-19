<x-app-layout title="Password Vault">
    <div x-data="vault({ unlocked: @js($unlocked), until: @js($unlockedUntil), unlockUrl: @js(route('vault.unlock')), lockUrl: @js(route('vault.lock')) })">
        <x-page-header title="Password Vault" subtitle="Kredensial server, MikroTik, CCTV, WiFi, aplikasi, dan perangkat. Tersimpan terenkripsi AES-256.">
            <x-slot:actions>
                <template x-if="unlocked">
                    <button type="button" @click="lock()" class="btn btn-secondary"><x-icon name="unlock" class="h-4 w-4 text-emerald-600" /> Terbuka <span class="font-mono text-xs" x-text="remaining"></span> · Kunci</button>
                </template>
                <template x-if="!unlocked">
                    <button type="button" @click="showUnlock = true; $nextTick(() => $refs.unlockInput.focus())" class="btn btn-secondary"><x-icon name="lock" class="h-4 w-4" /> Terkunci · Buka</button>
                </template>
                @can('admin')<a href="{{ route('vault.access-log') }}" class="btn btn-secondary"><x-icon name="shield" class="h-4 w-4" /> Log Akses</a>@endcan
                <a href="{{ route('vault.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Tambah Kredensial</a>
            </x-slot:actions>
        </x-page-header>

        @if ($keyMissing)
            <div class="mb-4 rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200"><strong>VAULT_KEY belum diatur di server.</strong> Kredensial tidak dapat disimpan/dibuka. Administrator: jalankan <code>php artisan vault:key</code> lalu <code>php artisan config:cache</code>.</div>
        @endif
        <div class="mb-4 flex items-start gap-3 rounded-lg bg-navy-50 px-4 py-3 text-xs text-navy-700 ring-1 ring-navy-100">
            <x-icon name="shield" class="h-5 w-5 shrink-0" />
            <div>Untuk melihat/menyalin password Anda harus memasukkan ulang password akun. Vault otomatis terkunci setelah {{ config('smileit.vault.unlock_minutes') }} menit, password tampil maksimal 30 detik, dan setiap akses tercatat di log audit.</div>
        </div>

        <x-filters search="Nama sistem, username, URL/IP, PIC…">
            <x-filter-select name="location" :options="$locations" placeholder="Semua lokasi" />
            <x-filter-select name="category" :options="config('smileit.vault_categories')" placeholder="Semua kategori" />
        </x-filters>

        <div class="card overflow-hidden">
            @if ($entries->isEmpty())
                <x-empty message="Belum ada kredensial tersimpan." icon="key" />
            @else
                <div class="divide-y divide-gray-100">
                    @foreach ($entries as $e)
                        <div class="grid gap-3 px-4 py-3 sm:px-5 lg:grid-cols-12 lg:items-center">
                            <div class="min-w-0 lg:col-span-4">
                                <div class="flex items-center gap-2">
                                    <span class="font-medium text-navy-900">{{ $e->name }}</span>
                                    @if ($e->access_level === 'admin')<span class="badge bg-navy-800 text-white" title="Hanya Administrator IT">Admin</span>@endif
                                </div>
                                <div class="text-xs text-gray-500">{{ $e->categoryLabel() }} · {{ $e->location?->name ?? 'Umum' }}{{ $e->pic ? ' · PIC: '.$e->pic : '' }}</div>
                                @if ($e->access_url)<div class="truncate font-mono text-xs text-royal-700">{{ $e->access_url }}</div>@endif
                            </div>
                            <div class="lg:col-span-3">
                                <div class="text-[11px] uppercase tracking-wide text-gray-400">Username</div>
                                <div class="truncate font-mono text-sm">{{ $e->username ?? '-' }}</div>
                            </div>
                            <div class="lg:col-span-3">
                                <div class="text-[11px] uppercase tracking-wide text-gray-400">Password</div>
                                <div class="flex items-center gap-1.5">
                                    <span class="min-w-0 flex-1 truncate font-mono text-sm" x-text="revealed['{{ $e->id }}:secret'] ?? '••••••••••••'"></span>
                                    <button type="button" class="rounded p-1 text-gray-500 hover:bg-gray-100 hover:text-royal-600" @click="toggle({{ $e->id }}, '{{ route('vault.reveal', $e) }}')" :title="revealed['{{ $e->id }}:secret'] !== undefined ? 'Sembunyikan' : 'Lihat'">
                                        <x-icon name="eye" class="h-4 w-4" x-show="revealed['{{ $e->id }}:secret'] === undefined" />
                                        <x-icon name="eye-off" class="h-4 w-4" x-show="revealed['{{ $e->id }}:secret'] !== undefined" x-cloak />
                                    </button>
                                    <button type="button" class="rounded p-1 text-gray-500 hover:bg-gray-100 hover:text-royal-600" @click="copy({{ $e->id }}, '{{ route('vault.reveal', $e) }}')" title="Salin"><x-icon name="copy" class="h-4 w-4" /></button>
                                </div>
                                <div class="text-[11px] text-gray-400">Diganti {{ $e->password_changed_at ? $e->password_changed_at->diffForHumans() : '-' }}</div>
                            </div>
                            <div class="flex items-center gap-2 lg:col-span-2 lg:justify-end">
                                @if ($e->getRawOriginal('secret_notes'))
                                    <button type="button" class="btn btn-ghost btn-sm" @click="toggle({{ $e->id }}, '{{ route('vault.reveal', $e) }}', 'notes')" title="Catatan rahasia"><x-icon name="document" class="h-4 w-4" /></button>
                                @endif
                                <a href="{{ route('vault.edit', $e) }}" class="btn btn-secondary btn-sm"><x-icon name="pencil" class="h-4 w-4" /></a>
                                <form method="POST" action="{{ route('vault.destroy', $e) }}" data-confirm="Hapus kredensial {{ $e->name }}?">@csrf @method('DELETE')<button class="btn btn-danger btn-sm"><x-icon name="trash" class="h-4 w-4" /></button></form>
                            </div>
                            <template x-if="revealed['{{ $e->id }}:notes'] !== undefined">
                                <div class="whitespace-pre-line rounded-lg bg-amber-50 p-3 font-mono text-xs text-amber-900 ring-1 ring-amber-200 lg:col-span-12" x-text="revealed['{{ $e->id }}:notes']"></div>
                            </template>
                            @if ($e->notes)<div class="text-xs text-gray-500 lg:col-span-12">{{ $e->notes }}</div>@endif
                        </div>
                    @endforeach
                </div>
                {{ $entries->links() }}
            @endif
        </div>

        {{-- Modal autentikasi ulang --}}
        <div x-show="showUnlock" x-cloak class="fixed inset-0 z-[70] flex items-center justify-center bg-navy-950/60 p-4" @keydown.escape.window="showUnlock = false">
            <form class="card w-full max-w-sm p-6" @submit.prevent="unlock()" @click.outside="showUnlock = false">
                <div class="mb-4 flex items-center gap-3">
                    <div class="rounded-lg bg-royal-50 p-2 text-royal-600"><x-icon name="lock" class="h-6 w-6" /></div>
                    <div><h3 class="font-semibold text-navy-900">Konfirmasi Identitas</h3><p class="text-xs text-gray-500">Masukkan password akun Anda untuk membuka vault.</p></div>
                </div>
                <input type="password" x-ref="unlockInput" x-model="password" class="form-input" placeholder="Password akun" autocomplete="current-password" required>
                <p class="form-error" x-show="error" x-text="error"></p>
                <div class="mt-4 flex justify-end gap-2">
                    <button type="button" class="btn btn-secondary" @click="showUnlock = false; pending = null">Batal</button>
                    <button class="btn btn-primary" :disabled="loading"><span x-show="!loading">Buka Vault</span><span x-show="loading">Memeriksa…</span></button>
                </div>
            </form>
        </div>
    </div>
</x-app-layout>
