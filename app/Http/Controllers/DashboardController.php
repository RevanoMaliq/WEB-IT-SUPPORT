<?php

namespace App\Http\Controllers;

use App\Models\Activity;
use App\Models\Device;
use App\Models\DeviceCategory;
use App\Models\Issue;
use App\Models\Location;
use App\Models\Maintenance;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __invoke(Request $request)
    {
        $loc = $this->locationFilter($request);
        $byLoc = fn ($q) => $q->when($loc, fn ($q) => $q->where('location_id', $loc));

        $devices = $byLoc(Device::query());
        $stats = [
            'devices' => (clone $devices)->count(),
            'devices_problem' => (clone $devices)->whereIn('condition', ['rusak', 'dalam_perbaikan', 'perlu_perhatian'])->count(),
            'issues_active' => $byLoc(Issue::active())->count(),
            'issues_critical' => $byLoc(Issue::active())->whereIn('priority', ['tinggi', 'kritis'])->count(),
            'issues_resolved_month' => $byLoc(Issue::query())->whereIn('status', ['resolved', 'closed'])->where('resolved_at', '>=', now()->startOfMonth())->count(),
            'maint_due' => $byLoc(Maintenance::where('status', 'dijadwalkan'))->whereBetween('scheduled_date', [today(), today()->addDays(14)])->count(),
            'maint_overdue' => $byLoc(Maintenance::where('status', 'dijadwalkan'))->where('scheduled_date', '<', today())->count(),
            'tickets_new' => $byLoc(Issue::newTickets())->count(),
            'activities_today' => $byLoc(Activity::query())->whereDate('date', today())->count(),
        ];

        $conditions = (clone $devices)->selectRaw('`condition` as cond, count(*) as total')->groupBy('cond')->pluck('total', 'cond');
        $byCategory = DeviceCategory::withCount(['devices' => fn ($q) => $q->when($loc, fn ($q) => $q->where('location_id', $loc))])
            ->orderByDesc('devices_count')->get()->where('devices_count', '>', 0);
        $issuesPerLocation = Issue::active()->selectRaw('location_id, count(*) as total')->groupBy('location_id')->pluck('total', 'location_id');

        // Masalah aktif dikelompokkan menurut status; yang paling mendesak di atas
        $issuesByStatus = collect(Issue::ACTIVE_STATUSES)->mapWithKeys(fn ($status) => [$status => [
            'total' => $byLoc(Issue::where('status', $status))->count(),
            'items' => $byLoc(Issue::where('status', $status))->with(['location', 'device'])
                ->orderByRaw("CASE priority WHEN 'kritis' THEN 1 WHEN 'tinggi' THEN 2 WHEN 'sedang' THEN 3 ELSE 4 END")
                ->latest('reported_at')->limit(5)->get(),
        ]]);

        // Peta perangkat: satu kotak per perangkat, yang bermasalah lebih dulu
        $mapDevices = Device::with('category:id,name')
            ->withCount(['issues as active_issues_count' => fn ($q) => $q->active()])
            ->orderByRaw("CASE `condition` WHEN 'rusak' THEN 1 WHEN 'dalam_perbaikan' THEN 2 WHEN 'perlu_perhatian' THEN 3 ELSE 4 END")
            ->orderBy('asset_code')
            ->get(['id', 'asset_code', 'name', 'category_id', 'location_id', 'room', 'assigned_to', 'condition'])
            ->groupBy('location_id');

        return view('dashboard', [
            'stats' => $stats,
            'conditions' => $conditions,
            'byCategory' => $byCategory,
            'locations' => Location::active()->orderBy('type')->orderBy('name')->get(),
            'issuesPerLocation' => $issuesPerLocation,
            'issuesByStatus' => $issuesByStatus,
            'mapDevices' => $mapDevices,
            'upcomingMaint' => $byLoc(Maintenance::where('status', 'dijadwalkan'))->with(['location', 'device'])->where('scheduled_date', '<=', today()->addDays(30))->orderBy('scheduled_date')->limit(6)->get(),
            'recentActivities' => $byLoc(Activity::query())->with(['user', 'location'])->latest('date')->latest('id')->limit(8)->get(),
            'selectedLocation' => $loc,
        ]);
    }
}
