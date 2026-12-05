<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;

class AdminLoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.admin-login');
    }

    public function login(Request $request)
    {
        $credentials = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        if (Auth::attempt($credentials)) {
            $user = Auth::user();

            // add/update by tanmay das 19-10-26: Super Admin and system-role users (roles table) may sign in here.
            // A suspended system user is refused. Each lands on the first page their role allows.
            if (\App\Support\AdminAccess::isPanelUser($user)) {
                if (!\App\Support\AdminAccess::isSuperAdmin($user) && $user->status !== 'active') {
                    Auth::logout();
                    return back()->withErrors(['email' => 'This account is not active. Contact the administrator.']);
                }
                $request->session()->regenerate();
                return redirect()->to(\App\Support\AdminAccess::homeUrl($user));
            }

            Auth::logout();
            return back()->withErrors(['email' => 'Access denied for non-admin users.']);
        }

        return back()->withErrors(['email' => 'Invalid email or password.']);
    }
}
