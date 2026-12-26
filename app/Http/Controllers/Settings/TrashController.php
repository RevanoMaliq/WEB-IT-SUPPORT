<?php

namespace App\Http\Controllers\Settings;

use App\Http\Controllers\Controller;
use App\Models;
use Illuminate\Http\Request;

/** Data yang dihapus (soft delete) dan pemulihannya. Khusus Administrator IT. */
class TrashController extends Controller
{
    public const TYPES = [
        'perangkat' => [Models\Device::class, 'Inventaris', 'asset_code'],
        'permasalahan' => [Models\Issue::class, 'Permasalahan', 'code'],
        'ip' => [Models\IpAddress::class, 'IP Address', 'ip_address'],
        'koneksi' => [Models\NetworkLink::class, 'Koneksi / VPN', 'name'],
        'dokumen-jaringan' => [Models\NetworkDocument::class, 'Dokumen Jaringan', 'title'],
        'vault' => [Models\VaultEntry::class, 'Password Vault', 'name'],
        'maintenance' => [Models\Maintenance::class, 'Maintenance', 'title'],
        'kb' => [Models\KbArticle::class, 'Knowledge Base', 'title'],
        'aktivitas' => [Models\Activity::class, 'Aktivitas', 'title'],
        'lampiran' => [Models\Attachment::class, 'Lampiran', 'original_name'],
        'lokasi' => [Models\Location::class, 'Lokasi', 'name'],
        'kategori-perangkat' => [Models\DeviceCategory::class, 'Kategori Perangkat', 'name'],
        'kategori-kb' => [Models\KbCategory::class, 'Kategori KB', 'name'],
        'pengguna' => [Models\User::class, 'Pengguna', 'name'],
    ];

    public function index(Request $request)
    {
        $type = array_key_exists($request->query('type'), self::TYPES) ? $request->query('type') : 'perangkat';
        [$class, , $labelCol] = self::TYPES[$type];
        $items = $class::onlyTrashed()->latest('deleted_at')->paginate(50)->withQueryString();
        $counts = collect(self::TYPES)->map(fn ($t) => $t[0]::onlyTrashed()->count());

        return view('settings.trash.index', ['items' => $items, 'type' => $type, 'labelCol' => $labelCol, 'counts' => $counts]);
    }

    public function restore(string $type, int $id)
    {
        abort_unless(array_key_exists($type, self::TYPES), 404);
        $model = self::TYPES[$type][0]::onlyTrashed()->findOrFail($id);
        if ($model instanceof Models\IpAddress && Models\IpAddress::where('location_id', $model->location_id)->where('ip_address', $model->ip_address)->exists()) {
            return back()->with('error', 'IP '.$model->ip_address.' sudah dicatat lagi di lokasi yang sama. Hapus atau ubah data yang aktif dulu.');
        }
        $model->restore();
        if ($model instanceof Models\User) {
            $model->update(['is_active' => true]);
        }

        return back()->with('success', 'Data berhasil dipulihkan.');
    }
}
