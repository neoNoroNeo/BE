<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;

/**
 * IsAdmin middleware
 *
 * Alias registered in `bootstrap/app.php` as: `isAdmin`
 * Usage in routes: ->middleware('isAdmin')
 *
 * Behaviour:
 * - If no authenticated user -> throws AuthenticationException
 * - If user not admin or superadmin -> throws AuthorizationException
 */
class IsAdmin
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user) {
            throw new AuthenticationException();
        }

        if (!method_exists($user, 'isAdmin') || !$user->isAdmin()) {
            throw new AuthorizationException('Forbidden');
        }

        return $next($request);
    }
}
