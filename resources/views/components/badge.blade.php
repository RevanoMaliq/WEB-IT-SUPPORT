@props(['value', 'label' => null])
<span {{ $attributes->merge(['class' => badge_class($value)]) }}>{{ $label ?? $value }}</span>
