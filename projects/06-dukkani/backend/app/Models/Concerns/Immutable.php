<?php

namespace App\Models\Concerns;

use LogicException;

/** Financial records are append-only: corrections are new (reversing) records, never edits or deletes. */
trait Immutable
{
    protected static function bootImmutable(): void
    {
        static::updating(function ($model) {
            $allowed = method_exists($model, 'mutableColumns') ? $model->mutableColumns() : [];
            if (array_diff(array_keys($model->getDirty()), $allowed, ['updated_at']) !== []) {
                throw new LogicException(class_basename($model).' records are immutable.');
            }
        });
        static::deleting(fn ($model) => throw new LogicException(class_basename($model).' records cannot be deleted.'));
    }
}
