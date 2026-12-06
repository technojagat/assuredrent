<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class RedirectIfAuthenticatedByRole
{
    public function handle(Request $request, Closure $next)
    {
        if (Auth::check()) {
            $role = Auth::user()->role;

            if ($role === 'admin') {
                return redirect()->route('admin.dashboard');
            } elseif ($role === 'landlord') {
                // add/update by tanmay das 30-11-26: send unapproved landlords directly to their onboarding/profile page
                $llStatus = optional(Auth::user()->landlordProfile)->status;
                if ($llStatus === 'Approved') {
                    return redirect()->route('landlord.dashboard');
                } elseif ($llStatus === 'Pending' || $llStatus === 'Rejected') {
                    return redirect()->route('landlord.profile.show');
                }
                return redirect()->route('landlord.onboarding.documents');
            } elseif ($role === 'tenant') {
                return redirect()->route('tenant.dashboard');
            }

            // add/update by tanmay das 19-10-26: other system roles go to their first allowed admin page
            if (\App\Support\AdminAccess::isPanelUser(Auth::user())) {
                return redirect()->to(\App\Support\AdminAccess::homeUrl(Auth::user()));
            }

            // Optional fallback
            return redirect('/');
        }

        return $next($request);
    }
}
