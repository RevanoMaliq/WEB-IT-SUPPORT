@props(['name', 'label' => null, 'options' => [], 'value' => null, 'required' => false, 'placeholder' => null, 'hint' => null])
@php $key = str_replace(['[', ']'], ['.', ''], $name); $selected = (string) old($key, $value); @endphp
<div {{ $attributes->only('class') }}>
    @if ($label)<label for="f-{{ $key }}" class="form-label">{{ $label }} @if ($required)<span class="text-red-500">*</span>@endif</label>@endif
    <select id="f-{{ $key }}" name="{{ $name }}" @required($required) {{ $attributes->except('class')->merge(['class' => 'form-input'.($errors->has($key) ? ' form-input-error' : '')]) }}>
        @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @foreach ($options as $k => $v)
            <option value="{{ $k }}" @selected($selected === (string) $k)>{{ $v }}</option>
        @endforeach
    </select>
    @if ($hint)<p class="form-hint">{{ $hint }}</p>@endif
    @error($key)<p class="form-error">{{ $message }}</p>@enderror
</div>
