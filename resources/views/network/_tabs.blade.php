<x-page-header title="Dokumentasi Jaringan" subtitle="IP address, koneksi antar kantor & VPN, topologi, konfigurasi, dan backup konfigurasi perangkat." >
    <x-slot:actions>{{ $actions ?? '' }}</x-slot:actions>
</x-page-header>
<div class="mb-4 flex gap-1 overflow-x-auto border-b border-gray-200">
    <a href="{{ route('network.ips.index') }}" class="tab {{ request()->routeIs('network.ips.*') ? 'active' : '' }}">IP Address</a>
    <a href="{{ route('network.links.index') }}" class="tab {{ request()->routeIs('network.links.*') ? 'active' : '' }}">Koneksi / VPN / ISP</a>
    <a href="{{ route('network.documents.index') }}" class="tab {{ request()->routeIs('network.documents.*') ? 'active' : '' }}">Topologi, Konfigurasi & Backup</a>
</div>
