<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Requests\ListTasksRequest;
use App\Http\Requests\SaveTaskRequest;
use App\Http\Resources\TaskResource;
use App\Services\TaskService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Resources\Json\AnonymousResourceCollection;
use Illuminate\Http\Response;

final class TaskController extends BaseController
{
    public function __construct(private readonly TaskService $tasks) {}

    public function index(ListTasksRequest $request): AnonymousResourceCollection
    {
        $perPage = (int) $request->validated('per_page', 10);
        $page = (int) $request->validated('page', 1);
        $tasks = $this->tasks->list($perPage, $page);

        return TaskResource::collection($tasks->appends('per_page', $perPage));
    }

    public function store(SaveTaskRequest $request): JsonResponse
    {
        $task = $this->tasks->create($request->validated('title'), $request->validated('completed'));

        return $this->resourceResponse(new TaskResource($task), 201);
    }

    public function update(SaveTaskRequest $request, int $task): JsonResponse
    {
        return $this->resourceResponse(new TaskResource($this->tasks->update($task, $request->validated())));
    }

    public function destroy(int $task): Response
    {
        $this->tasks->delete($task);

        return $this->noContent();
    }
}
