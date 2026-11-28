<?php

declare(strict_types=1);

namespace App\Exceptions;

use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

final class ApiErrors
{
    public static function respond(Response $response, Throwable $exception, Request $request): Response
    {
        if (! $request->is('api', 'api/*')) {
            return $response;
        }

        $status = $exception instanceof RecordNotFound ? 404 : $response->getStatusCode();
        if ($status < 400) {
            return $response;
        }

        [$code, $message] = match (true) {
            $exception instanceof ValidationException => ['validation_failed', 'The request failed validation.'],
            $status === 404 => ['not_found', 'The requested resource was not found.'],
            $status === 405 => ['method_not_allowed', 'The HTTP method is not allowed.'],
            $status >= 500 => ['server_error', 'The server could not complete the request.'],
            default => ['request_failed', 'The request could not be completed.'],
        };

        $error = ['code' => $code, 'message' => $message];
        if ($exception instanceof ValidationException) {
            $error['fields'] = $exception->errors();
        }

        $headers = $response->headers->all();
        unset($headers['content-type'], $headers['content-length']);

        return response()->json(['error' => $error], $status, $headers);
    }
}
