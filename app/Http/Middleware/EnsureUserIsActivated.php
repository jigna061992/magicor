<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Circle screens open only after the member activated their ID.
 */
class EnsureUserIsActivated
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! $request->user()->isActivated()) {
            return redirect()->route('dashboard')->with('error', __('Activate your ID first to open this page.'));
        }

        return $next($request);
    }
}
