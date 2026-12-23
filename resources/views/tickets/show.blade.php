<x-guest-layout :title="'Tiket '.$issue->code">
    @if ($pin)
        <div class="mb-5 rounded-xl bg-emerald-50 p-5 ring-1 ring-emerald-200">
            <div class="text-sm font-semibold text-emerald-800">Tiket berhasil dikirim ke IT Support.</div>
            <div class="mt-3 grid gap-3 sm:grid-cols-2">
                <div class="rounded-lg bg-white p-3 ring-1 ring-emerald-100"><div class="text-xs text-gray-500">Nomor tiket</div><div class="font-mono text-lg font-bold text-navy-900">{{ $issue->code }}</div></div>
                <div class="rounded-lg bg-white p-3 ring-1 ring-emerald-100"><div class="text-xs text-gray-500">PIN untuk cek status</div><div class="font-mono text-lg font-bold tracking-widest text-navy-900">{{ $pin }}</div></div>
            </div>
            <p class="mt-3 text-xs text-emerald-800">Catat atau foto nomor tiket &amp; PIN ini. PIN hanya ditampilkan sekali.</p>
        </div>
    @endif

    <div class="card">
        <div class="card-header">
            <div>
                <div class="font-mono text-xs font-semibold text-royal-700">{{ $issue->code }}</div>
                <h1 class="text-lg font-semibold text-navy-900">{{ $issue->title }}</h1>
            </div>
            <x-badge :value="$issue->status" :label="$issue->statusLabel()" class="text-sm" />
        </div>
        <div class="card-body grid gap-x-6 text-sm sm:grid-cols-2">
            <div class="dl-row"><dt>Pelapor</dt><dd>{{ $issue->reporter }}{{ $issue->reporter_department ? ' ('.$issue->reporter_department.')' : '' }}</dd></div>
            <div class="dl-row"><dt>Lokasi</dt><dd>{{ $issue->location->name }}</dd></div>
            @if ($issue->device)
                <div class="dl-row"><dt>Perangkat</dt><dd>{{ $issue->device->name }} <span class="font-mono text-xs text-gray-500">{{ $issue->device->asset_code }}</span></dd></div>
            @endif
            <div class="dl-row"><dt>Dikirim</dt><dd>{{ tgl($issue->created_at, 'd M Y H:i') }}</dd></div>
            <div class="dl-row"><dt>Ditangani</dt><dd>{{ $issue->handler?->name ?? 'Menunggu petugas' }}</dd></div>
            <div class="mt-3 sm:col-span-2"><div class="mb-1 text-gray-500">Masalah</div><div class="whitespace-pre-line">{{ $issue->problem }}</div></div>
            @if (in_array($issue->status, ['resolved', 'closed']) && $issue->solution)
                <div class="mt-3 rounded-lg bg-emerald-50 p-3 ring-1 ring-emerald-100 sm:col-span-2"><div class="mb-1 text-xs font-semibold uppercase text-emerald-700">Penyelesaian</div><div class="whitespace-pre-line">{{ $issue->solution }}</div></div>
            @endif
        </div>
    </div>

    <div class="card mt-5">
        <div class="card-header"><h2 class="card-title">Perkembangan</h2></div>
        <ol class="space-y-4 p-5">
            @foreach ($issue->updates as $u)
                <li class="relative border-l-2 pl-4 {{ $u->from_reporter ? 'border-gray-200' : 'border-royal-300' }}">
                    <div class="text-xs text-gray-500">{{ tgl($u->created_at, 'd M Y H:i') }} · {{ $u->from_reporter ? 'Anda' : 'IT Support' }}
                        @if ($u->status_to) · <span class="font-medium text-navy-700">{{ config('smileit.issue_statuses.'.$u->status_to) }}</span>@endif
                    </div>
                    <div class="whitespace-pre-line text-sm">{{ $u->note }}</div>
                </li>
            @endforeach
        </ol>
        @if ($issue->status !== 'closed')
            <form method="POST" action="{{ route('tickets.reply', $issue->code) }}" class="border-t border-gray-100 p-4">
                @csrf
                <x-form.textarea name="note" label="Tambah informasi / balas IT" rows="2" :hint="$issue->status === 'resolved' ? 'Bila masalah muncul lagi, kirim pesan — tiket akan dibuka kembali.' : null" />
                <div class="mt-2 flex justify-end"><button class="btn btn-primary btn-sm" data-loading="Mengirim…">Kirim</button></div>
            </form>
        @endif
    </div>
    <p class="mt-4 text-center text-xs text-gray-400"><a href="{{ route('tickets.create') }}" class="hover:underline">Buat tiket baru</a></p>
</x-guest-layout>
