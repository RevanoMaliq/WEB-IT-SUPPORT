<?php

namespace App\Services;

use App\Models\Activity;
use App\Models\Issue;
use App\Models\Location;
use App\Models\Maintenance;
use Illuminate\Support\Carbon;

/** Menyusun data laporan periodik (aktivitas, permasalahan, maintenance). Tidak memuat data vault. */
class ReportService
{
    public function build(Carbon $from, Carbon $to, ?int $locationId = null, ?int $userId = null): array
    {
        $loc = fn ($q) => $q->when($locationId, fn ($q) => $q->where('location_id', $locationId));

        $activities = $loc(Activity::with(['user', 'location', 'issue']))
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->whereBetween('date', [$from->toDateString(), $to->toDateString()])
            ->orderBy('date')->orderBy('start_time')->get();

        $issues = $loc(Issue::with(['location', 'device', 'handler']))
            ->when($userId, fn ($q) => $q->where('handled_by', $userId))
            ->where(fn ($q) => $q->whereBetween('reported_at', [$from->toDateString(), $to->toDateString()])
                ->orWhereBetween('resolved_at', [$from->copy()->startOfDay(), $to->copy()->endOfDay()]))
            ->orderBy('reported_at')->get();

        $maintenances = $loc(Maintenance::with(['location', 'device', 'technician']))
            ->when($userId, fn ($q) => $q->where('technician_id', $userId))
            ->where(fn ($q) => $q->whereBetween('scheduled_date', [$from->toDateString(), $to->toDateString()])
                ->orWhereBetween('performed_date', [$from->toDateString(), $to->toDateString()]))
            ->orderBy('scheduled_date')->get();

        $followUps = $loc(Activity::with(['user', 'location']))->where('status', 'berlanjut')
            ->when($userId, fn ($q) => $q->where('user_id', $userId))
            ->whereDate('date', '<=', $to->toDateString())->latest('date')->get();

        return [
            'from' => $from, 'to' => $to,
            'location' => $locationId ? Location::find($locationId) : null,
            'activities' => $activities,
            'issues' => $issues,
            'maintenances' => $maintenances,
            'followUps' => $followUps,
            'summary' => [
                'activities' => $activities->count(),
                'activity_minutes' => $activities->sum(fn ($a) => $a->durationMinutes() ?? 0),
                'issues_new' => $issues->filter(fn ($i) => $i->reported_at->between($from, $to->copy()->endOfDay()))->count(),
                'issues_resolved' => $issues->whereIn('status', ['resolved', 'closed'])->count(),
                'issues_open' => $issues->whereIn('status', Issue::ACTIVE_STATUSES)->count(),
                'maint_done' => $maintenances->where('status', 'selesai')->count(),
                'maint_planned' => $maintenances->where('status', 'dijadwalkan')->count(),
                'maint_cost' => (float) $maintenances->where('status', 'selesai')->sum('cost'),
                'follow_ups' => $followUps->count(),
            ],
            'byCategory' => $activities->groupBy('category')->map->count()->sortDesc(),
            'byUser' => $activities->groupBy(fn ($a) => $a->user?->name ?? '-')->map->count()->sortDesc(),
            'issuesByCategory' => $issues->groupBy('category')->map->count()->sortDesc(),
        ];
    }
}
