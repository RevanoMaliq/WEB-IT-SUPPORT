<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\DeviceCategory;
use App\Models\DeviceHistory;
use App\Models\Location;
use App\Services\AttachmentService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;

class DeviceController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('can:manage', except: ['index', 'show', 'photo'])];
    }

    public function index(Request $request)
    {
        $devices = Device::with(['category', 'location'])
            ->search($request->query('q'))
            ->when($this->locationFilter($request), fn ($q, $l) => $q->where('location_id', $l))
            ->when($request->query('category'), fn ($q, $c) => $q->where('category_id', $c))
            ->when($request->query('condition'), fn ($q, $c) => $q->where('condition', $c))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->orderBy($request->query('sort') === 'name' ? 'name' : 'asset_code')
            ->paginate($this->perPage($request))->withQueryString();

        return view('devices.index', [
            'devices' => $devices,
            'locations' => Location::options(),
            'categories' => DeviceCategory::options(),
        ]);
    }

    /** Halaman cetak label QR untuk ditempel di PC/monitor/printer. Karyawan scan → form lapor dengan perangkat terisi. */
    public function labels(Request $request)
    {
        $ids = array_filter(array_map('intval', (array) $request->query('ids', [])));
        $status = $request->query('status', $ids ? null : 'aktif');
        $query = Device::with(['location', 'category'])
            ->when($ids, fn ($q) => $q->whereIn('id', $ids))
            ->when(! $ids, fn ($q) => $q
                ->search($request->query('q'))
                ->when($request->query('location'), fn ($q, $l) => $q->where('location_id', $l))
                ->when($request->query('category'), fn ($q, $c) => $q->where('category_id', $c))
                ->when($status, fn ($q, $s) => $q->where('status', $s)))
            ->orderBy('location_id')->orderBy('asset_code');
        $total = (clone $query)->count();
        $limit = 300;

        return view('devices.labels', [
            'devices' => $query->limit($limit)->get(),
            'total' => $total,
            'limit' => $limit,
            'size' => in_array($request->query('ukuran'), ['kecil', 'sedang', 'besar']) ? $request->query('ukuran') : 'sedang',
            'status' => $status,
            'ids' => $ids,
            'locations' => Location::options(),
            'categories' => DeviceCategory::options(),
            'baseUrl' => config('smileit.qr_base_url') ?: config('app.url'),
        ]);
    }

    public function create(Request $request)
    {
        return view('devices.form', ['device' => new Device([
            'condition' => 'baik', 'status' => 'aktif',
            'location_id' => $request->query('location'), 'category_id' => $request->query('category'),
        ])] + $this->formData());
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);
        $autoCode = empty($data['asset_code']);
        if ($request->hasFile('photo')) {
            $data['photo_path'] = AttachmentService::storeImage($request->file('photo'), 'device-photos');
        }
        // Kode aset otomatis; ulangi bila bentrok karena disimpan bersamaan oleh dua orang
        for ($attempt = 1; ; $attempt++) {
            if ($autoCode) {
                $data['asset_code'] = $this->generateAssetCode($data['category_id'], $data['location_id']);
            }
            try {
                $device = Device::create($data);
                break;
            } catch (\Illuminate\Database\UniqueConstraintViolationException $e) {
                if (! $autoCode || $attempt >= 5) {
                    throw $e;
                }
            }
        }
        $device->histories()->create([
            'date' => $device->purchase_date ?? today(), 'type' => 'pembelian', 'user_id' => auth()->id(),
            'description' => 'Perangkat didaftarkan di '.$device->location->name.($device->assigned_to ? ', pengguna: '.$device->assigned_to : '').'.',
        ]);
        AttachmentService::storeMany($device, $request->file('attachments'));

        return redirect()->route('devices.show', $device)->with('success', 'Perangkat '.$device->asset_code.' berhasil ditambahkan.');
    }

    public function show(Device $device)
    {
        $device->load(['category', 'location', 'histories.user', 'attachments.uploader', 'creator', 'editor', 'ipAddresses']);

        return view('devices.show', [
            'device' => $device,
            'issues' => $device->issues()->with('location')->limit(20)->get(),
            'maintenances' => $device->maintenances()->limit(20)->get(),
        ]);
    }

    public function edit(Device $device)
    {
        return view('devices.form', ['device' => $device] + $this->formData());
    }

    public function update(Request $request, Device $device)
    {
        $data = $this->validated($request, $device);
        $data['asset_code'] = ($data['asset_code'] ?? null) ?: $device->asset_code;
        if ($request->boolean('remove_photo') && $device->photo_path) {
            AttachmentService::deleteFile($device->photo_path);
            $data['photo_path'] = null;
        }
        if ($request->hasFile('photo')) {
            AttachmentService::deleteFile($device->photo_path);
            $data['photo_path'] = AttachmentService::storeImage($request->file('photo'), 'device-photos');
        }

        $before = $device->only(['location_id', 'assigned_to', 'condition', 'status', 'room']);
        $device->update($data);
        $this->recordAutoHistory($device, $before);
        AttachmentService::storeMany($device, $request->file('attachments'));

        return redirect()->route('devices.show', $device)->with('success', 'Data perangkat berhasil diperbarui.');
    }

    public function destroy(Device $device)
    {
        $device->delete();

        return redirect()->route('devices.index')->with('success', 'Perangkat '.$device->asset_code.' dipindahkan ke Sampah.');
    }

    public function photo(Device $device)
    {
        abort_unless($device->photo_path && Storage::disk('local')->exists($device->photo_path), 404);

        return Storage::disk('local')->response($device->photo_path);
    }

    public function storeHistory(Request $request, Device $device)
    {
        $data = $request->validate([
            'date' => ['required', 'date'],
            'type' => ['required', Rule::in(array_keys(config('smileit.device_history_types')))],
            'description' => ['required', 'string', 'max:2000'],
        ]);
        $device->histories()->create($data + ['user_id' => auth()->id()]);

        return redirect()->to(route('devices.show', $device).'#riwayat')->with('success', 'Riwayat perangkat ditambahkan.');
    }

    public function destroyHistory(Device $device, DeviceHistory $history)
    {
        abort_unless($history->device_id === $device->id, 404);
        $history->delete();

        return redirect()->to(route('devices.show', $device).'#riwayat')->with('success', 'Riwayat dihapus.');
    }

    private function formData(): array
    {
        return ['locations' => Location::options(), 'categories' => DeviceCategory::options()];
    }

    private function validated(Request $request, ?Device $device = null): array
    {
        $data = $request->validate([
            'asset_code' => ['nullable', 'string', 'max:40', Rule::unique('devices')->ignore($device?->id)],
            'name' => ['required', 'string', 'max:150'],
            'category_id' => ['required', 'exists:device_categories,id'],
            'location_id' => ['required', 'exists:locations,id'],
            'room' => ['nullable', 'string', 'max:100'],
            'brand' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'specifications' => ['nullable', 'string', 'max:5000'],
            'ip_address' => ['nullable', 'ip'],
            'mac_address' => ['nullable', 'mac_address'],
            'assigned_to' => ['nullable', 'string', 'max:100'],
            'department' => ['nullable', 'string', 'max:100'],
            'condition' => ['required', Rule::in(array_keys(config('smileit.device_conditions')))],
            'status' => ['required', Rule::in(array_keys(config('smileit.device_statuses')))],
            'purchase_date' => ['nullable', 'date'],
            'purchase_price' => ['nullable', 'numeric', 'min:0', 'max:9999999999'],
            'vendor' => ['nullable', 'string', 'max:150'],
            'warranty_until' => ['nullable', 'date'],
            'notes' => ['nullable', 'string', 'max:5000'],
            'photo' => ['nullable', 'image', 'max:5120'],
        ] + AttachmentService::rules(), [], [
            'name' => 'nama perangkat', 'category_id' => 'kategori', 'location_id' => 'lokasi', 'asset_code' => 'kode aset',
            'mac_address' => 'MAC address', 'ip_address' => 'IP address',
        ]);
        unset($data['photo'], $data['attachments']);
        if (! empty($data['mac_address'])) {
            $data['mac_address'] = strtoupper(str_replace('-', ':', $data['mac_address']));
        }

        return $data;
    }

    private function generateAssetCode(int $categoryId, int $locationId): string
    {
        $prefix = strtoupper(Location::find($locationId)->code.'-'.DeviceCategory::find($categoryId)->code).'-';
        $last = Device::withTrashed()->where('asset_code', 'like', $prefix.'%')->pluck('asset_code')
            ->map(fn ($c) => (int) substr($c, strlen($prefix)))->max() ?? 0;

        return $prefix.str_pad((string) ($last + 1), 3, '0', STR_PAD_LEFT);
    }

    private function recordAutoHistory(Device $device, array $before): void
    {
        $notes = [];
        if ($before['location_id'] != $device->location_id || $before['room'] != $device->room) {
            $from = Location::withTrashed()->find($before['location_id'])?->name;
            $notes[] = ['mutasi', "Pindah lokasi dari {$from}".($before['room'] ? " ({$before['room']})" : '').' ke '.$device->location->name.($device->room ? " ({$device->room})" : '').'.'];
        }
        if ($before['assigned_to'] != $device->assigned_to) {
            $notes[] = ['mutasi', 'Pengguna berubah dari "'.($before['assigned_to'] ?: '-').'" menjadi "'.($device->assigned_to ?: '-').'".'];
        }
        if ($before['condition'] != $device->condition) {
            $notes[] = ['kondisi', 'Kondisi berubah dari '.config('smileit.device_conditions.'.$before['condition']).' menjadi '.$device->conditionLabel().'.'];
        }
        if ($before['status'] != $device->status) {
            $notes[] = ['kondisi', 'Status berubah dari '.config('smileit.device_statuses.'.$before['status']).' menjadi '.$device->statusLabel().'.'];
        }
        foreach ($notes as [$type, $desc]) {
            $device->histories()->create(['date' => today(), 'type' => $type, 'description' => $desc, 'user_id' => auth()->id()]);
        }
    }
}
