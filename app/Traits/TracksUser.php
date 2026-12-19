<?php

namespace App\Traits;

/** Mengisi kolom created_by / updated_by secara otomatis. */
trait TracksUser
{
    public static function bootTracksUser(): void
    {
        static::creating(function ($model) {
            if (auth()->check()) {
                $model->created_by ??= auth()->id();
                $model->updated_by ??= auth()->id();
            }
        });
        static::updating(function ($model) {
            if (auth()->check()) {
                $model->updated_by = auth()->id();
            }
        });
    }

    public function creator()
    {
        return $this->belongsTo(\App\Models\User::class, 'created_by')->withTrashed();
    }

    public function editor()
    {
        return $this->belongsTo(\App\Models\User::class, 'updated_by')->withTrashed();
    }
}
