<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models\DeviceCategory;
use Illuminate\Http\Request;
use Illuminate\Routing\Controllers\HasMiddleware;
use Illuminate\Routing\Controllers\Middleware;
use Illuminate\Validation\Rule;

class DeviceCategoryController extends Controller implements HasMiddleware
{
    public static function middleware(): array
    {
        return [new Middleware('can:admin', except: ['index'])];
    }

    public function index()
    {
        return view('settings.device-categories.index', ['categories' => DeviceCategory::withCount('devices')->orderBy('name')->get()]);
    }

    public function create()
    {
        return view('settings.device-categories.form', ['category' => new DeviceCategory]);
    }

    public function store(Request $request)
    {
        DeviceCategory::create($this->validated($request));

        return redirect()->route('settings.device-categories.index')->with('success', 'Kategori ditambahkan.');
    }

    public function edit(DeviceCategory $category)
    {
        return view('settings.device-categories.form', compact('category'));
    }

    public function update(Request $request, DeviceCategory $category)
    {
        $category->update($this->validated($request, $category));

        return redirect()->route('settings.device-categories.index')->with('success', 'Kategori diperbarui.');
    }

    public function destroy(DeviceCategory $category)
    {
        if ($category->devices()->exists()) {
            return back()->with('error', 'Kategori masih dipakai oleh perangkat.');
        }
        $category->delete();

        return redirect()->route('settings.device-categories.index')->with('success', 'Kategori dipindahkan ke Sampah.');
    }

    private function validated(Request $request, ?DeviceCategory $c = null): array
    {
        $data = $request->validate([
            'code' => ['required', 'alpha_dash', 'max:20', Rule::unique('device_categories')->ignore($c?->id)],
            'name' => ['required', 'string', 'max:100'],
            'description' => ['nullable', 'string', 'max:1000'],
        ], [], ['code' => 'kode', 'name' => 'nama kategori']);
        $data['code'] = strtoupper($data['code']);

        return $data;
    }
}
