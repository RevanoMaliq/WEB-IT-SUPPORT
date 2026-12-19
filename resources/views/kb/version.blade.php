<x-app-layout :title="$article->title.' v'.$v->version">
    <x-page-header :title="$v->title" :subtitle="'Versi '.$v->version.' · '.tgl($v->created_at, 'd M Y H:i').' · '.($v->user?->name ?? 'Sistem')" :back="route('kb.show', $article)">
        <x-slot:actions>
            @can('manage')
                @if ($v->version !== $article->version)
                    <form method="POST" action="{{ route('kb.versions.restore', [$article, $v]) }}" data-confirm="Pulihkan isi artikel ke versi {{ $v->version }}? Versi baru akan dibuat.">@csrf<button class="btn btn-primary"><x-icon name="restore" class="h-4 w-4" /> Pulihkan Versi Ini</button></form>
                @endif
            @endcan
        </x-slot:actions>
    </x-page-header>
    <div class="mb-4 rounded-lg bg-royal-50 px-4 py-2 text-sm text-royal-800 ring-1 ring-royal-100">Anda melihat versi lama (v{{ $v->version }}). Versi terkini: v{{ $article->version }}. {{ $v->change_note ? 'Catatan: '.$v->change_note : '' }}</div>
    <article class="card card-body">
        @if ($v->summary)<p class="mb-5 border-l-4 border-royal-400 pl-3 text-sm italic text-gray-600">{{ $v->summary }}</p>@endif
        <div class="prose-content">{!! $v->body !!}</div>
    </article>
</x-app-layout>
