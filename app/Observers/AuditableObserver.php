<?php

namespace App\Observers;

use App\Models\AuditLog;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Auth;

class AuditableObserver
{
    public function created(Model $model): void
    {
        $this->record($model, 'created', $this->safeAttributes($model->getAttributes()));
    }

    public function updated(Model $model): void
    {
        $changes = [];
        $original = $model->getOriginal();
        foreach ($model->getChanges() as $key => $value) {
            if (in_array($key, ['updated_at', 'password', 'remember_token'], true)) {
                continue;
            }
            $changes[$key] = [
                'before' => $original[$key] ?? null,
                'after' => $value,
            ];
        }

        if ($changes !== []) {
            $this->record($model, 'updated', $changes);
        }
    }

    public function deleted(Model $model): void
    {
        $this->record($model, 'deleted', $this->safeAttributes($model->getAttributes()));
    }

    private function safeAttributes(array $attributes): array
    {
        unset($attributes['password'], $attributes['remember_token']);
        return $attributes;
    }

    private function record(Model $model, string $event, array $changes): void
    {
        AuditLog::create([
            'user_id' => Auth::id(),
            'event' => $event,
            'auditable_type' => class_basename($model),
            'auditable_id' => $model->getKey(),
            'changes' => $changes,
        ]);
    }
}
