@php $s = $data['summary']; @endphp
<!DOCTYPE html>
<html lang="id">
<head>
<meta charset="utf-8">
<style>
    @page { margin: 14mm 12mm; }
    body { font-family: DejaVu Sans, sans-serif; font-size: 9px; color: #1f2937; }
    h1 { font-size: 16px; color: #172648; margin: 0; }
    h2 { font-size: 11px; color: #172648; margin: 14px 0 6px; padding-bottom: 3px; border-bottom: 1.5px solid #4553e3; }
    .muted { color: #6b7280; }
    .head { border-bottom: 3px solid #172648; padding-bottom: 6px; margin-bottom: 10px; }
    table { width: 100%; border-collapse: collapse; }
    th { background: #172648; color: #fff; text-align: left; padding: 4px 5px; font-size: 8.5px; }
    td { padding: 3.5px 5px; border-bottom: 1px solid #e5e7eb; vertical-align: top; }
    tr:nth-child(even) td { background: #f8fafc; }
    .stats td { border: 1px solid #dfe6f3; background: #f1f4fa; text-align: center; padding: 6px; }
    .stats .v { font-size: 15px; font-weight: bold; color: #172648; }
    .footer { position: fixed; bottom: -8mm; left: 0; right: 0; font-size: 7.5px; color: #9ca3af; }
</style>
</head>
<body>
<div class="footer">Smile IT Center · {{ config('smileit.company') }} · Dicetak {{ now()->translatedFormat('d F Y H:i') }} oleh {{ $generatedBy }}</div>
<div class="head">
    <div class="muted">{{ config('smileit.company') }} — IT Support</div>
    <h1>Laporan Aktivitas & Pekerjaan IT</h1>
    <div class="muted">Periode {{ $data['from']->translatedFormat('d F Y') }} s/d {{ $data['to']->translatedFormat('d F Y') }} · Lokasi: {{ $data['location']?->name ?? 'Semua lokasi' }}</div>
</div>

<table class="stats"><tr>
    <td><div class="v">{{ $s['activities'] }}</div>Aktivitas</td>
    <td><div class="v">{{ round($s['activity_minutes'] / 60, 1) }}</div>Jam kerja tercatat</td>
    <td><div class="v">{{ $s['issues_new'] }}</div>Masalah baru</td>
    <td><div class="v">{{ $s['issues_resolved'] }}</div>Masalah selesai</td>
    <td><div class="v">{{ $s['issues_open'] }}</div>Masalah aktif</td>
    <td><div class="v">{{ $s['maint_done'] }}</div>Maintenance selesai</td>
    <td><div class="v">{{ $s['follow_ups'] }}</div>Tindak lanjut</td>
</tr></table>

<h2>Permasalahan & Solusi</h2>
@if ($data['issues']->isEmpty())<p class="muted">Tidak ada permasalahan pada periode ini.</p>@else
<table>
    <tr><th style="width:9%">Kode</th><th style="width:7%">Tanggal</th><th style="width:9%">Lokasi</th><th style="width:18%">Permasalahan</th><th style="width:17%">Penyebab</th><th style="width:24%">Solusi</th><th style="width:8%">Status</th><th style="width:8%">PIC</th></tr>
    @foreach ($data['issues'] as $i)
        <tr><td>{{ $i->code }}</td><td>{{ $i->reported_at->format('d/m/Y') }}</td><td>{{ $i->location?->name }}</td><td><b>{{ $i->title }}</b>@if ($i->device)<br><span class="muted">{{ $i->device->name }}</span>@endif</td><td>{{ \Illuminate\Support\Str::limit($i->cause, 200) }}</td><td>{{ \Illuminate\Support\Str::limit($i->solution, 300) }}</td><td>{{ $i->statusLabel() }}</td><td>{{ $i->handler?->name }}</td></tr>
    @endforeach
</table>
@endif

<h2>Maintenance</h2>
@if ($data['maintenances']->isEmpty())<p class="muted">Tidak ada maintenance pada periode ini.</p>@else
<table>
    <tr><th>Jadwal</th><th>Pelaksanaan</th><th>Kegiatan</th><th>Lokasi / Perangkat</th><th>Checklist</th><th>Tindakan</th><th>Biaya</th><th>Status</th></tr>
    @foreach ($data['maintenances'] as $m)
        <tr><td>{{ $m->scheduled_date->format('d/m/Y') }}</td><td>{{ $m->performed_date?->format('d/m/Y') ?? '-' }}</td><td>{{ $m->title }}</td><td>{{ $m->location?->name }}{{ $m->device ? ' / '.$m->device->name : '' }}</td><td>{{ $m->checklistProgress() }}</td><td>{{ \Illuminate\Support\Str::limit($m->actions, 200) }}</td><td>{{ $m->cost > 0 ? rupiah($m->cost) : '-' }}</td><td>{{ $m->statusLabel() }}</td></tr>
    @endforeach
</table>
@endif

<h2>Tindak Lanjut Terbuka</h2>
@if ($data['followUps']->isEmpty())<p class="muted">Tidak ada.</p>@else
<table>
    <tr><th style="width:10%">Tanggal</th><th style="width:15%">Petugas</th><th style="width:35%">Pekerjaan</th><th>Tindak lanjut</th></tr>
    @foreach ($data['followUps'] as $a)
        <tr><td>{{ $a->date->format('d/m/Y') }}</td><td>{{ $a->user?->name }}</td><td>{{ $a->title }}</td><td>{{ $a->follow_up }}</td></tr>
    @endforeach
</table>
@endif

<h2>Catatan Aktivitas Harian</h2>
@if ($data['activities']->isEmpty())<p class="muted">Tidak ada aktivitas pada periode ini.</p>@else
<table>
    <tr><th style="width:7%">Tanggal</th><th style="width:7%">Jam</th><th style="width:11%">Petugas</th><th style="width:9%">Lokasi</th><th style="width:11%">Kategori</th><th style="width:20%">Pekerjaan</th><th>Uraian</th><th style="width:7%">Status</th></tr>
    @foreach ($data['activities'] as $a)
        <tr><td>{{ $a->date->format('d/m/Y') }}</td><td>{{ substr((string) $a->start_time, 0, 5) }}{{ $a->end_time ? '-'.substr($a->end_time, 0, 5) : '' }}</td><td>{{ $a->user?->name }}</td><td>{{ $a->location?->name }}</td><td>{{ $a->categoryLabel() }}</td><td>{{ $a->title }}</td><td>{{ \Illuminate\Support\Str::limit($a->description, 250) }}</td><td>{{ $a->statusLabel() }}</td></tr>
    @endforeach
</table>
@endif
</body>
</html>
