<?php

namespace App\Models;

use App\Traits\Auditable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;

class KbCategory extends Model
{
    use Auditable, HasFactory, SoftDeletes;

    protected $fillable = ['name', 'slug', 'description', 'sort_order'];

    public function articles()
    {
        return $this->hasMany(KbArticle::class, 'category_id');
    }

    public static function options()
    {
        return static::orderBy('sort_order')->orderBy('name')->pluck('name', 'id');
    }
}
