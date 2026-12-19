<?php

namespace App\Http\Controllers\Network;

use App\Http\Controllers\Controller;
use App\Models\Device;
use App\Models\IpAddress;
use App\Models\Location;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\Rule;

class IpAddressController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('can:manage', except: ['index'])];
    }

    public function index(Request $request)
    {
        $term = $request->query('q');
        $ips = IpAddress::with(['location', 'device'])
            ->when($term, fn ($q) => $q->where(fn ($w) => $w->where('ip_address', 'like', "%$term%")->orWhere('hostname', 'like', "%$term%")
                ->orWhere('mac_address', 'like', "%$term%")->orWhere('description', 'like', "%$term%")->orWhere('vlan', 'like', "%$term%")))
            ->when($this->locationFilter($request), fn ($q, $l) => $q->where('location_id', $l))
            ->when($request->query('type'), fn ($q, $t) => $q->where('type', $t))
            ->orderBy('location_id')
            // INET_ATON hanya ada di MySQL/MariaDB; di SQLite (demo online) urutkan panjang lalu teks agar .2 sebelum .10
            ->when(in_array(DB::getDriverName(), ['mysql', 'mariadb']),
                fn ($q) => $q->orderByRaw('INET_ATON(ip_address) IS NULL, INET_ATON(ip_address)'),
                fn ($q) => $q->orderByRaw('LENGTH(ip_address), ip_address'))
            ->orderBy('ip_address')
            ->paginate($this->perPage($request))->withQueryString();

        return view('network.ips.index', ['ips' => $ips, 'locations' => Location::options()]);
    }

    public function create(Request $request)
    {
        return view('network.ips.form', ['ip' => new IpAddress(['type' => 'static', 'location_id' => $request->query('location')])] + $this->formData());
    }

    public function store(Request $request)
    {
        IpAddress::create($this->validated($request));

        return redirect()->route('network.ips.index')->with('success', 'IP address berhasil ditambahkan.');
    }

    public function edit(IpAddress $ip)
    {
        return view('network.ips.form', ['ip' => $ip] + $this->formData());
    }

    public function update(Request $request, IpAddress $ip)
    {
        $ip->update($this->validated($request, $ip));

        return redirect()->route('network.ips.index')->with('success', 'IP address berhasil diperbarui.');
    }

    public function destroy(IpAddress $ip)
    {
        $ip->delete();

        return redirect()->route('network.ips.index')->with('success', 'IP address dipindahkan ke Sampah.');
    }

    private function formData(): array
    {
        return ['locations' => Location::options(), 'devices' => Device::options()];
    }

    private function validated(Request $request, ?IpAddress $ip = null): array
    {
        $data = $request->validate([
            'location_id' => ['required', 'exists:locations,id'],
            'device_id' => ['nullable', 'exists:devices,id'],
            'ip_address' => ['required', 'ip', Rule::unique('ip_addresses')->where(fn ($q) => $q->where('location_id', $request->input('location_id'))->whereNull('deleted_at'))->ignore($ip?->id)],
            'subnet' => ['nullable', 'string', 'max:45'],
            'gateway' => ['nullable', 'ip'],
            'dns' => ['nullable', 'string', 'max:100'],
            'vlan' => ['nullable', 'string', 'max:30'],
            'mac_address' => ['nullable', 'mac_address'],
            'hostname' => ['nullable', 'string', 'max:150'],
            'type' => ['required', Rule::in(array_keys(config('smileit.ip_types')))],
            'description' => ['nullable', 'string', 'max:255'],
        ], ['ip_address.unique' => 'IP address ini sudah tercatat di lokasi yang sama.'], ['location_id' => 'lokasi']);
        if (! empty($data['mac_address'])) {
            $data['mac_address'] = strtoupper(str_replace('-', ':', $data['mac_address']));
        }

        return $data;
    }
}
