<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureTenantProfileApproved
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('login');
        }

        // Only enforce for tenants
        if ($user->role === 'tenant') {
            $profile = $user->tenantProfile; // make sure relation exists on User model
            if (!$profile || $profile->status !== 'Approved') {
                return redirect()->route('tenant.app.show')
                    ->with('error', 'Your profile is not approved yet. You can only view/edit your application.');
            }
        }

        return $next($request);
    }
}
