<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class IpAddress extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['location_id', 'device_id', 'ip_address', 'subnet', 'gateway', 'dns', 'vlan', 'mac_address', 'hostname', 'type', 'description'];

    public function location()
    {
        return $this->belongsTo(Location::class)->withTrashed();
    }

    public function device()
    {
        return $this->belongsTo(Device::class)->withTrashed();
    }

    public function typeLabel(): string
    {
        return config('smileit.ip_types.'.$this->type, $this->type);
    }

    public function auditLabel(): string
    {
        return $this->ip_address.($this->hostname ? ' ('.$this->hostname.')' : '');
    }
}
