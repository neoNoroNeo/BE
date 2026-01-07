<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use App\Enums\UserRole;

/**
 * IsSuperadmin middleware
 *
 * Alias registered in `bootstrap/app.php` as: `isSuperadmin`
 * Usage in routes: ->middleware('isSuperadmin')
 *
 * Behaviour:
 * - If no authenticated user -> throws AuthenticationException
 * - If user not superadmin -> throws AuthorizationException
 */
class IsSuperadmin
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();

        if (!$user) {
            throw new AuthenticationException();
        }

        if (!method_exists($user, 'hasRole') || !$user->hasRole(UserRole::SUPERADMIN)) {
            throw new AuthorizationException('Forbidden');
        }

        return $next($request);
    }
}
