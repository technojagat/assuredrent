<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

class EnsureTenantOnboardingComplete
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user) return redirect()->route('login');

        // Only for tenants
        if ($user->role === 'tenant') {
            // Allow the wizard & review pages always
            if ($request->routeIs([
                'tenant.app.step1','tenant.app.step1.store',
                'tenant.app.step2','tenant.app.step2.store',
                'tenant.app.step3','tenant.app.step3.store',
                'tenant.app.step4','tenant.app.step4.store', // add/update by tanmay das 25-09-26
                'tenant.app.show'
            ])) {
                return $next($request);
            }

            // If profile missing or status still Incomplete/Pending/Rejected, push to wizard
            $profile = $user->tenantProfile;
            if (!$profile || $profile->status === 'Incomplete') {
                return redirect()->route('tenant.app.step1')
                    ->with('error', 'Please complete your tenant application.');
            }
        }

        return $next($request);
    }
}
