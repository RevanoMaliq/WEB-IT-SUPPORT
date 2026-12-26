<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Location;
use App\Models\Maintenance;
use App\Models\User;
use App\Services\AttachmentService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;

class MaintenanceController extends Controller implements HasMiddleware
{
    public const DEFAULT_CHECKLIST = [
        'Cek kondisi fisik & kebersihan perangkat',
        'Cek kabel, konektor & daya (UPS/stopkontak)',
        'Cek suhu & kipas pendingin',
        'Cek kapasitas & kesehatan storage',
        'Update OS / firmware / antivirus',
        'Cek koneksi jaringan',
        'Backup data / konfigurasi',
    ];

    public static function middleware(): array
    {
        return [new Middleware('can:manage', except: ['index', 'show'])];
    }

    public function index(Request $request)
    {
        $status = $request->query('status');
        $items = Maintenance::with(['location', 'device', 'technician'])
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('title', 'like', "%$t%")->orWhere('actions', 'like', "%$t%")->orWhere('notes', 'like', "%$t%")))
            ->when($this->locationFilter($request), fn ($q, $l) => $q->where('location_id', $l))
            ->when($status === 'terlambat', fn ($q) => $q->where('status', 'dijadwalkan')->where('scheduled_date', '<', today()))
            ->when($status && $status !== 'terlambat', fn ($q) => $q->where('status', $status))
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->when($request->query('device'), fn ($q, $d) => $q->where('device_id', $d))
            ->orderByRaw("CASE WHEN status = 'dijadwalkan' THEN 0 ELSE 1 END")
            ->orderByRaw("CASE WHEN status = 'dijadwalkan' THEN scheduled_date END ASC")
            ->orderByDesc('scheduled_date')
            ->paginate($this->perPage($request))->withQueryString();

        return view('maintenances.index', ['items' => $items, 'locations' => Location::options()]);
    }

    public function create(Request $request)
    {
        $device = $request->query('device') ? Device::find($request->query('device')) : null;

        return view('maintenances.form', ['m' => new Maintenance([
            'type' => 'preventif', 'status' => 'dijadwalkan', 'scheduled_date' => today(), 'cost' => 0,
            'device_id' => $device?->id, 'location_id' => $device?->location_id, 'technician_id' => auth()->id(),
            'title' => $device ? 'Maintenance '.$device->name : null,
            'checklist' => collect(self::DEFAULT_CHECKLIST)->map(fn ($l) => ['label' => $l, 'done' => false])->all(),
        ])] + $this->formData());
    }

    public function store(Request $request)
    {
        $m = Maintenance::create($this->validated($request));
        AttachmentService::storeMany($m, $request->file('attachments'));
        $this->afterSave($m, $request);

        return redirect()->route('maintenances.show', $m)->with('success', 'Data maintenance tersimpan.');
    }

    public function show(Maintenance $maintenance)
    {
        return view('maintenances.show', ['m' => $maintenance->load(['location', 'device', 'technician', 'attachments.uploader', 'creator', 'editor'])]);
    }

    public function edit(Maintenance $maintenance)
    {
        return view('maintenances.form', ['m' => $maintenance] + $this->formData());
    }

    public function update(Request $request, Maintenance $maintenance)
    {
        $wasDone = $maintenance->status === 'selesai';
        $maintenance->update($this->validated($request));
        AttachmentService::storeMany($maintenance, $request->file('attachments'));
        if (! $wasDone) {
            $this->afterSave($maintenance, $request);
        }

        return redirect()->route('maintenances.show', $maintenance)->with('success', 'Data maintenance diperbarui.');
    }

    public function destroy(Maintenance $maintenance)
    {
        $maintenance->delete();

        return redirect()->route('maintenances.index')->with('success', 'Data maintenance dipindahkan ke Sampah.');
    }

    /** Tandai selesai cepat dari halaman detail. */
    public function complete(Request $request, Maintenance $maintenance)
    {
        // Klik dua kali / tab lama: jangan catat riwayat dan jadwal berikutnya dua kali
        if ($maintenance->status === 'selesai') {
            return back()->with('warning', 'Maintenance ini sudah ditandai selesai.');
        }
        $maintenance->update(['status' => 'selesai', 'performed_date' => $maintenance->performed_date ?? today()]);
        $this->afterSave($maintenance, $request);

        return back()->with('success', 'Maintenance ditandai selesai.');
    }

    /** Jika selesai: catat ke riwayat perangkat, update kondisi, & buat jadwal berikutnya. */
    private function afterSave(Maintenance $m, Request $request): void
    {
        if ($m->status !== 'selesai') {
            return;
        }
        if ($m->device) {
            $m->device->histories()->create([
                'date' => $m->performed_date ?? today(), 'type' => 'maintenance', 'user_id' => auth()->id(),
                'description' => $m->title.($m->actions ? ': '.str($m->actions)->limit(300) : '').' (Maintenance #'.$m->id.')',
            ]);
            if ($m->condition_after && $m->device->condition !== $m->condition_after) {
                $m->device->update(['condition' => $m->condition_after]);
            }
        }
        if ($m->next_schedule_date && $request->boolean('create_next', true)) {
            $exists = Maintenance::where('device_id', $m->device_id)->where('location_id', $m->location_id)->where('title', $m->title)
                ->whereDate('scheduled_date', $m->next_schedule_date)->exists();
            if (! $exists) {
                Maintenance::create([
                    'title' => $m->title, 'type' => $m->type, 'location_id' => $m->location_id, 'device_id' => $m->device_id,
                    'scheduled_date' => $m->next_schedule_date, 'status' => 'dijadwalkan', 'technician_id' => $m->technician_id, 'cost' => 0,
                    'checklist' => collect($m->checklist ?? [])->map(fn ($i) => ['label' => $i['label'], 'done' => false])->all(),
                ]);
            }
        }
    }

    private function formData(): array
    {
        return [
            'locations' => Location::options(), 'devices' => Device::options(),
            'users' => User::active()->where('role', '!=', 'management')->orderBy('name')->pluck('name', 'id'),
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', Rule::in(array_keys(config('smileit.maintenance_types')))],
            'location_id' => ['required', 'exists:locations,id'],
            'device_id' => ['nullable', 'exists:devices,id'],
            'scheduled_date' => ['required', 'date'],
            'performed_date' => ['nullable', 'date', Rule::requiredIf($request->input('status') === 'selesai')],
            'status' => ['required', Rule::in(array_keys(config('smileit.maintenance_statuses')))],
            'checklist' => ['nullable', 'array', 'max:50'],
            'checklist.*.label' => ['nullable', 'string', 'max:200'],
            'checklist.*.done' => ['nullable', 'boolean'],
            'checklist.*.note' => ['nullable', 'string', 'max:200'],
            'actions' => ['nullable', 'string', 'max:10000'],
            'condition_after' => ['nullable', Rule::in(array_keys(config('smileit.device_conditions')))],
            'cost' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'next_schedule_date' => ['nullable', 'date', 'after:scheduled_date'],
            'technician_id' => ['nullable', 'exists:users,id'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ] + AttachmentService::rules(), [], [
            'title' => 'judul', 'location_id' => 'lokasi', 'scheduled_date' => 'tanggal jadwal', 'performed_date' => 'tanggal pelaksanaan',
            'next_schedule_date' => 'jadwal berikutnya',
        ]);
        unset($data['attachments']);
        $data['cost'] = $data['cost'] ?? 0;
        $data['checklist'] = collect($data['checklist'] ?? [])->filter(fn ($i) => trim((string) ($i['label'] ?? '')) !== '')
            ->map(fn ($i) => ['label' => trim($i['label']), 'done' => (bool) ($i['done'] ?? false), 'note' => $i['note'] ?? null])->values()->all();

        return $data;
    }
}
