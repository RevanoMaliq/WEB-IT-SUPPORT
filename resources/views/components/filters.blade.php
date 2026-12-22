@props(['action' => url()->current(), 'search' => 'Cari…'])
<form method="GET" action="{{ $action }}" class="card mb-4 p-3" x-data>
    <div class="flex flex-col gap-2 md:flex-row md:flex-wrap md:items-end">
        <div class="relative min-w-[200px] flex-1">
            <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-500" />
            <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $search }}" aria-label="{{ $search }}" class="form-input pl-9">
        </div>
        {{ $slot }}
        <div class="flex gap-2">
            <button class="btn btn-navy"><x-icon name="filter" class="h-4 w-4" /> Terapkan</button>
            @if (collect(request()->except('page'))->filter()->isNotEmpty())
                <a href="{{ $action }}" class="btn btn-secondary">Reset</a>
            @endif
        </div>
    </div>
</form>
