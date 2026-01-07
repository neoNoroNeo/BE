<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Auth\AuthenticationException;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Http\Request;
use App\Enums\UserRole;

/**
 * CheckRole middleware
 *
 * Alias registered in `bootstrap/app.php` as: `checkRole`
 * Usage in routes: ->middleware('checkRole:admin') or ->middleware('checkRole:admin|superadmin')
 *
 * Behaviour:
 * - If no authenticated user -> throws AuthenticationException
 * - If user role not in allowed list -> throws AuthorizationException
 */
class CheckRole
{
    /**
     * Handle an incoming request.
     *
     * @param  \Illuminate\Http\Request  $request
     * @param  \Closure  $next
     * @param  string|null  $roles  Pipe-separated role names (e.g. "admin|superadmin")
     * @return mixed
     */
    public function handle(Request $request, Closure $next, ?string $roles = null)
    {
        $user = $request->user();

        if (!$user) {
            throw new AuthenticationException();
        }

        if (!$roles) {
            // no specific role required
            return $next($request);
        }

        $allowed = explode('|', $roles);

        foreach ($allowed as $role) {
            // compare string value of enum for simplicity
            if ((string) $user->role === $role || $user->role->value === $role) {
                return $next($request);
            }

            // allow checking by enum names as well (e.g. ADMIN)
            try {
                $enum = UserRole::from($role);
                if ($user->role === $enum) {
                    return $next($request);
                }
            } catch (\Throwable $e) {
                // ignore invalid enum values
            }
        }

        throw new AuthorizationException('Forbidden');
    }
}
