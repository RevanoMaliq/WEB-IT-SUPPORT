<x-app-layout :title="$doc->title">
    <x-page-header :title="$doc->title" :subtitle="$doc->typeLabel().($doc->version ? ' · '.$doc->version : '').' · '.tgl($doc->document_date)" :back="route('network.documents.index')">
        <x-slot:actions>
            @can('manage')
                <a href="{{ route('network.documents.edit', $doc) }}" class="btn btn-primary"><x-icon name="pencil" class="h-4 w-4" /> Edit</a>
                <x-delete-button :action="route('network.documents.destroy', $doc)" />
            @endcan
        </x-slot:actions>
    </x-page-header>
    <div class="grid gap-6 lg:grid-cols-3">
        <div class="card lg:col-span-2">
            <div class="card-body">
                @if ($doc->content)
                    <div class="prose-content">{!! $doc->content !!}</div>
                @else
                    <p class="text-sm text-gray-500">Tidak ada isi teks. Lihat file lampiran.</p>
                @endif
            </div>
        </div>
        <div class="space-y-6">
            <div class="card">
                <div class="card-body">
                    <dl class="divide-y divide-gray-100">
                        <div class="dl-row"><dt>Jenis</dt><dd>{{ $doc->typeLabel() }}</dd></div>
                        <div class="dl-row"><dt>Lokasi</dt><dd>{{ $doc->location?->name ?? 'Umum' }}</dd></div>
                        <div class="dl-row"><dt>Perangkat</dt><dd>@if ($doc->device)<a href="{{ route('devices.show', $doc->device) }}" class="text-royal-600 hover:underline">{{ $doc->device->name }}</a>@else - @endif</dd></div>
                        <div class="dl-row"><dt>Versi</dt><dd>{{ $doc->version ?? '-' }}</dd></div>
                    </dl>
                </div>
            </div>
            <div class="card">
                <div class="card-header"><h2 class="card-title">File</h2></div>
                <div class="card-body"><x-attachment-list :items="$doc->attachments" /></div>
            </div>
            <x-meta :model="$doc" />
        </div>
    </div>
</x-app-layout>
