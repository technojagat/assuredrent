<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

// add/update by tanmay das 30-11-26: block Landlord menus/pages until Admin approves the landlord profile
class EnsureLandlordProfileApproved
{
    public function handle(Request $request, Closure $next)
    {
        $user = $request->user();
        if (!$user) {
            return redirect()->route('login');
        }

        if ($user->role === 'landlord') {
            $profile = $user->landlordProfile;

            if (!$profile || $profile->status === 'Incomplete') {
                return redirect()->route('landlord.onboarding.documents')
                    ->with('error', 'Please upload your Government ID Proof to submit your landlord registration.');
            }

            if ($profile->status !== 'Approved') {
                return redirect()->route('landlord.profile.show')
                    ->with('error', 'Your landlord profile is not approved yet. You can only view or update your profile while awaiting review.');
            }
        }

        return $next($request);
    }
}
