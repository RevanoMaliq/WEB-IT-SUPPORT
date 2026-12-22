<x-app-layout title="Knowledge Base">
    <x-page-header title="IT Knowledge Base & Guideline" subtitle="SOP, panduan teknis, dan handbook serah terima IT Support.">
        <x-slot:actions>
            @can('manage')<a href="{{ route('kb.create', ['category' => request('category')]) }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Tulis Artikel</a>@endcan
        </x-slot:actions>
    </x-page-header>
    <div class="grid gap-6 lg:grid-cols-4">
        <aside class="lg:col-span-1">
            <div class="card p-2">
                <a href="{{ route('kb.index') }}" class="flex justify-between rounded-lg px-3 py-2 text-sm {{ ! request('category') ? 'bg-royal-50 font-medium text-royal-700' : 'text-gray-700 hover:bg-gray-50' }}"><span>Semua artikel</span></a>
                @foreach ($categories as $c)
                    <a href="{{ route('kb.index', ['category' => $c->id]) }}" class="flex justify-between rounded-lg px-3 py-2 text-sm {{ (string) request('category') === (string) $c->id ? 'bg-royal-50 font-medium text-royal-700' : 'text-gray-700 hover:bg-gray-50' }}">
                        <span class="truncate">{{ $c->name }}</span><span class="text-xs text-gray-500">{{ $c->articles_count }}</span>
                    </a>
                @endforeach
            </div>
        </aside>
        <div class="lg:col-span-3">
            <form method="GET" class="mb-4 flex gap-2">
                <input type="hidden" name="category" value="{{ request('category') }}">
                <div class="relative flex-1">
                    <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500" />
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Cari panduan, SOP, langkah troubleshooting…" class="form-input py-2.5 pl-9">
                </div>
                @can('manage')
                    <select name="status" class="form-input w-auto" onchange="this.form.submit()"><option value="">Semua status</option>@foreach (config('smileit.kb_statuses') as $k => $v)<option value="{{ $k }}" @selected(request('status') === $k)>{{ $v }}</option>@endforeach</select>
                @endcan
                <button class="btn btn-navy">Cari</button>
            </form>
            @if (request('tag'))<div class="mb-3 text-sm">Tag: <span class="badge bg-royal-50 text-royal-700">{{ request('tag') }}</span> <a href="{{ route('kb.index') }}" class="text-xs text-gray-500 hover:underline">hapus</a></div>@endif
            <div class="space-y-3">
                @forelse ($articles as $a)
                    <a href="{{ route('kb.show', $a) }}" class="card block p-4 transition hover:ring-royal-300">
                        <div class="flex items-start justify-between gap-3">
                            <div class="min-w-0">
                                <div class="mb-0.5 flex items-center gap-2 text-xs text-royal-600">
                                    @if ($a->is_pinned)<x-icon name="pin" class="h-3.5 w-3.5" />@endif
                                    {{ $a->category->name }}
                                </div>
                                <h3 class="font-semibold text-navy-900">{{ $a->title }}</h3>
                                @if ($a->summary)<p class="mt-1 line-clamp-2 text-sm text-gray-600">{{ $a->summary }}</p>@endif
                                <div class="mt-2 flex flex-wrap items-center gap-1.5 text-xs text-gray-500">
                                    <span>v{{ $a->version }} · diperbarui {{ $a->updated_at->diffForHumans() }}{{ $a->editor ? ' oleh '.$a->editor->name : '' }}</span>
                                    @foreach ($a->tagList() as $t)<span class="badge bg-gray-100 text-gray-600">#{{ $t }}</span>@endforeach
                                </div>
                            </div>
                            @if ($a->status === 'draft')<x-badge value="draft" label="Draft" />@endif
                        </div>
                    </a>
                @empty
                    <div class="card"><x-empty message="Tidak ada artikel yang sesuai." icon="book" /></div>
                @endforelse
            </div>
            @if ($articles->hasPages())<div class="card mt-4">{{ $articles->links() }}</div>@endif
        </div>
    </div>
</x-app-layout>
