<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class VaultAccessLog extends Model
{
    public $timestamps = false;

    protected $fillable = ['vault_entry_id', 'user_id', 'action', 'ip_address', 'user_agent', 'created_at'];

    protected $casts = ['created_at' => 'datetime'];

    public const ACTIONS = ['reveal' => 'Lihat password', 'copy' => 'Salin password', 'reveal_notes' => 'Lihat catatan rahasia'];

    public function user()
    {
        return $this->belongsTo(User::class)->withTrashed();
    }

    public function entry()
    {
        return $this->belongsTo(VaultEntry::class, 'vault_entry_id')->withTrashed();
    }
}
