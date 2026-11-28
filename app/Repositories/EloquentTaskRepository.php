<?php

declare(strict_types=1);

namespace App\Repositories;

use App\Models\Task;

/** @extends BaseEloquentRepository<Task> */
final class EloquentTaskRepository extends BaseEloquentRepository implements TaskRepositoryInterface
{
    protected function modelClass(): string
    {
        return Task::class;
    }
}
