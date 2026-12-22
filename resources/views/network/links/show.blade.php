<x-app-layout :title="$link->name">
    <x-page-header :title="$link->name" :subtitle="$link->typeLabel().($link->protocol ? ' · '.$link->protocol : '')" :back="route('network.links.index')">
        <x-slot:actions>
            @can('manage')
                <a href="{{ route('network.links.edit', $link) }}" class="btn btn-primary"><x-icon name="pencil" class="h-4 w-4" /> Edit</a>
                <x-delete-button :action="route('network.links.destroy', $link)" />
            @endcan
        </x-slot:actions>
    </x-page-header>
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-body">
                <dl class="grid gap-x-8 sm:grid-cols-2">
                    @php $sensitive = Gate::denies('view-sensitive'); @endphp
                    @foreach ([
                        'Status' => $link->statusLabel(), 'Jenis' => $link->typeLabel(), 'Dari' => $link->fromLocation->name, 'Ke' => $link->toLocation?->name ?? '-',
                        'Provider' => $link->provider, 'Bandwidth' => $link->bandwidth, 'Protokol' => $link->protocol, 'ID Pelanggan' => $link->circuit_id,
                        'Endpoint' => $sensitive ? '••••••' : $link->endpoint, 'IP Tunnel' => $sensitive ? '••••••' : $link->tunnel_ip,
                        'Subnet lokal' => $link->local_subnet, 'Subnet tujuan' => $link->remote_subnet,
                    ] as $k => $v)
                        <div class="dl-row border-b border-gray-100"><dt>{{ $k }}</dt><dd class="font-mono text-xs sm:text-sm">{{ $v ?: '-' }}</dd></div>
                    @endforeach
                    <div class="dl-row border-b border-gray-100"><dt>Router</dt><dd>@if ($link->router)<a class="text-royal-600 hover:underline" href="{{ route('devices.show', $link->router) }}">{{ $link->router->asset_code }} — {{ $link->router->name }}</a>@else - @endif</dd></div>
                </dl>
                @if ($link->notes && ! $sensitive)
                    <div class="mt-4"><div class="mb-1 text-sm text-gray-500">Catatan</div><div class="whitespace-pre-line rounded-lg bg-gray-50 p-3 text-sm">{{ $link->notes }}</div></div>
                @endif
            </div>
        </div>
        <div class="text-xs text-gray-500">Dibuat {{ tgl($link->created_at, 'd M Y H:i') }} · Diubah {{ tgl($link->updated_at, 'd M Y H:i') }}</div>
    </div>
</x-app-layout>
