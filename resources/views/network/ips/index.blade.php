<x-app-layout title="IP Address">
    @include('network._tabs', ['actions' => Gate::allows('manage') ? new Illuminate\Support\HtmlString('<a href="'.route('network.ips.create', ['location' => request('location')]).'" class="btn btn-primary">+ Tambah IP</a>') : null])
    <x-filters search="IP, hostname, MAC, VLAN, keterangan…">
        <x-filter-select name="location" :options="$locations" placeholder="Semua lokasi" />
        <x-filter-select name="type" :options="config('smileit.ip_types')" placeholder="Semua tipe" />
    </x-filters>
    <div class="card overflow-hidden">
        @if ($ips->isEmpty())
            <x-empty message="Belum ada IP address tercatat." icon="network" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>IP Address</th><th>Hostname / Perangkat</th><th class="hidden md:table-cell">Subnet / Gateway</th><th class="hidden lg:table-cell">VLAN</th><th class="hidden md:table-cell">MAC</th><th>Lokasi</th><th class="hidden lg:table-cell">Tipe</th><th class="hidden xl:table-cell">Keterangan</th>@can('manage')<th></th>@endcan</tr></thead>
                    <tbody>
                    @foreach ($ips as $ip)
                        <tr>
                            <td class="font-mono text-xs font-semibold text-navy-800">{{ $ip->ip_address }}</td>
                            <td>{{ $ip->hostname ?? '-' }}@if ($ip->device)<div class="text-xs"><a href="{{ route('devices.show', $ip->device) }}" class="text-royal-600 hover:underline">{{ $ip->device->asset_code }}</a></div>@endif</td>
                            <td class="hidden font-mono text-xs md:table-cell">{{ $ip->subnet ?? '-' }}<div class="text-gray-500">{{ $ip->gateway ? 'GW '.$ip->gateway : '' }}</div></td>
                            <td class="hidden lg:table-cell">{{ $ip->vlan ?? '-' }}</td>
                            <td class="hidden font-mono text-xs md:table-cell">{{ $ip->mac_address ?? '-' }}</td>
                            <td>{{ $ip->location->name }}</td>
                            <td class="hidden lg:table-cell"><x-badge :value="$ip->type" :label="$ip->typeLabel()" /></td>
                            <td class="hidden text-xs xl:table-cell">{{ $ip->description }}</td>
                            @can('manage')<td class="text-right"><a href="{{ route('network.ips.edit', $ip) }}" class="text-royal-600 hover:underline">Edit</a></td>@endcan
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $ips->links() }}
        @endif
    </div>
</x-app-layout>
