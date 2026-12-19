@props(['message' => 'Belum ada data.', 'icon' => 'document'])
<div class="flex flex-col items-center justify-center px-4 py-12 text-center">
    <div class="mb-3 rounded-full bg-gray-100 p-3 text-gray-400"><x-icon :name="$icon" class="h-6 w-6" /></div>
    <p class="text-sm text-gray-500">{{ $message }}</p>
    {{ $slot }}
</div>
