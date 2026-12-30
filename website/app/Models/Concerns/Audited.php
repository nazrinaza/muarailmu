<?php

namespace App\Models\Concerns;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Arr;

/** Merekod perubahan pada atribut dalam $audited. */
trait Audited
{
    public static function bootAudited(): void
    {
        $record = function (Model $model, string $action, array $before, array $after): void {
            AuditLog::create([
                'user_id' => auth()->id(),
                'subject_type' => $model->getMorphClass(),
                'subject_id' => $model->getKey(),
                'action' => $action,
                'before' => $before,
                'after' => $after,
            ]);
        };

        static::created(fn (Model $model) => $record($model, 'cipta', [], Arr::only($model->getAttributes(), $model->audited)));

        static::updated(function (Model $model) use ($record): void {
            $after = Arr::only($model->getChanges(), $model->audited);

            if ($after !== []) {
                $record($model, 'ubah', Arr::only($model->getPrevious(), array_keys($after)), $after);
            }
        });
    }
}
