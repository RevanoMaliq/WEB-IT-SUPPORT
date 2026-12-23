@props(['label', 'value', 'icon' => 'chart', 'tone' => 'royal', 'href' => null, 'note' => null])
@php
$tones = [
    'royal' => 'bg-royal-50 text-royal-600', 'navy' => 'bg-navy-50 text-navy-700', 'red' => 'bg-red-50 text-red-600',
    'amber' => 'bg-amber-50 text-amber-600', 'emerald' => 'bg-emerald-50 text-emerald-600',
];
@endphp
<{{ $href ? 'a href='.$href : 'div' }} class="card flex items-center gap-3 p-3 transition sm:gap-4 sm:p-4 {{ $href ? 'hover:ring-royal-300' : '' }}">
    <div class="shrink-0 rounded-lg p-2 sm:p-2.5 {{ $tones[$tone] ?? $tones['royal'] }}"><x-icon :name="$icon" class="h-6 w-6" /></div>
    <div class="min-w-0">
        <div class="text-2xl font-semibold text-navy-900">{{ $value }}</div>
        <div class="break-words text-xs leading-tight text-gray-500">{{ $label }}</div>
        @if ($note)<div class="break-words text-xs font-medium text-red-600">{{ $note }}</div>@endif
    </div>
</{{ $href ? 'a' : 'div' }}>
