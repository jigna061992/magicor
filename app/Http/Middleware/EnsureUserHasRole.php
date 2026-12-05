<?php

namespace App\Http\Middleware;

use App\Enums\UserRole;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Usage in routes: ->middleware('role:super_admin')
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $allowed = array_map(fn (string $role) => UserRole::from($role), $roles);

        abort_unless(
            $request->user() && in_array($request->user()->role, $allowed, true),
            Response::HTTP_FORBIDDEN,
            __('You are not allowed to access this page.')
        );

        return $next($request);
    }
}
