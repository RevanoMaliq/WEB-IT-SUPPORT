@props(['title', 'subtitle' => null, 'back' => null])
<div class="mb-5 flex flex-col gap-4 sm:flex-row sm:items-start sm:justify-between">
    <div class="min-w-0">
        @if ($back)
            <a href="{{ $back }}" class="mb-2 inline-flex items-center gap-1 text-sm text-gray-500 hover:text-royal-600"><x-icon name="arrow-left" class="h-4 w-4" /> Kembali</a>
        @endif
        <h1 class="text-xl font-semibold text-balance break-words text-navy-900 sm:text-2xl">{{ $title }}</h1>
        @if ($subtitle)<p class="mt-1 max-w-prose text-sm text-gray-500">{{ $subtitle }}</p>@endif
    </div>
    @isset($actions)
        <div class="flex shrink-0 flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
