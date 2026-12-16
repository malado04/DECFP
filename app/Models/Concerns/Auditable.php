<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;

/**
 * Enregistre automatiquement création, modification et suppression dans audit_logs.
 */
trait Auditable
{
    /** Attributs jamais copiés dans le journal. */
    protected static array $auditHidden = ['password', 'remember_token', 'updated_at', 'created_at'];

    public static function bootAuditable(): void
    {
        static::created(fn (Model $model) => static::writeAudit($model, 'created', $model->getAttributes()));

        static::updated(function (Model $model) {
            $changes = [];
            foreach ($model->getChanges() as $key => $new) {
                $changes[$key] = ['old' => $model->getOriginal($key), 'new' => $new];
            }
            static::writeAudit($model, 'updated', $changes);
        });

        static::deleted(fn (Model $model) => static::writeAudit($model, 'deleted', $model->getAttributes()));

        if (method_exists(static::class, 'restored')) {
            static::restored(fn (Model $model) => static::writeAudit($model, 'restored', []));
        }
    }

    protected static function writeAudit(Model $model, string $action, array $changes): void
    {
        $changes = collect($changes)->except(static::$auditHidden)->all();

        if ($action === 'updated' && empty($changes)) {
            return;
        }

        $request = app()->runningInConsole() ? null : request();

        AuditLog::create([
            'auditable_type' => $model->getMorphClass(),
            'auditable_id' => $model->getKey(),
            'user_id' => auth()->id(),
            'action' => $action,
            'changes' => $changes,
            'ip' => $request?->ip(),
            'user_agent' => $request ? substr((string) $request->userAgent(), 0, 1024) : null,
        ]);
    }
}
