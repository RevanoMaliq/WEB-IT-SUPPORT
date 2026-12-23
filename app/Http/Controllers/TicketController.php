<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Issue;
use App\Models\Location;
use App\Services\AttachmentService;
use App\Services\AuditLogger;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

/**
 * Tiket karyawan (tanpa login, hanya dari jaringan kantor/VPN).
 * Tiket langsung masuk sebagai Permasalahan (source = tiket) dan ditangani IT seperti biasa.
 * Karyawan melacak status memakai Nomor Tiket + PIN 6 digit.
 */
class TicketController extends Controller
{
    public const URGENCY = ['sedang' => 'Normal — masih bisa bekerja', 'tinggi' => 'Mendesak — pekerjaan terhambat', 'kritis' => 'Darurat — produksi/cetak berhenti'];

    public function create()
    {
        return $this->form(null);
    }

    private function form(?Device $device)
    {
        return view('tickets.create', [
            'locations' => Location::active()->orderBy('type')->orderBy('name')->pluck('name', 'id'),
            'device' => $device,
        ]);
    }

    /** Dibuka dari scan QR code yang ditempel di PC/monitor/printer: perangkat & lokasi langsung terisi. */
    public function device(string $token)
    {
        $device = $this->deviceByToken($token);
        if (! $device) {
            return redirect()->route('tickets.create')->with('error', 'QR code tidak dikenali (perangkat mungkin sudah dihapus dari inventaris). Silakan isi lokasi secara manual.');
        }

        return $this->form($device);
    }

