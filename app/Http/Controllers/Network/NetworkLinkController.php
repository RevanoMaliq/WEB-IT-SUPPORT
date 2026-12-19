<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\Location;
use App\Models\NetworkLink;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;

class NetworkLinkController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('can:manage', except: ['index', 'show'])];
    }

    public function index(Request $request)
    {
        $term = $request->query('q');
        $loc = $this->locationFilter($request);
        $links = NetworkLink::with(['fromLocation', 'toLocation', 'router'])
            ->when($term, fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%$term%")->orWhere('provider', 'like', "%$term%")
                ->orWhere('protocol', 'like', "%$term%")->orWhere('local_subnet', 'like', "%$term%")->orWhere('remote_subnet', 'like', "%$term%")))
            ->when($loc, fn ($q) => $q->where(fn ($w) => $w->where('from_location_id', $loc)->orWhere('to_location_id', $loc)))
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->orderBy('type')->orderBy('name')
            ->paginate($this->perPage($request))->withQueryString();

        return view('network.links.index', ['links' => $links, 'locations' => Location::options()]);
    }

    public function show(NetworkLink $link)
    {
        return view('network.links.show', ['link' => $link->load(['fromLocation', 'toLocation', 'router'])]);
    }

    public function create()
    {
        return view('network.links.form', ['link' => new NetworkLink(['type' => 'vpn', 'status' => 'aktif'])] + $this->formData());
    }

    public function store(Request $request)
    {
        $link = NetworkLink::create($this->validated($request));

        return redirect()->route('network.links.show', $link)->with('success', 'Koneksi berhasil ditambahkan.');
    }

    public function edit(NetworkLink $link)
    {
        return view('network.links.form', ['link' => $link] + $this->formData());
    }

    public function update(Request $request, NetworkLink $link)
    {
        $link->update($this->validated($request));

        return redirect()->route('network.links.show', $link)->with('success', 'Koneksi berhasil diperbarui.');
    }

    public function destroy(NetworkLink $link)
    {
        $link->delete();

        return redirect()->route('network.links.index')->with('success', 'Koneksi dipindahkan ke Sampah.');
    }

    private function formData(): array
    {
        return ['locations' => Location::options(), 'devices' => Device::options()];
    }

    private function validated(Request $request): array
    {
        return $request->validate([
            'name' => ['required', 'string', 'max:150'],
            'type' => ['required', Rule::in(array_keys(config('smileit.link_types')))],
            'from_location_id' => ['required', 'exists:locations,id'],
            'to_location_id' => ['nullable', 'exists:locations,id'],
            'router_device_id' => ['nullable', 'exists:devices,id'],
            'provider' => ['nullable', 'string', 'max:100'],
            'protocol' => ['nullable', 'string', 'max:50'],
            'endpoint' => ['nullable', 'string', 'max:150'],
            'local_subnet' => ['nullable', 'string', 'max:100'],
            'remote_subnet' => ['nullable', 'string', 'max:100'],
            'tunnel_ip' => ['nullable', 'string', 'max:100'],
            'bandwidth' => ['nullable', 'string', 'max:50'],
            'circuit_id' => ['nullable', 'string', 'max:100'],
            'status' => ['required', Rule::in(array_keys(config('smileit.link_statuses')))],
            'notes' => ['nullable', 'string', 'max:5000'],
        ], [], ['from_location_id' => 'lokasi asal', 'name' => 'nama koneksi']);
    }
}
