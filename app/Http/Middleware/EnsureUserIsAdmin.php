<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * US41 (R501): Restrict administration routes to authenticated administrators.
 *
 * Guests are handled by the `auth` middleware, which runs first; by the time this
 * middleware is reached only authenticated users remain to be checked.
 */
class EnsureUserIsAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user === null || ! $user->isAdmin()) {
            abort(403, 'Administrator access required.');
        }

        return $next($request);
    }
}
