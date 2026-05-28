<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Legacy middleware — admins may use the public site via "View site".
 * Kept for route aliases; passes all authenticated users through.
 */
class EnsureUserIsNotAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }
}
