@props(['label', 'value', 'href' => null, 'note' => null, 'alert' => false])
{{-- Angka ringkasan tanpa kotak. Bila ada $href, seluruh area bisa diklik. --}}
<{{ $href ? 'a' : 'div' }} @if ($href) href="{{ $href }}" @endif {{ $attributes->only('class')->merge(['class' => 'group block']) }}>
    <div class="text-2xl font-semibold tabular-nums text-navy-900 sm:text-3xl">{{ $value }}</div>
    <div class="mt-0.5 text-sm leading-snug text-gray-500 {{ $href ? 'group-hover:text-royal-600 group-hover:underline' : '' }}">{{ $label }}</div>
    @if ($note)<div class="mt-0.5 text-sm leading-snug {{ $alert ? 'text-red-600' : 'text-gray-600' }}">{{ $note }}</div>@endif
</{{ $href ? 'a' : 'div' }}>
