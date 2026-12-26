<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\AuditLog;
use App\Models\User;
use Illuminate\Http\Request;

class AuditLogController extends Controller
{
    public function index(Request $request)
    {
        $logs = AuditLog::with('user')
            ->when($request->query('q'), fn ($q, $t) => $q->where('label', 'like', "%$t%"))
            ->when($request->query('user'), fn ($q, $u) => $q->where('user_id', $u))
            ->when($request->query('event'), fn ($q, $e) => $q->where('event', $e))
            ->when($request->query('module'), fn ($q, $m) => $q->where('auditable_type', $m))
            ->when($this->dateFilter($request, 'from'), fn ($q, $d) => $q->whereDate('created_at', '>=', $d))
            ->when($this->dateFilter($request, 'to'), fn ($q, $d) => $q->whereDate('created_at', '<=', $d))
            ->latest('created_at')->latest('id')->paginate(50)->withQueryString();

        return view('settings.audit.index', ['logs' => $logs, 'users' => User::withTrashed()->orderBy('name')->pluck('name', 'id')]);
    }

    public function show(AuditLog $log)
    {
        return view('settings.audit.show', ['log' => $log->load('user')]);
    }
}
