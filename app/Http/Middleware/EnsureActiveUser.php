<?php

namespace App\Http\Middleware;

use App\Enums\UserStatus;
use App\Exceptions\BusinessRuleException;
use App\Exceptions\ErrorCode;
use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Runs after VerifyClerkToken: the token's owner must have a users row, and
 * that account must be active (USR-02, USR-07, BR-09).
 */
class EnsureActiveUser
{
    /**
     * @param  Closure(Request): Response  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if (! $user instanceof User) {
            throw new BusinessRuleException(ErrorCode::AccountNotRegistered);
        }

        if ($user->status !== UserStatus::Active) {
            throw new BusinessRuleException(ErrorCode::AccountSuspended);
        }

        return $next($request);
    }
}
