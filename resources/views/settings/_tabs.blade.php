<x-page-header title="Master Data" subtitle="Lokasi kantor, kategori perangkat, dan kategori Knowledge Base." />
<div class="mb-4 flex gap-1 overflow-x-auto border-b border-gray-200">
    <a href="{{ route('settings.locations.index') }}" class="tab {{ request()->routeIs('settings.locations.*') ? 'active' : '' }}">Lokasi</a>
    <a href="{{ route('settings.device-categories.index') }}" class="tab {{ request()->routeIs('settings.device-categories.*') ? 'active' : '' }}">Kategori Perangkat</a>
    <a href="{{ route('settings.kb-categories.index') }}" class="tab {{ request()->routeIs('settings.kb-categories.*') ? 'active' : '' }}">Kategori Knowledge Base</a>
</div>
