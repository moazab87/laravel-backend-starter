<?php

declare(strict_types=1);

namespace Tests\Unit;

use App\Exceptions\RecordNotFound;
use App\Models\Task;
use App\Repositories\TaskRepositoryInterface;
use App\Services\TaskService;
use PHPUnit\Framework\TestCase;

final class TaskServiceTest extends TestCase
{
    public function test_creation_defaults_to_an_incomplete_task(): void
    {
        $record = new Task(['title' => 'Label envelopes', 'completed' => false]);
        $repository = $this->createMock(TaskRepositoryInterface::class);
        $repository->expects($this->once())->method('create')
            ->with(['title' => 'Label envelopes', 'completed' => false])
            ->willReturn($record);

        $this->assertSame($record, (new TaskService($repository))->create('Label envelopes'));
    }

    public function test_a_missing_update_maps_to_a_service_exception(): void
    {
        $repository = $this->createMock(TaskRepositoryInterface::class);
        $repository->expects($this->once())->method('update')->with(42, ['completed' => true])->willReturn(null);

        $this->expectException(RecordNotFound::class);

        (new TaskService($repository))->update(42, ['completed' => true]);
    }

    public function test_a_missing_delete_maps_to_a_service_exception(): void
    {
        $repository = $this->createMock(TaskRepositoryInterface::class);
        $repository->expects($this->once())->method('delete')->with(42)->willReturn(false);

        $this->expectException(RecordNotFound::class);

        (new TaskService($repository))->delete(42);
    }
}
