<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// add/update by tanmay das 30-11-26: enforce profile approval on shared /tickets routes for both tenants and landlords
class EnsureAccountApprovedForTickets
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->role === 'tenant') {
            $profile = $user->tenantProfile;
            if (!$profile || $profile->status !== 'Approved') {
                return redirect()->route('tenant.app.show')
                    ->with('error', 'Your profile is not approved yet. Support tickets unlock once your profile is approved.');
            }
        } elseif ($user->role === 'landlord') {
            $profile = $user->landlordProfile;
            if (!$profile || $profile->status !== 'Approved') {
                $target = (!$profile || $profile->status === 'Incomplete')
                    ? 'landlord.onboarding.documents'
                    : 'landlord.profile.show';

                return redirect()->route($target)
                    ->with('error', 'Your landlord profile is not approved yet. Support tickets unlock once your profile is approved.');
            }
        }

        return $next($request);
    }
}
