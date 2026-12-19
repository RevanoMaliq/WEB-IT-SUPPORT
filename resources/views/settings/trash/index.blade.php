<x-app-layout title="Sampah">
    <x-page-header title="Sampah (Data Terhapus)" subtitle="Data yang dihapus tidak hilang permanen dan dapat dipulihkan oleh Administrator IT." />
    <div class="grid gap-6 lg:grid-cols-4">
        <aside class="card p-2">
            @foreach (\App\Http\Controllers\Settings\TrashController::TYPES as $k => [, $label])
                <a href="{{ route('settings.trash.index', ['type' => $k]) }}" class="flex justify-between rounded-lg px-3 py-2 text-sm {{ $type === $k ? 'bg-royal-50 font-medium text-royal-700' : 'text-gray-700 hover:bg-gray-50' }}"><span>{{ $label }}</span><span class="text-xs text-gray-400">{{ $counts[$k] }}</span></a>
            @endforeach
        </aside>
        <div class="card overflow-hidden lg:col-span-3">
            @if ($items->isEmpty())<x-empty message="Tidak ada data terhapus." icon="trash" />@else
            <div class="table-wrap"><table class="table">
                <thead><tr><th>Data</th><th>Dihapus</th><th></th></tr></thead>
                <tbody>@foreach ($items as $item)
                    <tr><td class="font-medium text-navy-900">{{ $item->$labelCol }}@if ($type === 'perangkat')<span class="text-xs font-normal text-gray-500"> — {{ $item->name }}</span>@endif</td><td class="text-xs">{{ tgl($item->deleted_at, 'd M Y H:i') }}</td>
                    <td class="text-right"><form method="POST" action="{{ route('settings.trash.restore', [$type, $item->id]) }}">@csrf<button class="btn btn-secondary btn-sm"><x-icon name="restore" class="h-4 w-4" /> Pulihkan</button></form></td></tr>
                @endforeach</tbody>
            </table></div>{{ $items->links() }}@endif
        </div>
    </div>
</x-app-layout>
