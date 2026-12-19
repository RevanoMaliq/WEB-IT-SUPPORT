@props(['name', 'label', 'checked' => false, 'hint' => null])
<label class="flex items-start gap-2 text-sm text-gray-700 {{ $attributes->get('class') }}">
    <input type="hidden" name="{{ $name }}" value="0">
    <input type="checkbox" name="{{ $name }}" value="1" @checked(old($name, $checked)) class="mt-0.5 h-4 w-4 rounded border-gray-300 text-royal-600 focus:ring-royal-500">
    <span>{{ $label }} @if ($hint)<span class="block text-xs text-gray-500">{{ $hint }}</span>@endif</span>
</label>
