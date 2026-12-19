<x-app-layout title="Pencarian">
    <x-page-header title="Pencarian" :subtitle="$q ? 'Hasil untuk “'.$q.'”' : 'Ketik minimal 2 karakter di kolom pencarian.'" />
    @if ($results)
        @php
            $groups = [
                ['Inventaris', 'cpu', $results['devices'], fn ($d) => [route('devices.show', $d), $d->asset_code.' — '.$d->name, $d->location->name.($d->ip_address ? ' · '.$d->ip_address : '').($d->assigned_to ? ' · '.$d->assigned_to : '')]],
                ['Permasalahan & Solusi', 'bug', $results['issues'], fn ($i) => [route('issues.show', $i), $i->code.' — '.$i->title, $i->location->name.' · '.$i->statusLabel().' · '.tgl($i->reported_at)]],
                ['Knowledge Base', 'book', $results['kb'], fn ($a) => [route('kb.show', $a), $a->title, $a->summary]],
                ['IP Address', 'network', $results['ips'], fn ($ip) => [route('network.ips.index', ['q' => $ip->ip_address]), $ip->ip_address.($ip->hostname ? ' — '.$ip->hostname : ''), $ip->location->name.' · '.$ip->description]],
            ];
        @endphp
        <div class="grid gap-4 lg:grid-cols-2">
            @foreach ($groups as [$label, $icon, $items, $fmt])
                <div class="card">
                    <div class="card-header"><h2 class="card-title flex items-center gap-2"><x-icon :name="$icon" class="h-4 w-4" /> {{ $label }}</h2><span class="text-xs text-gray-500">{{ $items->count() }}</span></div>
                    @forelse ($items as $item)
                        @php [$url, $titleText, $sub] = $fmt($item); @endphp
                        <a href="{{ $url }}" class="block border-b border-gray-50 px-5 py-2.5 last:border-0 hover:bg-gray-50">
                            <div class="truncate text-sm font-medium text-navy-900">{{ $titleText }}</div>
                            <div class="truncate text-xs text-gray-500">{{ $sub }}</div>
                        </a>
                    @empty
                        <p class="px-5 py-4 text-sm text-gray-400">Tidak ditemukan.</p>
                    @endforelse
                </div>
            @endforeach
        </div>
    @endif
</x-app-layout>
