<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class DeviceCategory extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['code', 'name', 'description'];

    public function devices()
    {
        return $this->hasMany(Device::class, 'category_id');
    }

    public static function options()
    {
        return static::orderBy('name')->pluck('name', 'id');
    }
}
