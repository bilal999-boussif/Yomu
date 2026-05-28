<?php

namespace App\Http\Middleware;

use App\Models\SiteSetting;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class EnsureSiteNotInMaintenance
{
    public function handle(Request $request, Closure $next): Response
    {
        if (SiteSetting::get('maintenance_mode', '0') !== '1') {
            return $next($request);
        }

        if ($request->user()?->isAdmin()) {
            return $next($request);
        }

        if ($request->is('admin', 'admin/*')) {
            return $next($request);
        }

        // Guests can reach login and other public pages; maintenance shows after sign-in.
        if (! $request->user()) {
            return $next($request);
        }

        if ($request->routeIs('logout') || $request->is('logout')) {
            return $next($request);
        }

        $message = SiteSetting::get('maintenance_message', 'Yomu is temporarily down for maintenance.');
        $siteName = SiteSetting::get('site_name', 'Yomu');
        $contactEmail = SiteSetting::get('contact_email', '');

        if ($request->expectsJson()) {
            return response()->json(['message' => $message], 503);
        }

        return response()->view('maintenance', [
            'message' => $message,
            'siteName' => $siteName,
            'contactEmail' => $contactEmail,
        ], 503);
    }
}
