@props(['message' => 'Belum ada data.', 'icon' => 'document'])
<div class="flex flex-col items-center justify-center px-4 py-10 text-center">
    <x-icon :name="$icon" class="mb-3 h-7 w-7 text-gray-400" />
    <p class="text-sm text-gray-500">{{ $message }}</p>
    {{ $slot }}
</div>
