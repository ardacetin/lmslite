<?php

namespace App\Http\Middleware;

use App\Http\Api\ApiError;
use App\Models\ApiToken;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * REST API authentication: `Authorization: Bearer lms_…`. Usage `api.token:read` or `api.token:write`
 * checks the token's ability as well.
 */
class AuthenticateApiToken
{
    public function handle(Request $request, Closure $next, ?string $ability = null): Response
    {
        // API responses and validation messages are in English whatever the site language.
        app()->setLocale('en');

        $plain = $request->bearerToken();
        if (! $plain) {
            return ApiError::make(401, 'unauthenticated', 'A valid API token is required.', null, ['WWW-Authenticate' => 'Bearer']);
        }

        $token = ApiToken::findByPlain($plain);
        if (! $token) {
            return ApiError::make(401, 'invalid_token', 'The API token is not valid.', null, ['WWW-Authenticate' => 'Bearer']);
        }
        if ($token->isRevoked()) {
            return ApiError::make(401, 'token_revoked', 'The API token has been revoked.', null, ['WWW-Authenticate' => 'Bearer']);
        }
        if ($token->isExpired()) {
            return ApiError::make(401, 'token_expired', 'The API token has expired.', null, ['WWW-Authenticate' => 'Bearer']);
        }
        if ($ability && ! $token->can($ability)) {
            return ApiError::make(403, 'insufficient_ability', "The API token does not have the \"{$ability}\" ability.");
        }

        $token->touchLastUsed();
        $request->attributes->set('api_token', $token);

        return $next($request);
    }
}
