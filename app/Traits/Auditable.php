<?php

namespace App\Traits;

use App\Models\AuditLog;
use Illuminate\Support\Arr;

trait Auditable
{
    public static function bootAuditable(): void
    {
        foreach (['created', 'updated', 'deleted'] as $event) {
            static::$event(function ($m) use ($event) {
                AuditLog::create([
                    'user_id' => auth()->id(),
                    'action' => $event,
                    'model_type' => class_basename($m),
                    'model_id' => $m->getKey(),
                    'changes' => Arr::except($event === 'updated' ? $m->getChanges() : $m->getAttributes(),
                        ['password', 'remember_token', 'updated_at', 'created_at']),
                    'ip' => request()->ip(),
                ]);
            });
        }
    }
}
