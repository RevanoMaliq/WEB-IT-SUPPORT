@php
    use App\Services\QrCode;
    $host = parse_url($baseUrl, PHP_URL_HOST) ?: '';
    $badBase = in_array($host, ['localhost', '127.0.0.1', '::1']) || str_ends_with($host, '.test') || str_ends_with($host, '.local');
@endphp
<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>Label QR Perangkat · Smile IT Center</title>
    @vite(['resources/css/app.css', 'resources/js/app.js'])
    <style>
        @page { size: A4; margin: 8mm; }
        .sheet { display: flex; flex-wrap: wrap; gap: 3mm; }
        .lbl { box-sizing: border-box; border: 0.3mm dashed #9ca3af; border-radius: 2mm; padding: 2.5mm; text-align: center; break-inside: avoid; page-break-inside: avoid; background: #fff; color: #0f172a; display: flex; flex-direction: column; align-items: center; }
        .lbl-head { font-size: 2.4mm; font-weight: 700; letter-spacing: .15mm; text-transform: uppercase; color: #1e3a8a; }
        .lbl-qr { margin: 1.2mm 0; }
        .lbl-qr svg { display: block; }
        .lbl-cta { font-size: 2.6mm; font-weight: 700; line-height: 1.15; }
        .lbl-code { font-family: ui-monospace, monospace; font-size: 2.6mm; font-weight: 700; margin-top: .8mm; }
        .lbl-name { font-size: 2.1mm; color: #374151; line-height: 1.2; max-width: 100%; overflow: hidden; display: -webkit-box; -webkit-line-clamp: 2; -webkit-box-orient: vertical; }
        .size-kecil .lbl { width: 38mm; } .size-kecil .lbl-qr { width: 28mm; height: 28mm; }
        .size-kecil .lbl-name { display: none; }
        .size-sedang .lbl { width: 50mm; } .size-sedang .lbl-qr { width: 36mm; height: 36mm; }
        .size-besar .lbl { width: 68mm; } .size-besar .lbl-qr { width: 52mm; height: 52mm; }
        .size-besar .lbl-head, .size-besar .lbl-cta, .size-besar .lbl-code { font-size: 3.4mm; } .size-besar .lbl-name { font-size: 2.8mm; }
        @media print { .no-print { display: none !important; } body { background: #fff; } main { padding: 0 !important; } }
    </style>
</head>
<body class="bg-gray-100 font-sans text-gray-900">
    <div class="no-print border-b border-gray-200 bg-white">
        <div class="mx-auto max-w-6xl space-y-3 px-4 py-4">
            <div class="flex flex-wrap items-center gap-3">
                <a href="{{ route('devices.index') }}" class="text-sm text-royal-600 hover:underline">← Inventaris</a>
                <h1 class="text-lg font-semibold text-navy-900">Cetak Label QR Perangkat</h1>
                <span class="text-sm text-gray-500">{{ $devices->count() }} label{{ $total > $limit ? ' (dari '.$total.', maks. '.$limit.' per cetak — persempit filter)' : '' }}</span>
                <button type="button" data-print class="btn btn-primary ml-auto"><x-icon name="download" class="h-4 w-4" /> Cetak / Simpan PDF</button>
            </div>
            @unless ($ids)
                <form method="GET" class="flex flex-wrap gap-2">
                    <input type="search" name="q" value="{{ request('q') }}" placeholder="Kode aset / nama…" class="form-input w-48">
                    <select name="location" class="form-input w-auto"><option value="">Semua lokasi</option>@foreach ($locations as $id => $n)<option value="{{ $id }}" @selected(request('location') == $id)>{{ $n }}</option>@endforeach</select>
                    <select name="category" class="form-input w-auto"><option value="">Semua kategori</option>@foreach ($categories as $id => $n)<option value="{{ $id }}" @selected(request('category') == $id)>{{ $n }}</option>@endforeach</select>
                    <select name="status" class="form-input w-auto"><option value="">Semua status</option>@foreach (config('smileit.device_statuses') as $k => $n)<option value="{{ $k }}" @selected($status === $k)>{{ $n }}</option>@endforeach</select>
                    <select name="ukuran" class="form-input w-auto">
                        <option value="kecil" @selected($size === 'kecil')>Kecil (3,8 cm)</option>
                        <option value="sedang" @selected($size === 'sedang')>Sedang (5 cm)</option>
                        <option value="besar" @selected($size === 'besar')>Besar (6,8 cm)</option>
                    </select>
                    <button class="btn btn-navy">Terapkan</button>
                </form>
            @else
                <form method="GET" class="flex flex-wrap items-center gap-2">
                    @foreach ($ids as $id)<input type="hidden" name="ids[]" value="{{ $id }}">@endforeach
                    <select name="ukuran" class="form-input w-auto">
                        <option value="kecil" @selected($size === 'kecil')>Kecil (3,8 cm)</option>
                        <option value="sedang" @selected($size === 'sedang')>Sedang (5 cm)</option>
                        <option value="besar" @selected($size === 'besar')>Besar (6,8 cm)</option>
                    </select>
                    <button class="btn btn-navy">Terapkan</button>
                    <a href="{{ route('devices.labels') }}" class="text-sm text-royal-600 hover:underline">Cetak banyak perangkat sekaligus</a>
                </form>
            @endunless
            @if ($badBase)
                <div class="rounded-lg bg-red-50 px-4 py-3 text-sm text-red-800 ring-1 ring-red-200" data-test="bad-base">
                    <strong>QR belum bisa dipakai:</strong> QR mengarah ke <span class="font-mono">{{ $baseUrl }}</span> yang tidak bisa dibuka dari HP karyawan.
                    Isi <span class="font-mono">APP_URL</span> (atau <span class="font-mono">QR_BASE_URL</span>) di file .env dengan alamat IP server, mis. <span class="font-mono">http://192.168.10.5</span>, lalu jalankan <span class="font-mono">php artisan config:cache</span>.
                </div>
            @else
                <p class="text-xs text-gray-500">QR mengarah ke <span class="font-mono">{{ $baseUrl }}/lapor/p/…</span> — pastikan alamat ini bisa dibuka dari HP di WiFi kantor. Cetak di kertas stiker A4, skala 100% (jangan "Fit to page"), lalu gunting di garis putus-putus.</p>
            @endif
        </div>
    </div>

    <main class="mx-auto max-w-6xl p-4">
        @if ($devices->isEmpty())
            <div class="no-print rounded-xl bg-white p-8 text-center text-sm text-gray-500">Tidak ada perangkat sesuai filter.</div>
        @endif
        <div class="sheet size-{{ $size }}">
            @foreach ($devices as $d)
                <div class="lbl" data-test="label">
                    <div class="lbl-head">IT Support · Smile Island</div>
                    <div class="lbl-qr">{!! QrCode::svg($d->reportUrl(), 300) !!}</div>
                    <div class="lbl-cta">Ada kendala? Scan untuk lapor IT</div>
                    <div class="lbl-code">{{ $d->asset_code }}</div>
                    <div class="lbl-name">{{ $d->name }} · {{ $d->location->name }}</div>
                </div>
            @endforeach
        </div>
    </main>
</body>
</html>
