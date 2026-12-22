<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Lets only the given roles through, e.g. ->middleware('role:admin').
 * Anyone else is sent to their own dashboard, as the old site did. Use after the 'auth' middleware.
 */
class EnsureUserHasRole
{
    /**
     * @param  Closure(Request): (Response)  $next
     */
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        $user = $request->user();

        if (! in_array($user->role, $roles, true)) {
            return redirect()->route($user->dashboardRoute());
        }

        return $next($request);
    }
}
