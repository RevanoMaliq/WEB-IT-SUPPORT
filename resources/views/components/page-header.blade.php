@props(['title', 'subtitle' => null, 'back' => null])
<div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
    <div class="min-w-0">
        @if ($back)
            <a href="{{ $back }}" class="mb-1 inline-flex items-center gap-1 text-xs font-medium text-gray-500 hover:text-royal-600"><x-icon name="arrow-left" class="h-3.5 w-3.5" /> Kembali</a>
        @endif
        <h1 class="truncate text-xl font-semibold text-navy-900 sm:text-2xl">{{ $title }}</h1>
        @if ($subtitle)<p class="mt-0.5 text-sm text-gray-500">{{ $subtitle }}</p>@endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
