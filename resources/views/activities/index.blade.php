<x-app-layout title="Aktivitas Harian">
    <x-page-header title="Aktivitas Harian IT Support" subtitle="Catatan pekerjaan harian, tindak lanjut, dan rekap kerja.">
        <x-slot:actions>
            <a href="{{ route('reports.index', request()->only('from', 'to', 'location', 'user')) }}" class="btn btn-secondary"><x-icon name="chart" class="h-4 w-4" /> Laporan</a>
            @can('manage')<a href="{{ route('activities.create') }}" class="btn btn-primary"><x-icon name="plus" class="h-4 w-4" /> Catat Aktivitas</a>@endcan
        </x-slot:actions>
    </x-page-header>
    <x-filters search="Judul, uraian, tindak lanjut…">
        <input type="date" name="from" value="{{ $from }}" class="form-input md:w-auto" title="Dari">
        <input type="date" name="to" value="{{ $to }}" class="form-input md:w-auto" title="Sampai">
        <x-filter-select name="user" :options="$users" placeholder="Semua petugas" />
        <x-filter-select name="location" :options="$locations" placeholder="Semua lokasi" />
        <x-filter-select name="category" :options="config('smileit.activity_categories')" placeholder="Semua kategori" />
        <x-filter-select name="status" :options="config('smileit.activity_statuses')" placeholder="Semua status" />
    </x-filters>
    <div class="card overflow-hidden">
        @if ($activities->isEmpty())
            <x-empty message="Belum ada aktivitas pada periode ini." icon="clipboard" />
        @else
            <div class="table-wrap">
                <table class="table">
                    <thead><tr><th>Tanggal</th><th>Pekerjaan</th><th class="hidden md:table-cell">Petugas</th><th class="hidden lg:table-cell">Lokasi</th><th class="hidden sm:table-cell">Durasi</th><th>Status</th>@can('manage')<th></th>@endcan</tr></thead>
                    <tbody>
                    @foreach ($activities as $a)
                        <tr>
                            <td class="whitespace-nowrap text-xs">{{ tgl($a->date) }}<div class="text-gray-500">{{ substr((string) $a->start_time, 0, 5) }}{{ $a->end_time ? '–'.substr($a->end_time, 0, 5) : '' }}</div></td>
                            <td class="max-w-lg">
                                <div class="font-medium text-navy-900">{{ $a->title }}</div>
                                <div class="text-xs text-royal-600">{{ $a->categoryLabel() }}@if ($a->issue) · <a href="{{ route('issues.show', $a->issue) }}" class="hover:underline">{{ $a->issue->code }}</a>@endif</div>
                                @if ($a->description)<div class="mt-0.5 line-clamp-2 text-xs text-gray-600">{{ $a->description }}</div>@endif
                                @if ($a->follow_up)<div class="mt-0.5 text-xs text-amber-700">↳ Tindak lanjut: {{ $a->follow_up }}</div>@endif
                            </td>
                            <td class="hidden md:table-cell">{{ $a->user?->name }}</td>
                            <td class="hidden lg:table-cell">{{ $a->location?->name ?? '-' }}</td>
                            <td class="hidden sm:table-cell text-xs">{{ $a->durationLabel() }}</td>
                            <td><x-badge :value="$a->status" :label="$a->statusLabel()" /></td>
                            @can('manage')
                                <td class="text-right">@if (auth()->user()->isAdmin() || $a->user_id === auth()->id())<a href="{{ route('activities.edit', $a) }}" class="text-royal-600 hover:underline">Edit</a>@endif</td>
                            @endcan
                        </tr>
                    @endforeach
                    </tbody>
                </table>
            </div>
            {{ $activities->links() }}
        @endif
    </div>
</x-app-layout>
