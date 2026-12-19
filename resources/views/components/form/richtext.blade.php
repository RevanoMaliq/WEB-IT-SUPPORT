@props(['name', 'label' => null, 'value' => null, 'required' => false, 'hint' => null])
<div {{ $attributes->only('class') }}>
    @if ($label)<label class="form-label">{{ $label }} @if ($required)<span class="text-red-500">*</span>@endif</label>@endif
    <input id="rt-{{ $name }}" type="hidden" name="{{ $name }}" value="{{ old($name, $value) }}">
    <trix-editor input="rt-{{ $name }}" data-upload-url="{{ route('kb.images.store') }}" class="prose-content"></trix-editor>
    @if ($hint)<p class="form-hint">{{ $hint }}</p>@endif
    @error($name)<p class="form-error">{{ $message }}</p>@enderror
</div>
