@props(['name', 'label' => null, 'type' => 'text', 'value' => null, 'required' => false, 'hint' => null])
@php $key = str_replace(['[', ']'], ['.', ''], $name); $err = $errors->has($key); @endphp
<div {{ $attributes->only('class') }}>
    @if ($label)<label for="f-{{ $key }}" class="form-label">{{ $label }} @if ($required)<span class="text-red-500">*</span>@endif</label>@endif
    <input id="f-{{ $key }}" type="{{ $type }}" name="{{ $name }}" @if ($type !== 'password' && $type !== 'file') value="{{ old($key, $value instanceof \DateTimeInterface ? $value->format($type === 'date' ? 'Y-m-d' : 'Y-m-d\TH:i') : $value) }}" @endif
        @required($required) {{ $attributes->except('class')->merge(['class' => 'form-input'.($err ? ' form-input-error' : '')]) }}>
    @if ($hint)<p class="form-hint">{{ $hint }}</p>@endif
    @error($key)<p class="form-error">{{ $message }}</p>@enderror
</div>
