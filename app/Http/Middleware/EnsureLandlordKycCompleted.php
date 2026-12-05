<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

// add/update by tanmay das 30-11-26: block Create Property & transactional landlord actions until Didit KYC is approved
class EnsureLandlordKycCompleted
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();

        if ($user && $user->role === 'landlord') {
            $profile = $user->landlordProfile;
            if (!$profile || $profile->status !== 'Approved') {
                return redirect()->route('landlord.profile.show')
                    ->with('error', 'Your landlord profile must be approved by Admin before completing KYC.');
            }

            if (!$user->hasApprovedKyc()) {
                session()->put('url.intended', $request->fullUrl());

                return redirect()->route('landlord.kyc.start')
                    ->with('warning', 'Please complete mandatory KYC verification before creating or managing properties.');
            }
        }

        return $next($request);
    }
}
