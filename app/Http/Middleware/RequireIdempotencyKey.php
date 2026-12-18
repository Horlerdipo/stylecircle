<?php

namespace App\Http\Middleware;

use App\Exceptions\ApiException;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Credit-spending endpoints must carry a stable Idempotency-Key so retries
 * never charge twice. The key is validated here and consumed by the Action.
 */
class RequireIdempotencyKey
{
    public function handle(Request $request, Closure $next): Response
    {
        $key = $request->header('Idempotency-Key');

        if (! is_string($key) || trim($key) === '') {
            throw new ApiException(
                'IDEMPOTENCY_KEY_REQUIRED',
                'This endpoint requires an Idempotency-Key header.',
                400,
            );
        }

        if (strlen($key) > 128) {
            throw new ApiException(
                'IDEMPOTENCY_KEY_INVALID',
                'The Idempotency-Key header must be at most 128 characters.',
                400,
            );
        }

        return $next($request);
    }
}
