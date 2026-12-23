<x-app-layout :title="$link->exists ? 'Edit Koneksi' : 'Tambah Koneksi'">
    <x-page-header :title="$link->exists ? 'Edit '.$link->name : 'Tambah Koneksi / VPN / ISP'" :back="$link->exists ? route('network.links.show', $link) : route('network.links.index')" />
    <form method="POST" action="{{ $link->exists ? route('network.links.update', $link) : route('network.links.store') }}" class="card">
        @csrf
        @if ($link->exists) @method('PUT') @endif
        <div class="card-body grid gap-4 sm:grid-cols-2 lg:grid-cols-3">
            <x-form.input name="name" label="Nama koneksi" :value="$link->name" required placeholder="cth. VPN Ngagel - Rungkut" class="sm:col-span-2" />
            <x-form.select name="type" label="Jenis" :options="config('smileit.link_types')" :value="$link->type" required />
            <x-form.select name="from_location_id" label="Lokasi asal" :options="$locations" :value="$link->from_location_id" :current="$link->fromLocation" placeholder="— Pilih —" required />
            <x-form.select name="to_location_id" label="Lokasi tujuan" :options="$locations" :value="$link->to_location_id" :current="$link->toLocation" placeholder="— Internet / tidak ada —" />
            <x-form.select name="status" label="Status" :options="config('smileit.link_statuses')" :value="$link->status" required />
            <x-form.input name="provider" label="Provider / ISP" :value="$link->provider" />
            <x-form.input name="protocol" label="Protokol" :value="$link->protocol" placeholder="L2TP/IPsec, WireGuard, SSTP, EoIP, PPPoE…" />
            <x-form.input name="bandwidth" label="Bandwidth" :value="$link->bandwidth" placeholder="cth. 100 Mbps" />
            <x-form.input name="endpoint" label="Endpoint / IP publik" :value="$link->endpoint" />
            <x-form.input name="tunnel_ip" label="IP tunnel" :value="$link->tunnel_ip" placeholder="cth. 10.10.10.1 - 10.10.10.2" />
            <x-form.input name="circuit_id" label="ID pelanggan / Circuit ID" :value="$link->circuit_id" />
            <x-form.input name="local_subnet" label="Subnet lokal" :value="$link->local_subnet" placeholder="192.168.1.0/24" />
            <x-form.input name="remote_subnet" label="Subnet tujuan" :value="$link->remote_subnet" placeholder="192.168.2.0/24" />
            <x-form.select name="router_device_id" label="Router / perangkat" :options="$devices" :value="$link->router_device_id" :current="$link->router" placeholder="— Tidak ada —" />
            <x-form.textarea name="notes" label="Catatan (konfigurasi ringkas, kontak support ISP, dsb.)" :value="$link->notes" rows="4" class="sm:col-span-2 lg:col-span-3" hint="Jangan menulis password di sini — simpan di Password Vault." />
        </div>
        <div class="flex justify-end gap-2 border-t border-gray-100 px-5 py-3">
            <a href="{{ route('network.links.index') }}" class="btn btn-secondary">Batal</a>
            <button class="btn btn-primary">Simpan</button>
        </div>
    </form>
</x-app-layout>
