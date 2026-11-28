# Laravel Backend Starter

A Laravel starter for building JSON REST APIs with consistent conventions across endpoints. The Task CRUD example shows how to organize request validation, resource responses, pagination, application logic, and error handling.

For a smaller example focused on dependency injection and persistence contracts, see [Laravel Repository Pattern](https://github.com/moazab87/laravel-repository-pattern).

## Features

- List, create, update, and delete tasks through JSON endpoints.
- Reuse request validation, resource responses, and a consistent API error envelope.

## Run locally

Use PHP 8.4.1 or later, Composer, and PDO SQLite.

```bash
composer install
cp .env.example .env
php artisan key:generate
touch database/database.sqlite
php artisan migrate
php artisan serve --host=127.0.0.1
```

The demo starts with an empty task list. The endpoints are open for local use.

## Architecture

```mermaid
flowchart LR
    HTTP[HTTP request] --> Controller[TaskController]
    Controller --> Service[TaskService]
    Service --> Contract[TaskRepositoryInterface]
    Contract --> Adapter[EloquentTaskRepository]
    Adapter --> DB[(SQLite)]
```

- **HTTP** — Form Requests validate payloads and query parameters. Controllers pass validated input to the service and return an API resource or an empty response.
- **Service** — `TaskService` sets the default completion state and handles missing records. It receives `TaskRepositoryInterface` through constructor injection.
- **Persistence** — `AppServiceProvider` binds that interface to `EloquentTaskRepository`. The repository owns pagination, writes, and the transaction around read-and-update. The service can be tested with a replacement repository.
- **Responses** — Laravel wraps resources in `data` and supplies pagination `links` and `meta`. The application exception handler converts API errors into a shared envelope and keeps unexpected exception details out of the response.

```text
app/
  Exceptions/       API error formatting and missing-record exception
  Http/
    Controllers/    Thin HTTP actions and resource response helpers
    Requests/       Base authorization convention and endpoint validation
    Resources/      Explicit task representation and shared timestamp format
  Models/           Task attributes and casts
  Providers/        Service container binding
  Repositories/     Shared CRUD contract, Eloquent base, and task adapter
  Services/         Shared missing-record handling and task use cases
database/migrations/
routes/api.php
tests/Feature/
tests/Unit/
```

## API

| Method | Path | Result |
| --- | --- | --- |
| GET | `/api/tasks` | `200` with tasks ordered by descending ID |
| POST | `/api/tasks` | `201` with the created task |
| PATCH | `/api/tasks/{task}` | `200` with the updated task |
| DELETE | `/api/tasks/{task}` | `204` with an empty body |

Create requires a title up to 160 characters. The optional `completed` field is a JSON boolean and defaults to `false`. PATCH accepts one or both fields and preserves omitted values. List accepts `page` from 1 to 1,000,000 and `per_page` from 1 to 100, with defaults of 1 and 10.

```bash
curl -i http://127.0.0.1:8000/api/tasks \
  -H 'Content-Type: application/json' \
  -d '{"title":"Label specimen drawers"}'

curl -s 'http://127.0.0.1:8000/api/tasks?page=1&per_page=10'

# Use the ID from the creation response.
curl -i -X PATCH http://127.0.0.1:8000/api/tasks/1 \
  -H 'Content-Type: application/json' -d '{"completed":true}'

curl -i -X DELETE http://127.0.0.1:8000/api/tasks/1
```

Example creation response:

```json
{
  "data": {
    "id": 1,
    "title": "Label specimen drawers",
    "completed": false,
    "created_at": "2026-01-01T10:00:00+00:00",
    "updated_at": "2026-01-01T10:00:00+00:00"
  }
}
```

Validation errors use `422` and include field details. Missing tasks use `404 not_found`, unsupported methods use `405 method_not_allowed`, and unexpected exceptions use `500 server_error`.

```json
{
  "error": {
    "code": "validation_failed",
    "message": "The request failed validation.",
    "fields": {"title": ["The title field is required."]}
  }
}
```

## Tests

```bash
composer test
vendor/bin/phpunit --testsuite Feature
vendor/bin/phpunit --testsuite Unit
```

Feature tests use Laravel's HTTP kernel and in-memory SQLite. Unit tests check service rules and missing-record handling with a repository mock.

## Design decisions and limitations

- Each base class has a narrow job. The repository contract uses Eloquent models and Laravel pagination types to keep the starter small. Repositories and controllers still share those framework types at the contract boundary.
- SQLite serializes writes. The update transaction protects the read-and-save sequence. Concurrent edits to the same field use the last committed value.
- Deletion is permanent. Pagination uses offsets, so concurrent inserts or deletes can shift the results between pages.
- This starter has no authentication, authorization policies, or rate limiting. Add the controls appropriate to the API before exposing it beyond localhost.
