@props(['name', 'label' => null, 'value' => null, 'required' => false, 'rows' => 3, 'hint' => null])
@php $key = str_replace(['[', ']'], ['.', ''], $name); @endphp
<div {{ $attributes->only('class') }}>
    @if ($label)<label for="f-{{ $key }}" class="form-label">{{ $label }} @if ($required)<span class="text-red-500">*</span>@endif</label>@endif
    <textarea id="f-{{ $key }}" name="{{ $name }}" rows="{{ $rows }}" @required($required) {{ $attributes->except('class')->merge(['class' => 'form-input'.($errors->has($key) ? ' form-input-error' : '')]) }}>{{ old($key, $value) }}</textarea>
    @if ($hint)<p class="form-hint">{{ $hint }}</p>@endif
    @error($key)<p class="form-error">{{ $message }}</p>@enderror
</div>
