<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;

class LocationController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('can:admin', except: ['index'])];
    }

    public function index(Request $request)
    {
        $locations = Location::with('parent')->withCount('devices')
            ->when($request->query('q'), fn ($q, $t) => $q->where(fn ($w) => $w->where('name', 'like', "%$t%")->orWhere('code', 'like', "%$t%")))
            ->orderBy('type')->orderBy('name')->paginate(50)->withQueryString();

        return view('settings.locations.index', compact('locations'));
    }

    public function create()
    {
        return view('settings.locations.form', ['location' => new Location(['type' => 'kantor_utama', 'is_active' => true]), 'parents' => Location::where('type', 'kantor_utama')->pluck('name', 'id')]);
    }

    public function store(Request $request)
    {
        Location::create($this->validated($request));

        return redirect()->route('settings.locations.index')->with('success', 'Lokasi ditambahkan.');
    }

    public function edit(Location $location)
    {
        return view('settings.locations.form', ['location' => $location, 'parents' => Location::where('type', 'kantor_utama')->where('id', '!=', $location->id)->pluck('name', 'id')]);
    }

    public function update(Request $request, Location $location)
    {
        $location->update($this->validated($request, $location));

        return redirect()->route('settings.locations.index')->with('success', 'Lokasi diperbarui.');
    }

    public function destroy(Location $location)
    {
        if ($location->devices()->exists()) {
            return back()->with('error', 'Lokasi masih memiliki perangkat. Pindahkan perangkat atau nonaktifkan lokasi.');
        }
        $location->delete();

        return redirect()->route('settings.locations.index')->with('success', 'Lokasi dipindahkan ke Sampah.');
    }

    private function validated(Request $request, ?Location $location = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'alpha_dash', 'max:20', Rule::unique('locations')->ignore($location?->id)],
            'name' => ['required', 'string', 'max:100'],
            'type' => ['required', Rule::in(array_keys(config('smileit.location_types')))],
            'parent_id' => ['nullable', 'exists:locations,id'],
            'address' => ['nullable', 'string', 'max:1000'],
            'pic' => ['nullable', 'string', 'max:100'],
            'phone' => ['nullable', 'string', 'max:30'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ], [], ['code' => 'kode', 'name' => 'nama lokasi']);
        $data['code'] = strtoupper($data['code']);
        $data['is_active'] = $request->boolean('is_active');

        return $data;
    }
}
