<?php

namespace App\Traits;

use App\Services\AuditLogger;
use Illuminate\Database\Eloquent\SoftDeletes;

/**
 * Mencatat create/update/delete/restore model ke tabel audit_logs.
 */
trait Auditable
{
    public static function bootAuditable(): void
    {
        static::created(function ($model) {
            AuditLogger::log('created', $model->auditLabel(), $model, null, $model->getAttributes());
        });

        static::updated(function ($model) {
            $changes = $model->getChanges();
            unset($changes['updated_at'], $changes['updated_by'], $changes['deleted_at'], $changes['last_login_at'], $changes['last_login_ip'], $changes['remember_token']);
            if (empty($changes)) {
                return;
            }
            $old = array_intersect_key($model->getOriginal(), $changes);
            AuditLogger::log('updated', $model->auditLabel(), $model, $old, $changes);
        });

        static::deleted(function ($model) {
            $soft = in_array(SoftDeletes::class, class_uses_recursive($model)) && ! $model->isForceDeleting();
            AuditLogger::log($soft ? 'deleted' : 'force_deleted', $model->auditLabel(), $model);
        });

        if (in_array(SoftDeletes::class, class_uses_recursive(static::class))) {
            static::restored(function ($model) {
                AuditLogger::log('restored', $model->auditLabel(), $model);
            });
        }
    }

    public function auditLabel(): string
    {
        return (string) ($this->title ?? $this->name ?? $this->asset_code ?? $this->ip_address ?? ('#'.$this->getKey()));
    }
}
