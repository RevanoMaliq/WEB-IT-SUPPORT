<x-app-layout :title="$m->title">
    <x-page-header :title="$m->title" :subtitle="$m->typeLabel().' · '.$m->location->name.' · Jadwal '.tgl($m->scheduled_date)" :back="route('maintenances.index')">
        <x-slot:actions>
            @can('manage')
                @if ($m->status === 'dijadwalkan')
                    <form method="POST" action="{{ route('maintenances.complete', $m) }}" data-confirm="Tandai maintenance ini selesai hari ini?">@csrf<button class="btn btn-success"><x-icon name="check" class="h-4 w-4" /> Tandai Selesai</button></form>
                @endif
                <a href="{{ route('maintenances.edit', $m) }}" class="btn btn-primary"><x-icon name="pencil" class="h-4 w-4" /> Edit</a>
                <x-delete-button :action="route('maintenances.destroy', $m)" />
            @endcan
        </x-slot:actions>
    </x-page-header>
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="space-y-6 lg:col-span-2">
            <div class="card">
                <div class="card-header"><h2 class="card-title">Checklist Pemeriksaan</h2><span class="text-xs text-gray-500">{{ $m->checklistProgress() }}</span></div>
                <ul class="divide-y divide-gray-50">
                    @forelse ($m->checklist ?? [] as $item)
                        <li class="flex items-start gap-3 px-5 py-2.5 text-sm">
                            <span class="mt-0.5 flex h-5 w-5 shrink-0 items-center justify-center rounded {{ $item['done'] ? 'bg-emerald-500 text-white' : 'bg-gray-100 text-gray-300' }}"><x-icon name="check" class="h-3.5 w-3.5" /></span>
                            <div><div class="{{ $item['done'] ? 'text-gray-800' : 'text-gray-500' }}">{{ $item['label'] }}</div>@if (! empty($item['note']))<div class="text-xs text-gray-500">{{ $item['note'] }}</div>@endif</div>
                        </li>
                    @empty
                        <li class="px-5 py-4 text-sm text-gray-400">Tidak ada checklist.</li>
                    @endforelse
                </ul>
            </div>
            <div class="card">
                <div class="card-body space-y-4">
                    <div><h3 class="mb-1 text-xs font-semibold uppercase tracking-wide text-gray-500">Tindakan</h3><div class="whitespace-pre-line text-sm">{{ $m->actions ?: '-' }}</div></div>
                    <div><h3 class="mb-1 text-xs font-semibold uppercase tracking-wide text-gray-500">Catatan</h3><div class="whitespace-pre-line text-sm">{{ $m->notes ?: '-' }}</div></div>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h2 class="card-title">Dokumentasi</h2></div>
                <div class="card-body"><x-attachment-list :items="$m->attachments" /></div>
            </div>
        </div>
        <div class="space-y-6">
            <div class="card">
                <div class="card-body">
                    <dl class="divide-y divide-gray-100">
                        <div class="dl-row"><dt>Status</dt><dd>@if ($m->isOverdue())<x-badge value="kritis" label="Terlambat" />@else<x-badge :value="$m->status" :label="$m->statusLabel()" />@endif</dd></div>
                        <div class="dl-row"><dt>Jadwal</dt><dd>{{ tgl($m->scheduled_date) }}</dd></div>
                        <div class="dl-row"><dt>Dilaksanakan</dt><dd>{{ tgl($m->performed_date) }}</dd></div>
                        <div class="dl-row"><dt>Perangkat</dt><dd>@if ($m->device)<a href="{{ route('devices.show', $m->device) }}" class="text-royal-600 hover:underline">{{ $m->device->asset_code }} — {{ $m->device->name }}</a>@else - @endif</dd></div>
                        <div class="dl-row"><dt>Teknisi</dt><dd>{{ $m->technician?->name ?? '-' }}</dd></div>
                        <div class="dl-row"><dt>Kondisi akhir</dt><dd>{{ $m->condition_after ? config('smileit.device_conditions.'.$m->condition_after) : '-' }}</dd></div>
                        <div class="dl-row"><dt>Biaya</dt><dd>{{ rupiah($m->cost) }}</dd></div>
                        <div class="dl-row"><dt>Berikutnya</dt><dd>{{ tgl($m->next_schedule_date) }}</dd></div>
                    </dl>
                </div>
            </div>
            <x-meta :model="$m" />
        </div>
    </div>
</x-app-layout>
