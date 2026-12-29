<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pages opened or submitted from a pop-up (public/assets/js/modal.js) send an X-Modal header.
 * Controllers keep redirecting as usual; here the redirect and its message become JSON, so the
 * script can close the pop-up and refresh the list instead of loading another page.
 */
class ModalResponse
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->hasHeader('X-Modal') && $response instanceof RedirectResponse) {
            $response = response()->json([
                'redirect' => $response->getTargetUrl(),
                'success' => $request->session()->pull('success'),
                'error' => $request->session()->pull('error'),
            ]);
        }

        // The same address can return a full page or a pop-up, so caches must not mix them up.
        $response->headers->set('Vary', 'X-Modal', false);

        return $response;
    }
}
