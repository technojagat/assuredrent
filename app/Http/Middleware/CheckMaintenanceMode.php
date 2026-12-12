<?php

namespace App\Http\Middleware;

use App\Support\Settings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

// add/update by tanmay das 01-08-26
class CheckMaintenanceMode
{
    /**
     * Paths that must stay reachable even while maintenance mode is on: the admin
     * panel itself (auth+role:admin already guards it), the only route an admin
     * can use to log in (not under /admin), and webhook/callback endpoints that
     * external services (Stripe, Inverite, Didit) call directly.
     */
    private const ALLOWED_PATTERNS = [
        'admin',
        'admin/*',
        'secret-admin/login',
        'api/*',
        'stripe/webhook/*',
        'webhooks/*', // add/update by tanmay das 11-12-26: Credibled webhook
        'kyc/callback',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        if (! (bool) Settings::get('MAINTENANCE_MODE', false)) {
            return $next($request);
        }

        if ($request->is(self::ALLOWED_PATTERNS)) {
            return $next($request);
        }

        return response()->view('frontend.maintenance', [
            'message' => Settings::get(
                'MAINTENANCE_MESSAGE',
                "We're currently performing scheduled maintenance. We'll be back online shortly. Thank you for your patience."
            ),
        ], 503);
    }
}
