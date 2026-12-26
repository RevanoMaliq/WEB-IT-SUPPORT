<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\Issue;
use App\Models\Location;
use App\Models\User;
use App\Services\AttachmentService;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;

class IssueController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('can:manage', except: ['index', 'show'])];
    }

    public function index(Request $request)
    {
        $status = $request->query('status', 'aktif');
        $issues = Issue::with(['location', 'device', 'handler'])
            ->search($request->query('q'))
            ->when($this->locationFilter($request), fn ($q, $l) => $q->where('location_id', $l))
            ->when($status === 'aktif', fn ($q) => $q->active())
            ->when($status === 'tiket', fn ($q) => $q->where('source', 'tiket')->active())
            ->when($status && ! in_array($status, ['aktif', 'semua', 'tiket']), fn ($q) => $q->where('status', $status))
            ->when($request->query('priority'), fn ($q, $p) => $q->where('priority', $p))
            ->when($request->query('category'), fn ($q, $c) => $q->where('category', $c))
            ->when($request->query('device'), fn ($q, $d) => $q->where('device_id', $d))
            ->when($this->dateFilter($request, 'from'), fn ($q, $d) => $q->whereDate('reported_at', '>=', $d))
            ->when($this->dateFilter($request, 'to'), fn ($q, $d) => $q->whereDate('reported_at', '<=', $d))
            ->latest('reported_at')->latest('id')
            ->paginate($this->perPage($request))->withQueryString();

        return view('issues.index', ['issues' => $issues, 'status' => $status, 'locations' => Location::options(), 'ticketCount' => Issue::where('source', 'tiket')->active()->count()]);
    }

    public function create(Request $request)
    {
        $device = $request->query('device') ? Device::find($request->query('device')) : null;

        return view('issues.form', ['issue' => new Issue([
            'reported_at' => today(), 'status' => 'open', 'priority' => 'sedang', 'category' => 'lainnya',
            'handled_by' => auth()->id(), 'device_id' => $device?->id, 'location_id' => $device?->location_id,
        ])] + $this->formData());
    }

    public function store(Request $request)
    {
        $issue = Issue::createWithCode($this->validated($request) + ['source' => 'internal']);
        $issue->updates()->create(['user_id' => auth()->id(), 'status_to' => $issue->status, 'note' => 'Permasalahan dicatat.']);
        AttachmentService::storeMany($issue, $request->file('attachments'));

        return redirect()->route('issues.show', $issue)->with('success', 'Permasalahan '.$issue->code.' berhasil dicatat.');
    }

    public function show(Issue $issue)
    {
        $issue->load(['location', 'device.category', 'handler', 'updates.user', 'attachments.uploader', 'creator', 'editor']);
        $similar = Issue::where('id', '!=', $issue->id)->whereNotNull('solution')
            ->where(fn ($q) => $q->where('category', $issue->category)->when($issue->device_id, fn ($q) => $q->orWhere('device_id', $issue->device_id)))
            ->latest('reported_at')->limit(5)->get();

        return view('issues.show', compact('issue', 'similar'));
    }

    public function edit(Issue $issue)
    {
        return view('issues.form', ['issue' => $issue] + $this->formData());
    }

    public function update(Request $request, Issue $issue)
    {
        $oldStatus = $issue->status;
        $issue->update($this->validated($request));
        if ($oldStatus !== $issue->status) {
            $issue->updates()->create(['user_id' => auth()->id(), 'status_from' => $oldStatus, 'status_to' => $issue->status, 'note' => 'Status diperbarui oleh IT Support.', 'is_public' => $issue->isTicket()]);
        }
        AttachmentService::storeMany($issue, $request->file('attachments'));

        return redirect()->route('issues.show', $issue)->with('success', 'Permasalahan berhasil diperbarui.');
    }

    public function destroy(Issue $issue)
    {
        $issue->delete();

        return redirect()->route('issues.index')->with('success', 'Permasalahan '.$issue->code.' dipindahkan ke Sampah.');
    }

    /** Catatan progres penanganan (timeline). */
    public function storeUpdate(Request $request, Issue $issue)
    {
        $data = $request->validate([
            'note' => ['required', 'string', 'max:3000'],
            'status' => ['nullable', Rule::in(array_keys(config('smileit.issue_statuses')))],
            'is_public' => ['nullable', 'boolean'],
        ]);
        if (in_array($data['status'] ?? null, ['resolved', 'closed']) && ! $issue->solution) {
            return back()->withInput()->withErrors(['note' => 'Isi dulu kolom Solusi (menu Edit) sebelum menandai Selesai/Ditutup, agar solusinya bisa dipakai ulang.']);
        }
        $old = $issue->status;
        if (! empty($data['status']) && $data['status'] !== $old) {
            $issue->update(['status' => $data['status']]);
        }
        $issue->updates()->create([
            'user_id' => auth()->id(), 'note' => $data['note'], 'is_public' => $issue->isTicket() && $request->boolean('is_public'),
            'status_from' => $old !== $issue->status ? $old : null, 'status_to' => $old !== $issue->status ? $issue->status : null,
        ]);

        return redirect()->to(route('issues.show', $issue).'#timeline')->with('success', 'Catatan penanganan ditambahkan.');
    }

    private function formData(): array
    {
        return [
            'locations' => Location::options(),
            'devices' => Device::options(),
            'users' => User::active()->where('role', '!=', 'management')->orderBy('name')->pluck('name', 'id'),
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'reported_at' => ['required', 'date'],
            'location_id' => ['required', 'exists:locations,id'],
            'device_id' => ['nullable', 'exists:devices,id'],
            'category' => ['required', Rule::in(array_keys(config('smileit.issue_categories')))],
            'reporter' => ['nullable', 'string', 'max:100'],
            'reporter_department' => ['nullable', 'string', 'max:100'],
            'reporter_contact' => ['nullable', 'string', 'max:100'],
            'title' => ['required', 'string', 'max:200'],
            'problem' => ['required', 'string', 'max:10000'],
            'cause' => ['nullable', 'string', 'max:10000'],
            'troubleshooting' => ['nullable', 'string', 'max:10000'],
            'solution' => ['nullable', 'string', 'max:10000', Rule::requiredIf(in_array($request->input('status'), ['resolved', 'closed']))],
            'priority' => ['required', Rule::in(array_keys(config('smileit.issue_priorities')))],
            'status' => ['required', Rule::in(array_keys(config('smileit.issue_statuses')))],
            'handled_by' => ['nullable', 'exists:users,id'],
        ] + AttachmentService::rules(), [], [
            'reported_at' => 'tanggal', 'location_id' => 'lokasi', 'title' => 'judul', 'problem' => 'permasalahan', 'solution' => 'solusi',
        ]);
        unset($data['attachments']);

        return $data;
    }
}
