<x-app-layout :title="$issue->code">
    <x-page-header :title="$issue->title" :subtitle="$issue->code.' · '.tgl($issue->reported_at).' · '.$issue->location->name" :back="route('issues.index')">
        <x-slot:actions>
            @if (! $issue->trashed() && Gate::allows('manage'))
                <a href="{{ route('activities.create', ['issue' => $issue->id]) }}" class="btn btn-secondary"><x-icon name="clipboard" class="h-4 w-4" /> Catat Aktivitas</a>
                <a href="{{ route('issues.edit', $issue) }}" class="btn btn-primary"><x-icon name="pencil" class="h-4 w-4" /> Edit</a>
                <x-delete-button :action="route('issues.destroy', $issue)" />
            @endif
        </x-slot:actions>
    </x-page-header>
    @if ($issue->trashed())
        <div class="mb-4 rounded-lg bg-amber-50 px-4 py-3 text-sm text-amber-800 ring-1 ring-amber-200">Permasalahan ini sudah dihapus dan ada di Sampah. Data hanya bisa dilihat; pulihkan dulu untuk mengubahnya.</div>
    @endif

    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="card">
                <div class="card-body space-y-5">
                    @foreach (['problem' => 'Permasalahan / Gejala', 'cause' => 'Penyebab', 'troubleshooting' => 'Tindakan Troubleshooting', 'solution' => 'Solusi'] as $field => $label)
                        <div>
                            <h3 class="mb-1 text-xs font-semibold uppercase tracking-wide {{ $field === 'solution' ? 'text-emerald-700' : 'text-gray-500' }}">{{ $label }}</h3>
                            @if ($issue->$field)
                                <div class="whitespace-pre-line text-sm text-gray-800 {{ $field === 'solution' ? 'rounded-lg bg-emerald-50 p-3 ring-1 ring-emerald-100' : '' }}">{{ $issue->$field }}</div>
                            @else
                                <div class="text-sm text-gray-400">Belum diisi.</div>
                            @endif
                        </div>
                    @endforeach
                </div>
            </div>

            <div class="card">
                <div class="card-header"><h2 class="card-title">Dokumentasi</h2></div>
                <div class="card-body"><x-attachment-list :items="$issue->attachments" /></div>
            </div>

            <div class="card" id="timeline">
                <div class="card-header"><h2 class="card-title">Riwayat Penanganan</h2></div>
                @can('manage')
                    <form method="POST" action="{{ route('issues.updates.store', $issue) }}" class="grid gap-2 border-b border-gray-100 p-4 sm:grid-cols-4">
                        @csrf
                        <textarea name="note" rows="2" class="form-input sm:col-span-3" placeholder="Tambah catatan progres, cth. sudah ganti kabel, menunggu sparepart…" required></textarea>
                        <div class="flex flex-col gap-2">
                            @if ($issue->isTicket())
                                <label class="flex items-center gap-1.5 text-xs text-gray-600"><input type="hidden" name="is_public" value="0"><input type="checkbox" name="is_public" value="1" checked class="h-4 w-4 rounded border-gray-300 text-royal-600"> Tampilkan ke pelapor</label>
                            @endif
                            <select name="status" class="form-input"><option value="">Status tetap</option>@foreach (config('smileit.issue_statuses') as $k => $v)<option value="{{ $k }}">{{ $v }}</option>@endforeach</select>
                            <button class="btn btn-primary btn-sm">Tambah</button>
                        </div>
                    </form>
                @endcan
                <ol class="space-y-4 p-5">
                    @foreach ($issue->updates as $u)
                        <li class="relative border-l-2 border-gray-200 pl-4">
                            <span class="absolute -left-[5px] top-1.5 h-2 w-2 rounded-full bg-navy-400"></span>
                            <div class="text-xs text-gray-500">{{ tgl($u->created_at, 'd M Y H:i') }} · {{ $u->user?->name ?? 'Sistem' }}
                                @if ($u->status_to)
                                    · @if ($u->status_from){{ config('smileit.issue_statuses.'.$u->status_from) }} → @endif<span class="font-medium text-navy-700">{{ config('smileit.issue_statuses.'.$u->status_to) }}</span>
                                @endif
                            </div>
                            <div class="whitespace-pre-line text-sm text-gray-800">{{ $u->note }}</div>
                            @if ($issue->isTicket())
                                <div class="mt-0.5 text-[11px] {{ $u->from_reporter ? 'text-royal-600' : ($u->is_public ? 'text-emerald-600' : 'text-gray-400') }}">{{ $u->from_reporter ? 'Dari pelapor' : ($u->is_public ? 'Terlihat oleh pelapor' : 'Catatan internal') }}</div>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>

        <div class="space-y-6">
            @if ($issue->isTicket())
                <div class="card border-l-4 border-royal-500">
                    <div class="card-header"><h2 class="card-title">Tiket dari Karyawan</h2></div>
                    <dl class="card-body divide-y divide-gray-100 py-2">
                        <div class="dl-row"><dt>Pelapor</dt><dd>{{ $issue->reporter }}</dd></div>
                        <div class="dl-row"><dt>Divisi</dt><dd>{{ $issue->reporter_department ?? '-' }}</dd></div>
                        <div class="dl-row"><dt>Kontak</dt><dd>
                            @if ($issue->reporter_contact)
                                <a href="tel:{{ $issue->reporter_contact }}" class="text-royal-600 hover:underline">{{ $issue->reporter_contact }}</a>
                                @if ($wa = wa_link($issue->reporter_contact))
                                    · <a href="{{ $wa }}" target="_blank" rel="noopener noreferrer" class="text-emerald-600 hover:underline">WhatsApp ↗</a>
                                @endif
                            @else - @endif
                        </dd></div>
                        <div class="dl-row"><dt>Halaman pelapor</dt><dd><a href="{{ route('tickets.show', $issue->code) }}" target="_blank" class="text-royal-600 hover:underline">Lihat ↗</a></dd></div>
                    </dl>
                    <p class="px-5 pb-4 text-xs text-gray-500">Catatan penanganan yang dicentang "Tampilkan ke pelapor" dan solusi akhir dapat dilihat pelapor.</p>
                </div>
            @endif
            <div class="card">
                <div class="card-body">
                    <dl class="divide-y divide-gray-100">
                        <div class="dl-row"><dt>Status</dt><dd><x-badge :value="$issue->status" :label="$issue->statusLabel()" /></dd></div>
                        <div class="dl-row"><dt>Prioritas</dt><dd><x-badge :value="$issue->priority" :label="$issue->priorityLabel()" /></dd></div>
                        <div class="dl-row"><dt>Kategori</dt><dd>{{ $issue->categoryLabel() }}</dd></div>
                        <div class="dl-row"><dt>Lokasi</dt><dd>{{ $issue->location->name }}</dd></div>
                        <div class="dl-row"><dt>Perangkat</dt><dd>@if ($issue->device)<a href="{{ route('devices.show', $issue->device) }}" class="text-royal-600 hover:underline">{{ $issue->device->asset_code }} — {{ $issue->device->name }}</a>@else - @endif</dd></div>
                        @unless ($issue->isTicket())<div class="dl-row"><dt>Pelapor</dt><dd>{{ $issue->reporter ?? '-' }}{{ $issue->reporter_department ? ' ('.$issue->reporter_department.')' : '' }}</dd></div>@endunless
                        <div class="dl-row"><dt>PIC</dt><dd>{{ $issue->handler?->name ?? '-' }}</dd></div>
                        <div class="dl-row"><dt>Selesai</dt><dd>{{ $issue->resolved_at ? tgl($issue->resolved_at, 'd M Y H:i') : '-' }}</dd></div>
                    </dl>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h2 class="card-title">Solusi Kasus Serupa</h2></div>
                @forelse ($similar as $s)
                    <a href="{{ route('issues.show', $s) }}" class="block border-b border-gray-50 px-5 py-2.5 last:border-0 hover:bg-gray-50">
                        <div class="truncate text-sm font-medium text-navy-900">{{ $s->title }}</div>
                        <div class="line-clamp-2 text-xs text-gray-500">{{ $s->solution }}</div>
                    </a>
                @empty
                    <p class="px-5 py-4 text-sm text-gray-400">Belum ada kasus serupa dengan solusi.</p>
                @endforelse
            </div>
            <x-meta :model="$issue" />
        </div>
    </div>
</x-app-layout>
