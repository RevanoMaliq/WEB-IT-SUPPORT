<?php

namespace App\Services;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Str;

/**
 * Pencatat audit perubahan data. Nilai sensitif tidak pernah disimpan.
 */
class AuditLogger
{
    /** Kolom yang tidak boleh masuk ke audit log dalam bentuk apa pun. */
    public const SENSITIVE = ['password', 'remember_token', 'secret', 'secret_notes', 'current_password', 'password_confirmation', 'tracking_pin'];

    public static function log(string $event, ?string $label = null, ?Model $model = null, ?array $old = null, ?array $new = null, ?int $userId = null): AuditLog
    {
        $request = app()->runningInConsole() && ! app()->runningUnitTests() ? null : request();

        return AuditLog::create([
            'user_id' => $userId ?? auth()->id(),
            'event' => $event,
            'auditable_type' => $model ? $model->getMorphClass() : null,
            'auditable_id' => $model?->getKey(),
            'label' => $label ? Str::limit($label, 250) : null,
            'old_values' => $old ? self::sanitize($old) : null,
            'new_values' => $new ? self::sanitize($new) : null,
            'ip_address' => $request?->ip(),
            'user_agent' => $request ? Str::limit((string) $request->userAgent(), 250, '') : null,
            'url' => $request ? Str::limit($request->fullUrl(), 495, '') : null,
            'created_at' => now(),
        ]);
    }

    public static function sanitize(array $values): array
    {
        $out = [];
        foreach ($values as $key => $value) {
            if (in_array($key, self::SENSITIVE, true)) {
                $out[$key] = '[disembunyikan]';
                continue;
            }
            if (in_array($key, ['created_at', 'updated_at'], true)) {
                continue;
            }
            if (is_string($value)) {
                $value = Str::limit(strip_tags($value), 300);
            }
            $out[$key] = $value;
        }

        return $out;
    }
}
