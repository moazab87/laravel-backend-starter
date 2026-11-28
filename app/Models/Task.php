<?php

declare(strict_types=1);

namespace App\Models;

use DateTimeInterface;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property string $title
 * @property bool $completed
 * @property DateTimeInterface|null $created_at
 * @property DateTimeInterface|null $updated_at
 */
final class Task extends Model
{
    protected $fillable = ['title', 'completed'];

    protected function casts(): array
    {
        return ['completed' => 'boolean'];
    }
}
