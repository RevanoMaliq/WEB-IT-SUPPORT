<x-app-layout :title="$article->title">
    <x-page-header :title="$article->title" :subtitle="$article->category->name.' · Versi '.$article->version.' · diperbarui '.tgl($article->updated_at, 'd M Y H:i')" :back="route('kb.index')">
        <x-slot:actions>
            <a href="{{ route('kb.print', $article) }}" target="_blank" class="btn btn-secondary"><x-icon name="printer" class="h-4 w-4" /> Cetak / PDF</a>
            @can('manage')
                <a href="{{ route('kb.edit', $article) }}" class="btn btn-primary"><x-icon name="pencil" class="h-4 w-4" /> Edit</a>
                <x-delete-button :action="route('kb.destroy', $article)" />
            @endcan
        </x-slot:actions>
    </x-page-header>
    <div class="grid gap-6 lg:grid-cols-4">
        <article class="card lg:col-span-3">
            <div class="card-body">
                @if ($article->status === 'draft')<div class="mb-4 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800 ring-1 ring-amber-200">Artikel ini masih Draft — belum terlihat oleh Management.</div>@endif
                @if ($article->summary)<p class="mb-5 border-l-4 border-royal-400 pl-3 text-sm italic text-gray-600">{{ $article->summary }}</p>@endif
                <div class="prose-content">{!! $article->body !!}</div>
                @if ($article->attachments->isNotEmpty())
                    <div class="mt-8 border-t border-gray-100 pt-4"><h3 class="mb-2 text-sm font-semibold text-navy-800">Lampiran</h3><x-attachment-list :items="$article->attachments" /></div>
                @endif
            </div>
        </article>
        <aside class="space-y-6">
            @if ($article->tagList())
                <div class="card card-body"><div class="mb-2 text-xs font-semibold uppercase text-gray-500">Tag</div><div class="flex flex-wrap gap-1.5">@foreach ($article->tagList() as $t)<a href="{{ route('kb.index', ['tag' => $t]) }}" class="badge bg-royal-50 text-royal-700 hover:bg-royal-100">#{{ $t }}</a>@endforeach</div></div>
            @endif
            <div class="card">
                <div class="card-header"><h2 class="card-title">Riwayat Versi</h2></div>
                <ul class="max-h-80 divide-y divide-gray-50 overflow-y-auto">
                    @foreach ($versions as $v)
                        <li class="px-4 py-2.5 text-sm">
                            <div class="flex items-center justify-between">
                                <a href="{{ route('kb.versions.show', [$article, $v]) }}" class="font-medium text-royal-700 hover:underline">v{{ $v->version }}</a>
                                @if ($v->version === $article->version)<span class="badge bg-emerald-50 text-emerald-700">Terkini</span>@endif
                            </div>
                            <div class="text-xs text-gray-500">{{ tgl($v->created_at, 'd M Y H:i') }} · {{ $v->user?->name ?? 'Sistem' }}</div>
                            @if ($v->change_note)<div class="text-xs text-gray-600">{{ $v->change_note }}</div>@endif
                        </li>
                    @endforeach
                </ul>
            </div>
            @if ($related->isNotEmpty())
                <div class="card">
                    <div class="card-header"><h2 class="card-title">Artikel Terkait</h2></div>
                    @foreach ($related as $r)<a href="{{ route('kb.show', $r) }}" class="block border-b border-gray-50 px-4 py-2 text-sm text-navy-800 last:border-0 hover:bg-gray-50">{{ $r->title }}</a>@endforeach
                </div>
            @endif
            <x-meta :model="$article" />
        </aside>
    </div>
</x-app-layout>
