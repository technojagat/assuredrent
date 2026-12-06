<?php

namespace App\Http\Middleware;

use App\Support\AdminAccess;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

/**
 * add/update by tanmay das 19-10-26: guards every admin route (replaces `role:admin` on the admin route groups).
 * Super Admin passes everywhere; a user with another system role passes only routes ticked for that role; tenants and
 * landlords never pass. A blocked panel user gets 403 (JSON for AJAX).
 */
class AdminPanelAccess
{
    public function handle(Request $request, Closure $next)
    {
        if (!Auth::check()) {
            return redirect()->route('login');
        }

        $user = Auth::user();
        if (!AdminAccess::isPanelUser($user)) {
            abort(403, 'Unauthorized access.');
        }

        if (!AdminAccess::allows($user, $request->route()?->getName())) {
            if ($request->expectsJson()) {
                return response()->json(['message' => 'You do not have permission to do this.'], 403);
            }
            abort(403, 'Your role does not have access to this page. Ask the Super Admin to allow it.');
        }

        return $next($request);
    }
}
