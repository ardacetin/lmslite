<?php

namespace App\Http\Api;

use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Http\Exceptions\ThrottleRequestsException;
use Illuminate\Http\JsonResponse;
use Illuminate\Validation\ValidationException;
use Symfony\Component\HttpKernel\Exception\HttpExceptionInterface;
use Throwable;

/** Every REST API error has the same shape: {"error": {"code", "message", "details"?}}. */
class ApiError
{
    public static function make(int $status, string $code, string $message, ?array $details = null, array $headers = []): JsonResponse
    {
        $error = ['code' => $code, 'message' => $message];
        if ($details !== null) {
            $error['details'] = $details;
        }

        return response()->json(['error' => $error], $status, $headers);
    }

    public static function fromException(Throwable $e): JsonResponse
    {
        $previous = $e->getPrevious();

        return match (true) {
            $e instanceof ValidationException => self::make(422, 'validation_failed', 'The given data was invalid.', $e->errors()),
            $e instanceof AuthenticationException => self::make(401, 'unauthenticated', 'A valid API token is required.'),
            $e instanceof AuthorizationException => self::make(403, 'forbidden', 'This action is not allowed.'),
            $e instanceof ModelNotFoundException, $previous instanceof ModelNotFoundException => self::make(404, 'not_found', 'The resource was not found.'),
            $e instanceof ThrottleRequestsException => self::make(429, 'rate_limited', 'Too many requests. Slow down and retry later.', null, $e->getHeaders()),
            $e instanceof HttpExceptionInterface => self::make($e->getStatusCode(), match ($e->getStatusCode()) {
                404 => 'not_found',
                405 => 'method_not_allowed',
                403 => 'forbidden',
                default => 'http_error',
            }, $e->getStatusCode() === 404 ? 'The resource was not found.' : ($e->getMessage() ?: 'The request could not be handled.'), null, $e->getHeaders()),
            default => self::make(500, 'server_error', 'Something went wrong on the server.'),
        };
    }
}
