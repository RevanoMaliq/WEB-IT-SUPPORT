<x-app-layout title="Koneksi & VPN">
    @include('network._tabs', ['actions' => Gate::allows('manage') ? new Illuminate\Support\HtmlString('<a href="'.route('network.links.create').'" class="btn btn-primary">+ Tambah Koneksi</a>') : null])
    <x-filters search="Nama, provider, protokol, subnet…">
        <x-filter-select name="location" :options="$locations" placeholder="Semua lokasi" />
        <x-filter-select name="type" :options="config('smileit.link_types')" placeholder="Semua jenis" />
    </x-filters>
    @if ($links->isEmpty())
        <div class="card"><x-empty message="Belum ada koneksi tercatat. Tambahkan link ISP dan VPN antar kantor." icon="link" /></div>
    @else
        <div class="grid gap-4 md:grid-cols-2 xl:grid-cols-3">
            @foreach ($links as $l)
                <a href="{{ route('network.links.show', $l) }}" class="card block p-4 transition hover:ring-royal-300">
                    <div class="flex items-start justify-between gap-2">
                        <div class="min-w-0"><div class="text-xs font-medium uppercase text-royal-600">{{ $l->typeLabel() }}{{ $l->protocol ? ' · '.$l->protocol : '' }}</div><div class="truncate font-semibold text-navy-900">{{ $l->name }}</div></div>
                        <x-badge :value="$l->status" :label="$l->statusLabel()" />
                    </div>
                    <div class="mt-3 flex items-center gap-2 text-sm">
                        <span class="rounded bg-navy-50 px-2 py-0.5 text-navy-800">{{ $l->fromLocation->name }}</span>
                        <span class="text-gray-400">⟷</span>
                        <span class="rounded bg-navy-50 px-2 py-0.5 text-navy-800">{{ $l->toLocation?->name ?? ($l->provider ?: 'Internet') }}</span>
                    </div>
                    <div class="mt-2 text-xs text-gray-500">{{ $l->provider }}{{ $l->bandwidth ? ' · '.$l->bandwidth : '' }}{{ $l->local_subnet ? ' · '.$l->local_subnet : '' }}{{ $l->remote_subnet ? ' → '.$l->remote_subnet : '' }}</div>
                </a>
            @endforeach
        </div>
        <div class="mt-4 card">{{ $links->links() }}</div>
    @endif
</x-app-layout>
