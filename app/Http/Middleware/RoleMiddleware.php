<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RoleMiddleware
{
    /**
     * Usage in routes: ->middleware('role:admin,accountant')
     */
    public function handle(Request $request, Closure $next, ...$roles): Response
    {
        $user = $request->user();

        if (!$user) {
            return redirect()->route('login');
        }

        $roles = array_map('strtolower', $roles);

        if (!in_array(strtolower($user->role), $roles, true)) {
            abort(403, 'Access denied.');
        }

        return $next($request);
    }
}
