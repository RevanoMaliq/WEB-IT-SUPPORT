@props(['name', 'label' => null, 'options' => [], 'value' => null, 'required' => false, 'placeholder' => null, 'hint' => null, 'current' => null])
@php $key = str_replace(['[', ']'], ['.', ''], $name); $selected = (string) old($key, $value);
    // Data yang sudah dipilih tetapi tidak ada lagi di daftar (dihapus/nonaktif) tetap ditampilkan, supaya tidak hilang saat disimpan
    $missing = $current && (string) $current->getKey() === (string) $value && ! collect($options)->has($current->getKey()) ? $current : null;
@endphp
<div {{ $attributes->only('class') }}>
    @if ($label)<label for="f-{{ $key }}" class="form-label">{{ $label }} @if ($required)<span class="text-red-500">*</span>@endif</label>@endif
    <select id="f-{{ $key }}" name="{{ $name }}" @required($required) {{ $attributes->except('class')->merge(['class' => 'form-input'.($errors->has($key) ? ' form-input-error' : '')]) }}>
        @if ($placeholder !== null)<option value="">{{ $placeholder }}</option>@endif
        @if ($missing)
            <option value="{{ $missing->getKey() }}" @selected($selected === (string) $missing->getKey())>{{ collect([$missing->asset_code ?? $missing->code, $missing->name ?? $missing->title])->filter()->implode(' — ') }}{{ $missing->trashed() ? ' (terhapus)' : (($missing->is_active ?? true) ? '' : ' (nonaktif)') }}</option>
        @endif
        @foreach ($options as $k => $v)
            <option value="{{ $k }}" @selected($selected === (string) $k)>{{ $v }}</option>
        @endforeach
    </select>
    @if ($hint)<p class="form-hint">{{ $hint }}</p>@endif
    @error($key)<p class="form-error">{{ $message }}</p>@enderror
</div>
