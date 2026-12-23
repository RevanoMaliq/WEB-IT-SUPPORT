<x-app-layout :title="$ip->exists ? 'Edit IP' : 'Tambah IP'">
    <x-page-header :title="$ip->exists ? 'Edit IP '.$ip->ip_address : 'Tambah IP Address'" :back="route('network.ips.index')">
        <x-slot:actions>@if ($ip->exists)<x-delete-button :action="route('network.ips.destroy', $ip)" />@endif</x-slot:actions>
    </x-page-header>
    <form method="POST" action="{{ $ip->exists ? route('network.ips.update', $ip) : route('network.ips.store') }}" class="card">
        @csrf
        @if ($ip->exists) @method('PUT') @endif
        <div class="card-body grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <x-form.input name="ip_address" label="IP address" :value="$ip->ip_address" required placeholder="192.168.10.1" />
            <x-form.select name="location_id" label="Lokasi" :options="$locations" :value="$ip->location_id" :current="$ip->location" placeholder="— Pilih —" required />
            <x-form.select name="type" label="Tipe" :options="config('smileit.ip_types')" :value="$ip->type" required />
            <x-form.input name="subnet" label="Subnet / Prefix" :value="$ip->subnet" placeholder="255.255.255.0 atau /24" />
            <x-form.input name="gateway" label="Gateway" :value="$ip->gateway" />
            <x-form.input name="dns" label="DNS" :value="$ip->dns" />
            <x-form.input name="vlan" label="VLAN" :value="$ip->vlan" />
            <x-form.input name="mac_address" label="MAC address" :value="$ip->mac_address" />
            <x-form.input name="hostname" label="Hostname" :value="$ip->hostname" />
            <x-form.select name="device_id" label="Perangkat terkait" :options="$devices" :value="$ip->device_id" :current="$ip->device" placeholder="— Tidak ada —" class="sm:col-span-2" />
            <x-form.input name="description" label="Keterangan" :value="$ip->description" />
        </div>
        <div class="flex justify-end gap-2 border-t border-gray-100 px-5 py-3">
            <a href="{{ route('network.ips.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-app-layout>
