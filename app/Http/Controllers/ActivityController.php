<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Device;
use App\Models\Issue;
use App\Models\Location;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;

class ActivityController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('can:manage', except: ['index'])];
    }

    public function index(Request $request)
    {
        $from = $this->dateFilter($request, 'from') ?? today()->startOfMonth()->toDateString();
        $to = $this->dateFilter($request, 'to') ?? today()->toDateString();
        $activities = Activity::with(['user', 'location', 'issue'])
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('title', 'like', "%$t%")->orWhere('description', 'like', "%$t%")->orWhere('follow_up', 'like', "%$t%")))
            ->when($this->locationFilter($request), fn ($q, $l) => $q->where('location_id', $l))
            ->when($request->query('user'), fn ($q, $u) => $q->where('user_id', $u))
            ->when($request->query('category'), fn ($q, $c) => $q->where('category', $c))
            ->when($request->query('status'), fn ($q, $s) => $q->where('status', $s))
            ->whereDate('date', '>=', $from)->whereDate('date', '<=', $to)
            ->latest('date')->orderByDesc('start_time')->latest('id')
            ->paginate($this->perPage($request))->withQueryString();

        return view('activities.index', [
            'activities' => $activities, 'from' => $from, 'to' => $to,
            'locations' => Location::options(),
            'users' => User::where('role', '!=', 'management')->orderBy('name')->pluck('name', 'id'),
        ]);
    }

    public function create(Request $request)
    {
        $issue = $request->query('issue') ? Issue::find($request->query('issue')) : null;

        return view('activities.form', ['activity' => new Activity([
            'date' => today(), 'user_id' => auth()->id(), 'status' => 'selesai', 'category' => $issue ? 'troubleshooting' : 'support',
            'issue_id' => $issue?->id, 'location_id' => $issue?->location_id, 'device_id' => $issue?->device_id,
            'title' => $issue ? 'Penanganan '.$issue->code.': '.$issue->title : null,
        ])] + $this->formData());
    }

    public function store(Request $request)
    {
        Activity::create($this->validated($request));

        return redirect()->route('activities.index')->with('success', 'Aktivitas berhasil dicatat.');
    }

    public function edit(Activity $activity)
    {
        $this->authorizeOwner($activity);
        return view('activities.form', ['activity' => $activity] + $this->formData());
    }

    public function update(Request $request, Activity $activity)
    {
        $this->authorizeOwner($activity);
        $activity->update($this->validated($request));

        return redirect()->route('activities.index')->with('success', 'Aktivitas diperbarui.');
    }

    public function destroy(Activity $activity)
    {
        $this->authorizeOwner($activity);
        $activity->delete();

        return redirect()->route('activities.index')->with('success', 'Aktivitas dipindahkan ke Sampah.');
    }

    /** Staff hanya boleh mengubah catatan miliknya sendiri. */
    private function authorizeOwner(Activity $activity): void
    {
        abort_unless(auth()->user()->isAdmin() || $activity->user_id === auth()->id(), 403, 'Anda hanya dapat mengubah catatan aktivitas milik sendiri.');
    }

    private function formData(): array
    {
        return [
            'locations' => Location::options(), 'devices' => Device::options(),
            'issues' => Issue::latest('reported_at')->limit(300)->get(['id', 'code', 'title'])->mapWithKeys(fn ($i) => [$i->id => $i->code.' — '.str($i->title)->limit(60)]),
            'users' => User::active()->where('role', '!=', 'management')->orderBy('name')->pluck('name', 'id'),
        ];
    }

    private function validated(Request $request): array
    {
        $data = $request->validate([
            'date' => ['required', 'date', 'before_or_equal:'.today()->addDay()->toDateString()],
            'user_id' => ['required', Rule::exists('users', 'id')],
            'location_id' => ['nullable', 'exists:locations,id'],
            'category' => ['required', Rule::in(array_keys(config('smileit.activity_categories')))],
            'title' => ['required', 'string', 'max:200'],
            'description' => ['nullable', 'string', 'max:5000'],
            'start_time' => ['nullable', 'date_format:H:i'],
            'end_time' => ['nullable', 'date_format:H:i', 'after_or_equal:start_time'],
            'status' => ['required', Rule::in(array_keys(config('smileit.activity_statuses')))],
            'follow_up' => ['nullable', 'string', 'max:2000', Rule::requiredIf($request->input('status') === 'berlanjut')],
            'issue_id' => ['nullable', 'exists:issues,id'],
            'device_id' => ['nullable', 'exists:devices,id'],
        ], [], ['date' => 'tanggal', 'user_id' => 'petugas', 'title' => 'judul pekerjaan', 'follow_up' => 'tindak lanjut', 'end_time' => 'jam selesai', 'start_time' => 'jam mulai']);
        // Staff hanya mencatat aktivitas atas namanya sendiri; Admin boleh untuk siapa pun
        if (! $request->user()->isAdmin()) {
            $data['user_id'] = $request->user()->id;
        }

        return $data;
    }
}
