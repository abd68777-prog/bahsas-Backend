<?php

namespace App\Http\Middleware;

use App\Models\User;
use App\Services\ClerkTokenVerifier;
use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Requires a valid Clerk session token (Authorization: Bearer) and resolves the
 * user from the users table by clerk_user_id. Role and location come from that
 * row only, never from the token's claims (USR-09).
 *
 * A valid token without a users row still passes, with no user, so that
 * POST /v1/me/register can create it. EnsureActiveUser rejects such requests
 * everywhere else.
 */
class VerifyClerkToken
{
    public function __construct(private readonly ClerkTokenVerifier $verifier) {}

    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $token = $request->bearerToken();
        if ($token === null || $token === '') {
            throw new AuthenticationException;
        }

        $clerkUserId = $this->verifier->verify($token);
        $user = User::query()->where('clerk_user_id', $clerkUserId)->first();

        $request->attributes->set('clerk_user_id', $clerkUserId);
        $request->attributes->set('clerk_user', $user);
        if ($user !== null) {
            Auth::guard('api')->setUser($user);
        }

        return $next($request);
    }
}
