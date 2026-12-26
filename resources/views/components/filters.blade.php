@props(['action' => url()->current(), 'search' => 'Cari…'])
@php $used = collect(request()->except('page', 'q', 'status'))->filter()->isNotEmpty(); @endphp
{{-- Di HP hanya kolom cari yang tampil; pilihan lain dibuka lewat tombol Filter --}}
<form method="GET" action="{{ $action }}" class="mb-4" x-data="{ more: @js($used) }">
    <div class="flex flex-col gap-2 md:flex-row md:flex-wrap md:items-center">
        <div class="flex min-w-[220px] flex-1 gap-2">
            <div class="relative flex-1">
                <x-icon name="search" class="pointer-events-none absolute left-3 top-1/2 h-4 w-4 -translate-y-1/2 text-gray-400" />
                <input type="search" name="q" value="{{ request('q') }}" placeholder="{{ $search }}" aria-label="{{ $search }}" class="form-input pl-9">
            </div>
            <button type="button" class="btn btn-secondary md:hidden" @click="more = ! more" :aria-expanded="more"><x-icon name="filter" class="h-4 w-4" /> Filter</button>
        </div>
        <div class="flex-col gap-2 md:contents" :class="more ? 'flex' : 'hidden'">
            {{ $slot }}
        </div>
        <div class="gap-2 md:flex" :class="more ? 'flex' : 'hidden'">
            <button class="btn btn-navy flex-1">Terapkan</button>
            @if (collect(request()->except('page'))->filter()->isNotEmpty())
                <a href="{{ $action }}" class="btn btn-ghost">Reset</a>
            @endif
        </div>
    </div>
</form>
