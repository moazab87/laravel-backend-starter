<?php

declare(strict_types=1);

namespace App\Http\Resources;

use DateTimeInterface;
use Illuminate\Http\Resources\Json\JsonResource;

abstract class BaseApiResource extends JsonResource
{
    protected function timestamp(?DateTimeInterface $date): ?string
    {
        return $date?->format(DATE_ATOM);
    }
}
