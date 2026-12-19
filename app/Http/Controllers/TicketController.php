<?php

namespace App\Http\Controllers;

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
        return view('tickets.create', ['locations' => Location::active()->orderBy('type')->orderBy('name')->pluck('name', 'id')]);
    }

    public function store(Request $request)
    {
        // Honeypot anti-spam: field tersembunyi harus kosong
        if ($request->filled('website')) {
            abort(422);
        }

        $maxKb = min(5120, upload_limit_kb());
        $data = $request->validate([
            'reporter' => ['required', 'string', 'max:100'],
            'reporter_department' => ['required', 'string', 'max:100'],
            'reporter_contact' => ['nullable', 'string', 'max:100'],
            'location_id' => ['required', Rule::exists('locations', 'id')->where('is_active', true)->whereNull('deleted_at')],
            'category' => ['required', Rule::in(array_keys(config('smileit.issue_categories')))],
            'priority' => ['required', Rule::in(array_keys(self::URGENCY))],
            'title' => ['required', 'string', 'min:5', 'max:200'],
            'problem' => ['required', 'string', 'min:10', 'max:5000'],
            'attachments' => ['nullable', 'array', 'max:3'],
            'attachments.*' => ['file', 'max:'.$maxKb, 'extensions:jpg,jpeg,png,gif,webp,pdf', 'mimes:jpg,jpeg,png,gif,webp,pdf'],
        ], [], [
            'reporter' => 'nama', 'reporter_department' => 'divisi/bagian', 'reporter_contact' => 'no. HP/ekstensi',
            'location_id' => 'lokasi', 'category' => 'jenis masalah', 'priority' => 'tingkat urgensi',
            'title' => 'judul singkat', 'problem' => 'penjelasan masalah', 'attachments.*' => 'foto/lampiran',
        ]);

        $pin = (string) random_int(100000, 999999);
        $issue = Issue::createWithCode([
            'source' => 'tiket', 'tracking_pin' => $pin, 'reported_at' => today(), 'status' => 'open',
            'reporter' => $data['reporter'], 'reporter_department' => $data['reporter_department'], 'reporter_contact' => $data['reporter_contact'] ?? null,
            'location_id' => $data['location_id'], 'category' => $data['category'], 'priority' => $data['priority'],
            'title' => $data['title'], 'problem' => $data['problem'],
        ]);
        $issue->updates()->create(['note' => 'Tiket dikirim oleh '.$data['reporter'].' ('.$data['reporter_department'].').', 'status_to' => 'open', 'is_public' => true, 'from_reporter' => true]);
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
        $issue->load(['location', 'handler', 'updates' => fn ($q) => $q->where('is_public', true)->oldest()]);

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
