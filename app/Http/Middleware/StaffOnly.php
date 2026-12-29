<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Keeps member accounts out of the staff side of the system. */
class StaffOnly
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_if(!$request->user() || $request->user()->isMember(), 403, 'This page is for staff only.');

        return $next($request);
    }
}
