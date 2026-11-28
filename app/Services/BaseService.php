<?php

declare(strict_types=1);

namespace App\Services;

use App\Exceptions\RecordNotFound;
use Illuminate\Database\Eloquent\Model;

abstract class BaseService
{
    /**
     * @template TModel of Model
     * @param TModel|null $record
     * @return TModel
     */
    protected function requireRecord(?Model $record): Model
    {
        return $record ?? throw new RecordNotFound;
    }

    protected function requireDeletion(bool $deleted): void
    {
        if (! $deleted) {
            throw new RecordNotFound;
        }
    }
}
