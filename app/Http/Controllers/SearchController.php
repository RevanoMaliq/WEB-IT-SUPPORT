<?php

namespace App\Http\Controllers;

use App\Models\Device;
use App\Models\IpAddress;
use App\Models\Issue;
use App\Models\KbArticle;
use Illuminate\Http\Request;

/** Pencarian global lintas modul. */
class SearchController extends Controller
{
    public function __invoke(Request $request)
    {
        $q = trim((string) $request->query('q'));
        $results = null;
        if (mb_strlen($q) >= 2) {
            $like = '%'.$q.'%';
            $results = [
                'devices' => Device::search($q)->with('location')->limit(10)->get(),
                'issues' => Issue::search($q)->with('location')->latest('reported_at')->limit(10)->get(),
                'kb' => KbArticle::visibleTo($request->user())->search($q)->limit(10)->get(),
                'ips' => IpAddress::with('location')->where(fn ($w) => $w->where('ip_address', 'like', $like)->orWhere('hostname', 'like', $like)->orWhere('mac_address', 'like', $like)->orWhere('description', 'like', $like))->limit(10)->get(),
            ];
        }

        return view('search', compact('q', 'results'));
    }
}
