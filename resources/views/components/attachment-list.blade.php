@props(['items'])
@if ($items->isEmpty())
    <p class="text-sm text-gray-500">Belum ada lampiran.</p>
@else
    @php $images = $items->filter->isImage(); $files = $items->reject->isImage(); @endphp
    @if ($images->isNotEmpty())
        <div class="mb-3 grid grid-cols-2 gap-3 sm:grid-cols-4">
            @foreach ($images as $a)
                <div class="group relative overflow-hidden rounded-lg ring-1 ring-gray-200">
                    <a href="{{ route('attachments.show', [$a, 'inline' => 1]) }}" target="_blank">
                        <img src="{{ route('attachments.show', [$a, 'inline' => 1]) }}" alt="{{ $a->original_name }}" class="h-28 w-full object-cover" loading="lazy">
                    </a>
                    <div class="truncate bg-white px-2 py-1 text-xs text-gray-600">{{ $a->original_name }}</div>
                    @can('manage')
                        <form method="POST" action="{{ route('attachments.destroy', $a) }}" data-confirm="Hapus lampiran ini?" class="absolute right-1 top-1 hidden group-hover:block">
                            @csrf @method('DELETE')
                            <button class="rounded bg-white/90 p-1 text-red-600 shadow" title="Hapus"><x-icon name="trash" class="h-4 w-4" /></button>
                        </form>
                    @endcan
                </div>
            @endforeach
        </div>
    @endif
    @if ($files->isNotEmpty())
        <ul class="divide-y divide-gray-100 rounded-lg ring-1 ring-gray-200">
            @foreach ($files as $a)
                <li class="flex items-center gap-3 px-3 py-2 text-sm">
                    <x-icon name="paperclip" class="h-4 w-4 shrink-0 text-gray-500" />
                    <a href="{{ route('attachments.show', $a) }}" class="min-w-0 flex-1 truncate font-medium text-royal-700 hover:underline">{{ $a->original_name }}</a>
                    <span class="hidden text-xs text-gray-500 sm:inline">{{ $a->humanSize() }} · {{ $a->uploader?->name }} · {{ tgl($a->created_at, 'd M Y H:i') }}</span>
                    @if ($a->mime === 'application/pdf')
                        <a href="{{ route('attachments.show', [$a, 'inline' => 1]) }}" target="_blank" class="text-gray-500 hover:text-royal-600" title="Lihat"><x-icon name="eye" class="h-4 w-4" /></a>
                    @endif
                    @can('manage')
                        <form method="POST" action="{{ route('attachments.destroy', $a) }}" data-confirm="Hapus lampiran ini?">
                            @csrf @method('DELETE')
                            <button class="text-gray-500 hover:text-red-600" title="Hapus"><x-icon name="trash" class="h-4 w-4" /></button>
                        </form>
                    @endcan
                </li>
            @endforeach
        </ul>
    @endif
@endif
