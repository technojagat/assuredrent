<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class EnsureTenantKycCompleted
{
    public function handle(Request $request, Closure $next)
    {
        $user = Auth::user();
        
        // Only check for tenants
        if ($user && $user->role === 'tenant') {
            if (!$user->hasApprovedKyc()) {
                // Store intended URL to redirect back after KYC
                session()->put('url.intended', $request->fullUrl());
                
                return redirect()->route('tenant.kyc.start')
                    ->with('warning', 'Please complete mandatory KYC verification to access properties.');
            }
        }
        
        return $next($request);
    }
}