<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Http\Resources\BaseApiResource;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

abstract class BaseController
{
    protected function resourceResponse(BaseApiResource $resource, int $status = 200): JsonResponse
    {
        return $resource->response()->setStatusCode($status);
    }

    protected function noContent(): Response
    {
        return response()->noContent();
    }
}
