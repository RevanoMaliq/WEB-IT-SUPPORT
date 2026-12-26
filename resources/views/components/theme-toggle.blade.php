@props(['label' => false])
{{-- Tombol ganti mode terang/gelap; aksinya di app.js --}}
<button type="button" data-theme-toggle {{ $attributes->merge(['class' => 'btn btn-ghost btn-sm']) }} title="Ganti mode terang/gelap" aria-label="Ganti mode terang/gelap">
    <span class="contents" data-theme-when="dark"><x-icon name="sun" class="h-5 w-5" />@if ($label)<span>Mode terang</span>@endif</span>
    <span class="contents" data-theme-when="light"><x-icon name="moon" class="h-5 w-5" />@if ($label)<span>Mode gelap</span>@endif</span>
</button>
