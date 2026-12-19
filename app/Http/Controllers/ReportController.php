<?php

namespace App\Http\Controllers;

use App\Models\Location;
use App\Models\User;
use App\Services\AuditLogger;
use App\Services\ReportService;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use OpenSpout\Common\Entity\Style\Style;
use Rap2hpoutre\FastExcel\FastExcel;
use Rap2hpoutre\FastExcel\SheetCollection;

class ReportController extends Controller
{
    public function __construct(private ReportService $reports) {}

    public function index(Request $request)
    {
        [$from, $to] = $this->period($request);

        return view('reports.index', [
            'data' => $this->reports->build($from, $to, $this->locationFilter($request), $request->integer('user') ?: null),
            'locations' => Location::options(),
            'users' => User::where('role', '!=', 'management')->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function pdf(Request $request)
    {
        [$from, $to] = $this->period($request);
        $data = $this->reports->build($from, $to, $this->locationFilter($request), $request->integer('user') ?: null);
        AuditLogger::log('export', 'Export PDF laporan '.$from->format('d/m/Y').' - '.$to->format('d/m/Y'));

        return Pdf::loadView('reports.pdf', ['data' => $data, 'generatedBy' => $request->user()->name])
            ->setPaper('a4', 'landscape')
            ->download('Laporan-IT-'.$from->format('Ymd').'-'.$to->format('Ymd').'.pdf');
    }

    public function excel(Request $request)
    {
        [$from, $to] = $this->period($request);
        $d = $this->reports->build($from, $to, $this->locationFilter($request), $request->integer('user') ?: null);
        AuditLogger::log('export', 'Export Excel laporan '.$from->format('d/m/Y').' - '.$to->format('d/m/Y'));

        $s = $d['summary'];
        $sheets = new SheetCollection([
            'Ringkasan' => collect([
                ['Keterangan' => 'Periode', 'Nilai' => $from->format('d/m/Y').' - '.$to->format('d/m/Y')],
                ['Keterangan' => 'Lokasi', 'Nilai' => $d['location']?->name ?? 'Semua lokasi'],
                ['Keterangan' => 'Total aktivitas', 'Nilai' => $s['activities']],
                ['Keterangan' => 'Total durasi kerja (jam)', 'Nilai' => round($s['activity_minutes'] / 60, 1)],
                ['Keterangan' => 'Permasalahan baru', 'Nilai' => $s['issues_new']],
                ['Keterangan' => 'Permasalahan selesai', 'Nilai' => $s['issues_resolved']],
                ['Keterangan' => 'Permasalahan masih aktif', 'Nilai' => $s['issues_open']],
                ['Keterangan' => 'Maintenance selesai', 'Nilai' => $s['maint_done']],
                ['Keterangan' => 'Biaya maintenance (Rp)', 'Nilai' => $s['maint_cost']],
                ['Keterangan' => 'Tindak lanjut terbuka', 'Nilai' => $s['follow_ups']],
            ]),
            'Aktivitas' => $d['activities']->map(fn ($a) => [
                'Tanggal' => $a->date->format('d/m/Y'), 'Mulai' => substr((string) $a->start_time, 0, 5), 'Selesai' => substr((string) $a->end_time, 0, 5),
                'Durasi (menit)' => $a->durationMinutes(), 'Petugas' => $a->user?->name, 'Lokasi' => $a->location?->name,
                'Kategori' => $a->categoryLabel(), 'Pekerjaan' => $a->title, 'Uraian' => $a->description,
                'Status' => $a->statusLabel(), 'Tindak Lanjut' => $a->follow_up, 'Terkait Masalah' => $a->issue?->code,
            ]),
            'Permasalahan' => $d['issues']->map(fn ($i) => [
                'Kode' => $i->code, 'Tanggal' => $i->reported_at->format('d/m/Y'), 'Lokasi' => $i->location?->name,
                'Perangkat' => $i->device ? $i->device->asset_code.' - '.$i->device->name : '', 'Kategori' => $i->categoryLabel(),
                'Judul' => $i->title, 'Permasalahan' => $i->problem, 'Penyebab' => $i->cause, 'Troubleshooting' => $i->troubleshooting,
                'Solusi' => $i->solution, 'Prioritas' => $i->priorityLabel(), 'Status' => $i->statusLabel(),
                'PIC' => $i->handler?->name, 'Selesai' => $i->resolved_at?->format('d/m/Y H:i'),
            ]),
            'Maintenance' => $d['maintenances']->map(fn ($m) => [
                'Jadwal' => $m->scheduled_date->format('d/m/Y'), 'Pelaksanaan' => $m->performed_date?->format('d/m/Y'),
                'Judul' => $m->title, 'Jenis' => $m->typeLabel(), 'Lokasi' => $m->location?->name,
                'Perangkat' => $m->device ? $m->device->asset_code.' - '.$m->device->name : '', 'Status' => $m->statusLabel(),
                'Checklist' => $m->checklistProgress(), 'Tindakan' => $m->actions, 'Biaya (Rp)' => (float) $m->cost,
                'Jadwal Berikutnya' => $m->next_schedule_date?->format('d/m/Y'), 'Teknisi' => $m->technician?->name,
            ]),
            'Tindak Lanjut' => $d['followUps']->map(fn ($a) => [
                'Tanggal' => $a->date->format('d/m/Y'), 'Petugas' => $a->user?->name, 'Lokasi' => $a->location?->name,
                'Pekerjaan' => $a->title, 'Tindak Lanjut' => $a->follow_up,
            ]),
        ]);

        $file = 'Laporan-IT-'.$from->format('Ymd').'-'.$to->format('Ymd').'.xlsx';

        return (new FastExcel($sheets))->headerStyle((new Style)->setFontBold())->download($file);
    }

    /** @return array{0: Carbon, 1: Carbon} */
    private function period(Request $request): array
    {
        $request->validate(['from' => ['nullable', 'date'], 'to' => ['nullable', 'date', 'after_or_equal:from']]);
        $from = $request->query('from') ? Carbon::parse($request->query('from'))->startOfDay() : today()->startOfMonth();
        $to = $request->query('to') ? Carbon::parse($request->query('to'))->endOfDay() : today()->endOfDay();
        if ($from->diffInDays($to) > 400) {
            throw \Illuminate\Validation\ValidationException::withMessages(['to' => 'Periode laporan maksimal 1 tahun. Persempit rentang tanggal.']);
        }

        return [$from, $to];
    }
}
