<?php

declare(strict_types=1);

namespace App\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Model;

/** @template TModel of Model */
interface BaseRepositoryInterface
{
    /** @return LengthAwarePaginator<int, TModel> */
    public function paginate(int $perPage, int $page): LengthAwarePaginator;

    /**
     * @param array<string, mixed> $attributes
     * @return TModel
     */
    public function create(array $attributes): Model;

    /**
     * @param array<string, mixed> $attributes
     * @return TModel|null
     */
    public function update(int $id, array $attributes): ?Model;

    public function delete(int $id): bool;
}
