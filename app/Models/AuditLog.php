<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class AuditLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['user_id', 'event', 'auditable_type', 'auditable_id', 'label', 'old_values', 'new_values', 'ip_address', 'user_agent', 'url', 'created_at'];

    protected $casts = ['old_values' => 'array', 'new_values' => 'array', 'created_at' => 'datetime'];

    public const EVENTS = [
        'created' => 'Dibuat', 'updated' => 'Diubah', 'deleted' => 'Dihapus', 'restored' => 'Dipulihkan',
        'force_deleted' => 'Dihapus Permanen', 'login' => 'Login', 'logout' => 'Logout', 'login_failed' => 'Login Gagal',
        'vault_unlock' => 'Buka Vault', 'vault_unlock_failed' => 'Gagal Buka Vault', 'vault_reveal' => 'Lihat Password',
        'export' => 'Export Laporan', 'password_changed' => 'Ganti Password',
    ];

    public const MODULES = [
        'App\Models\Device' => 'Inventaris', 'App\Models\DeviceHistory' => 'Riwayat Perangkat', 'App\Models\Issue' => 'Permasalahan',
        'App\Models\IpAddress' => 'IP Address', 'App\Models\NetworkLink' => 'Koneksi/VPN', 'App\Models\NetworkDocument' => 'Dok. Jaringan',
        'App\Models\VaultEntry' => 'Password Vault', 'App\Models\Maintenance' => 'Maintenance', 'App\Models\KbArticle' => 'Knowledge Base',
        'App\Models\Activity' => 'Aktivitas', 'App\Models\Location' => 'Lokasi', 'App\Models\DeviceCategory' => 'Kategori Perangkat',
        'App\Models\KbCategory' => 'Kategori KB', 'App\Models\User' => 'Pengguna', 'App\Models\Attachment' => 'Lampiran',
    ];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function eventLabel(): string
    {
        return self::EVENTS[$this->event] ?? $this->event;
    }

    public function moduleLabel(): string
    {
        return self::MODULES[$this->auditable_type] ?? ($this->auditable_type ? class_basename($this->auditable_type) : 'Sistem');
    }
}
