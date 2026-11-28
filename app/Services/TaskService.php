<?php

declare(strict_types=1);

namespace App\Services;

use App\Models\Task;
use App\Repositories\TaskRepositoryInterface;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;

final class TaskService extends BaseService
{
    public function __construct(private readonly TaskRepositoryInterface $tasks) {}

    /** @return LengthAwarePaginator<int, Task> */
    public function list(int $perPage, int $page): LengthAwarePaginator
    {
        return $this->tasks->paginate($perPage, $page);
    }

    public function create(string $title, ?bool $completed = null): Task
    {
        return $this->tasks->create(['title' => $title, 'completed' => $completed ?? false]);
    }

    /** @param array{title?: string, completed?: bool} $changes */
    public function update(int $id, array $changes): Task
    {
        return $this->requireRecord($this->tasks->update($id, $changes));
    }

    public function delete(int $id): void
    {
        $this->requireDeletion($this->tasks->delete($id));
    }
}
