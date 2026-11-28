<?php

declare(strict_types=1);

namespace App\Repositories;

use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use RuntimeException;

/**
 * @template TModel of Model
 * @implements BaseRepositoryInterface<TModel>
 */
abstract class BaseEloquentRepository implements BaseRepositoryInterface
{
    /** @return class-string<TModel> */
    abstract protected function modelClass(): string;

    public function paginate(int $perPage, int $page): LengthAwarePaginator
    {
        $query = $this->query();

        return $query->orderByDesc($query->getModel()->getQualifiedKeyName())
            ->paginate($perPage, page: $page);
    }

    public function create(array $attributes): Model
    {
        return $this->save($this->query()->newModelInstance($attributes));
    }

    public function update(int $id, array $attributes): ?Model
    {
        $query = $this->query();

        return $query->getModel()->getConnection()->transaction(function () use ($query, $id, $attributes): ?Model {
            $record = $query->lockForUpdate()->find($id);

            if ($record === null) {
                return null;
            }

            return $this->save($record->fill($attributes));
        });
    }

    public function delete(int $id): bool
    {
        return $this->query()->whereKey($id)->delete() === 1;
    }

    /**
     * @param TModel $record
     * @return TModel
     */
    private function save(Model $record): Model
    {
        if (! $record->save()) {
            throw new RuntimeException('The model declined the save.');
        }

        return $record;
    }

    /** @return Builder<TModel> */
    private function query(): Builder
    {
        $model = $this->modelClass();

        return $model::query();
    }
}