    public function store(Request $request)
    {
        // Honeypot anti-spam: field tersembunyi harus kosong
        if ($request->filled('website')) {
            abort(422);
        }

        $device = $request->filled('perangkat') ? $this->deviceByToken((string) $request->input('perangkat')) : null;
        if ($request->filled('reporter_contact')) {
            $request->merge(['reporter_contact' => preg_replace('/[\s.\-()]/', '', (string) $request->input('reporter_contact'))]);
        }

        $maxKb = min(5120, upload_limit_kb());
        $data = $request->validate([
            'reporter' => ['required', 'string', 'min:2', 'max:100'],
            'reporter_contact' => ['required', 'string', 'regex:/^\+?[0-9]{8,15}$/'],
            'reporter_department' => ['nullable', 'string', 'max:100'],
            // Dari QR: lokasi mengikuti perangkat, tidak perlu dipilih
            'location_id' => [$device ? 'nullable' : 'required', Rule::exists('locations', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'category' => ['required', Rule::in(array_keys(config('smileit.issue_categories')))],
            'priority' => ['required', Rule::in(array_keys(self::URGENCY))],
            'title' => ['nullable', 'string', 'max:200'],
            'problem' => ['required', 'string', 'min:10', 'max:5000'],
            'attachments' => ['nullable', 'array', 'max:3'],
            'attachments.*' => ['file', 'max:'.$maxKb, 'extensions:jpg,jpeg,png,gif,webp,pdf', 'mimes:jpg,jpeg,png,gif,webp,pdf'],
        ], [
            'reporter_contact.regex' => 'No. HP/WA tidak valid. Tulis angka saja, contoh 081234567890.',
        ], [
            'reporter' => 'nama', 'reporter_department' => 'divisi/bagian', 'reporter_contact' => 'no. HP/WA',
            'location_id' => 'lokasi', 'category' => 'jenis masalah', 'priority' => 'tingkat urgensi',
            'title' => 'judul singkat', 'problem' => 'penjelasan masalah', 'attachments.*' => 'foto/lampiran',
        ]);

        // Judul boleh kosong (lapor cepat): ambil dari awal penjelasan
        $title = trim((string) ($data['title'] ?? ''));
        if ($title === '') {
            $title = \Illuminate\Support\Str::limit(trim(strtok($data['problem'], "\n")), 80);
        }

        $pin = (string) random_int(100000, 999999);
        $issue = Issue::createWithCode([
            'source' => 'tiket', 'tracking_pin' => $pin, 'reported_at' => today(), 'status' => 'open',
            'reporter' => $data['reporter'], 'reporter_department' => $data['reporter_department'] ?? null, 'reporter_contact' => $data['reporter_contact'],
            'location_id' => $device?->location_id ?? $data['location_id'], 'device_id' => $device?->id,
            'category' => $data['category'], 'priority' => $data['priority'],
            'title' => \Illuminate\Support\Str::limit($title, 200, ''), 'problem' => $data['problem'],
        ]);
        $who = $data['reporter'].(! empty($data['reporter_department']) ? ' ('.$data['reporter_department'].')' : '');
        $via = $device ? ' lewat scan QR perangkat '.$device->asset_code.' — '.$device->name : '';
        $issue->updates()->create(['note' => 'Tiket dikirim oleh '.$who.$via.'.', 'status_to' => 'open', 'is_public' => true, 'from_reporter' => true]);
        AttachmentService::storeMany($issue, $request->file('attachments'));

        // Simpan akses tiket ini di sesi agar karyawan langsung bisa melihat halaman statusnya
        $request->session()->put('ticket_access.'.$issue->code, true);

        return redirect()->route('tickets.show', $issue->code)->with('ticket_pin', $pin);
    }

    public function lookup(Request $request)
    {
        $data = $request->validate(['kode' => ['required', 'string', 'max:30'], 'pin' => ['required', 'digits:6']], [], ['kode' => 'nomor tiket', 'pin' => 'PIN']);
        $code = strtoupper(trim($data['kode']));
        $issue = Issue::where('code', $code)->where('source', 'tiket')->first();
        if (! $issue || ! hash_equals((string) $issue->tracking_pin, $data['pin'])) {
            throw ValidationException::withMessages(['kode' => 'Nomor tiket atau PIN tidak cocok.']);
        }
        $request->session()->put('ticket_access.'.$issue->code, true);

        return redirect()->route('tickets.show', $issue->code);
    }

    public function show(Request $request, string $code)
    {
        $issue = $this->authorizedTicket($request, $code);
        $issue->load(['location', 'device', 'handler', 'updates' => fn ($q) => $q->where('is_public', true)->oldest()]);

        return view('tickets.show', ['issue' => $issue, 'pin' => session('ticket_pin')]);
    }

    /** Karyawan menambah informasi/balasan pada tiketnya. */
    public function reply(Request $request, string $code)
    {
        $issue = $this->authorizedTicket($request, $code);
        abort_if(in_array($issue->status, ['closed']), 422, 'Tiket sudah ditutup.');
        $data = $request->validate(['note' => ['required', 'string', 'min:2', 'max:2000']], [], ['note' => 'pesan']);
        $issue->updates()->create(['note' => $data['note'], 'is_public' => true, 'from_reporter' => true]);
        // Bila tiket sudah selesai dan karyawan membalas (masalah muncul lagi), buka kembali
        if ($issue->status === 'resolved') {
            $issue->update(['status' => 'open']);
            $issue->updates()->create(['note' => 'Tiket dibuka kembali oleh pelapor.', 'status_from' => 'resolved', 'status_to' => 'open', 'is_public' => true, 'from_reporter' => true]);
        }
        AuditLogger::log('updated', 'Balasan pelapor tiket '.$issue->code, $issue);

        return redirect()->route('tickets.show', $issue->code)->with('success', 'Pesan terkirim ke IT Support.');
    }

    private function deviceByToken(string $token): ?Device
    {
        if (! preg_match('/^[a-z0-9]{6,20}$/', $token)) {
            return null;
        }

        return Device::with('location')->where('qr_token', $token)->first();
    }

    private function authorizedTicket(Request $request, string $code): Issue
    {
        $issue = Issue::where('code', $code)->where('source', 'tiket')->firstOrFail();
        // Petugas IT yang login boleh melihat; karyawan hanya bila sudah memasukkan PIN di sesi ini
        $allowed = $request->session()->get('ticket_access.'.$issue->code) || $request->user()?->canManage();
        if (! $allowed) {
            abort(redirect()->route('tickets.create', ['kode' => $code])->withErrors(['kode' => 'Masukkan PIN tiket untuk melihat status.']));
        }

        return $issue;
    }
}
