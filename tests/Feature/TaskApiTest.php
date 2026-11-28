<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Models\Task;
use App\Repositories\EloquentTaskRepository;
use App\Repositories\TaskRepositoryInterface;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase;
use Illuminate\Support\Facades\Schema;

final class TaskApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_returns_a_resource_and_uses_the_bound_repository(): void
    {
        $this->assertInstanceOf(EloquentTaskRepository::class, $this->app->make(TaskRepositoryInterface::class));

        $response = $this->postJson('/api/tasks', ['title' => '  Label specimen drawers  ', 'id' => 99])
            ->assertCreated()
            ->assertJsonPath('data.title', 'Label specimen drawers')
            ->assertJsonPath('data.completed', false)
            ->assertJsonStructure(['data' => ['id', 'title', 'completed', 'created_at', 'updated_at']]);

        $id = $response->json('data.id');
        $this->assertIsInt($id);
        $this->assertNotSame(99, $id);
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T/', $response->json('data.created_at'));
        $this->assertDatabaseHas('tasks', ['id' => $id, 'title' => 'Label specimen drawers', 'completed' => false]);
    }

    public function test_listing_paginates_in_descending_id_order_and_preserves_page_size_in_links(): void
    {
        foreach (range(1, 3) as $number) {
            Task::query()->create(['title' => "Fixture task {$number}"]);
        }

        $first = $this->getJson('/api/tasks?per_page=2')
            ->assertOk()
            ->assertJsonCount(2, 'data')
            ->assertJsonPath('data.0.title', 'Fixture task 3')
            ->assertJsonPath('meta.total', 3)
            ->assertJsonPath('meta.per_page', 2);

        $next = $first->json('links.next');
        parse_str((string) parse_url($next, PHP_URL_QUERY), $parameters);
        $this->assertSame(['per_page' => '2', 'page' => '2'], $parameters);
        $this->getJson($next)
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.title', 'Fixture task 1')
            ->assertJsonPath('links.next', null);
    }

    public function test_patch_preserves_omitted_fields_and_allows_explicit_false(): void
    {
        $task = Task::query()->create(['title' => 'Sort field notes', 'completed' => true]);
        $uri = "/api/tasks/{$task->id}";

        $this->patchJson($uri, ['title' => 'Sort field notes by date'])
            ->assertOk()
            ->assertJsonPath('data.completed', true);

        $this->patchJson($uri, ['completed' => false])
            ->assertOk()
            ->assertJsonPath('data.title', 'Sort field notes by date')
            ->assertJsonPath('data.completed', false);

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'title' => 'Sort field notes by date', 'completed' => false]);
    }

    public function test_delete_returns_no_content_then_reports_a_missing_record(): void
    {
        $task = Task::query()->create(['title' => 'Archive sample notes']);
        $uri = "/api/tasks/{$task->id}";

        $this->deleteJson($uri)->assertNoContent();
        $this->assertDatabaseMissing('tasks', ['id' => $task->id]);
        $this->deleteJson($uri)->assertNotFound()->assertJsonPath('error.code', 'not_found');
        $this->patchJson($uri, ['completed' => true])->assertNotFound()->assertJsonPath('error.code', 'not_found');
    }

    public function test_invalid_payloads_and_pagination_return_a_shared_error_shape(): void
    {
        $this->post('/api/tasks', ['title' => '  ', 'completed' => 'yes'])
            ->assertUnprocessable()
            ->assertJsonPath('error.code', 'validation_failed')
            ->assertJsonStructure(['error' => ['message', 'fields' => ['title', 'completed']]]);

        $this->postJson('/api/tasks?title=Query-only')->assertUnprocessable()
            ->assertJsonStructure(['error' => ['fields' => ['title']]]);

        $this->patchJson('/api/tasks/1', ['id' => 2])
            ->assertUnprocessable()
            ->assertJsonStructure(['error' => ['fields' => ['title', 'completed']]]);

        $this->getJson('/api/tasks?per_page=101&page=0')
            ->assertUnprocessable()
            ->assertJsonStructure(['error' => ['fields' => ['per_page', 'page']]]);

        $this->assertDatabaseCount('tasks', 0);
    }

    public function test_a_cancelled_model_save_cannot_report_a_successful_update(): void
    {
        $task = Task::query()->create(['title' => 'Label envelopes', 'completed' => false]);
        Task::updating(static fn (): bool => false);

        $this->patchJson("/api/tasks/{$task->id}", ['completed' => true])
            ->assertInternalServerError()
            ->assertJsonPath('error.code', 'server_error');

        $this->assertDatabaseHas('tasks', ['id' => $task->id, 'completed' => false]);
    }

    public function test_http_errors_and_unexpected_failures_are_normalized(): void
    {
        $this->get('/api/unknown')->assertNotFound()->assertJsonPath('error.code', 'not_found');

        $response = $this->put('/api/tasks');
        $response->assertMethodNotAllowed()->assertJsonPath('error.code', 'method_not_allowed');
        $this->assertStringContainsString('GET', $response->headers->get('Allow') ?? '');

        Schema::drop('tasks');
        $this->getJson('/api/tasks')->assertInternalServerError()->assertExactJson([
            'error' => ['code' => 'server_error', 'message' => 'The server could not complete the request.'],
        ]);
    }
}
