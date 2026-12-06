<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;
use App\Models\User;
use App\Mail\OtpMail;

class OtpLoginController extends Controller
{
    public function showLoginForm()
    {
        return view('auth.login'); // Email-only login form
    }

    public function sendOtp(Request $request)
    {
        $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $request->email)
                    ->where('is_verified', true)
                    ->first();

        if (!$user) {
            return back()->with('error', 'Please register and verify your account first.');
        }

        // ❗ Check if account is suspended or archived
        if (!in_array($user->status, ['active'])) {
            // add/update by tanmay das 01-08-26: shows the admin-configurable support
            // email (admin/settings -> Admins & Notifications -> Support mail) so a
            // suspended user actually knows where to reach out.
            $supportEmail = \App\Support\Settings::get('SUPPORT_EMAIL');
            $contactMsg = $supportEmail
                ? 'Please contact support at ' . $supportEmail . '.'
                : 'Please contact support.';

            return back()->with('error', 'Your account is currently ' . $user->status . '. ' . $contactMsg);
        }

        $otp = rand(100000, 999999);

        $user->update([
            'otp' => $otp,
            'otp_expires_at' => now()->addMinutes(10),
            'otp_resend_count' => 0,
            'otp_last_sent_at' => now(),
            'last_otp_request_ip' => $request->ip(), 
        ]);

        // Professional email
        $actionUrl = route('login.otp.verify.form'); // page where they enter OTP
        Mail::to($user->email)->send(
            new OtpMail('Login', (string) $otp, '10 minutes', $actionUrl)
        );

        Session::put('login_email', $user->email);

        return redirect()->route('login.otp.verify.form')->with('success', 'OTP sent to your email.');
    }

    public function showOtpForm(Request $request)
    {
        $email = Session::get('login_email'); // set in sendOtp()
        if (!$email) {
            return redirect()->route('login')->with('error', 'Session expired. Please login again.');
        }
        return view('auth.login-verify-otp', ['email' => $email]);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => 'required|digits:6',
        ]);

        $email = Session::get('login_email');

        if (!$email) {
            return redirect()->route('login')->with('error', 'Session expired. Please login again.');
        }

        $user = User::where('email', $email)
                    ->where('otp', $request->otp)
                    ->where('otp_expires_at', '>', now())
                    ->first();

        if (!$user) {
            return back()->with('error', 'Invalid or expired OTP.');
        }

        // ❗ Double-check account status after OTP match
        if (!in_array($user->status, ['active'])) {
            return redirect()->route('login')->with('error', 'Your account is currently ' . $user->status);
        }

        // ✅ OTP verified - Clear OTP fields
        $user->update([
            'otp' => null,
            'otp_expires_at' => null,
            'otp_resend_count' => 0,
            'otp_last_sent_at' => null,
            'last_login_ip'         => $request->ip(),
            'last_login_user_agent' => $request->userAgent(),
            'last_login_at'         => now(),
        ]);

        Auth::login($user);
        Session::forget('login_email');

        // ✅ Role-based redirection
        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard')->with('success', 'Login successful.');
        } elseif (\App\Support\AdminAccess::isPanelUser($user)) {
            // add/update by tanmay das 19-10-26: system-role users land on the first admin page their role allows
            return redirect(\App\Support\AdminAccess::homeUrl($user))->with('success', 'Login successful.');
        } elseif ($user->role === 'landlord') {
            // add/update by tanmay das 30-11-26: route landlord based on onboarding/approval status, matching tenant flow
            $llStatus = optional($user->landlordProfile)->status;
            if ($llStatus === 'Approved') {
                return redirect()->route('landlord.dashboard')->with('success', 'Login successful.');
            } elseif ($llStatus === 'Rejected' || $llStatus === 'Pending') {
                return redirect()->route('landlord.profile.show')
                    ->with('info', $llStatus === 'Pending'
                        ? 'Your landlord registration is under review.'
                        : ('Your landlord registration was rejected. Reason: ' . ($user->landlordProfile->admin_note ?? '')));
            } else {
                return redirect()->route('landlord.onboarding.documents')
                    ->with('info', 'Please upload your Government ID Proof to submit your landlord registration.');
            }
        } elseif ($user->role === 'tenant') {
            $status = optional($user->tenantProfile)->status;
            if ($status === 'Approved') {
                return redirect()->route('tenant.dashboard')->with('success', 'Login successful.');
            } elseif ($status === 'Rejected' || $status === 'Pending') {
                return redirect()->route('tenant.app.show')
                    ->with('info', $status === 'Pending'
                        ? 'Your application is under review.'
                        : ('Your application was rejected. Reason: '.($user->tenantProfile->admin_note ?? '')));
            } else {
                // status is null => kick off application
                return redirect()->route('tenant.app.step1')->with('info', 'Please complete your tenant application.');
            }
        }

        // Fallback
        return redirect('/')->with('success', 'Login successful.');
    }

    public function resendOtp(Request $request)
    {
        $email = Session::get('login_email');
        if (!$email) {
            return back()->with('error', 'Session expired. Please login again.');
        }

        /** @var \App\Models\User|null $user */
        $user = User::where('email', $email)
                    ->where('is_verified', true)
                    ->first();

        if (!$user) {
            return back()->with('error', 'User not found or not verified.');
        }

        if ($user->status !== 'active') {
            return back()->with('error', 'Your account is currently ' . $user->status . '. Cannot resend OTP.');
        }

        // ---- Cooldown: allow resend only every 60 seconds ----
        $cooldownSeconds = 60;
        if ($user->otp_last_sent_at) {
            $diff = now()->diffInSeconds($user->otp_last_sent_at);
            if ($diff < $cooldownSeconds) {
                $wait = $cooldownSeconds - $diff;
                return back()->with('error', "Please wait {$wait} seconds before resending.");
            }
        }

        // ---- Rate limit: max 3 resends within 10 minutes ----
        if ($user->otp_last_sent_at && $user->otp_last_sent_at->diffInMinutes(now()) < 10) {
            if ((int)$user->otp_resend_count >= 3) {
                return back()->with('error', 'Max resend attempts reached. Try again later.');
            }
        } else {
            // Outside the 10-minute window → reset counter
            $user->otp_resend_count = 0;
        }

        // ---- Decide whether to reuse existing OTP or generate new ----
        $otp = $user->otp;
        $stillValid = $user->otp && $user->otp_expires_at && $user->otp_expires_at->isFuture();

        if (!$stillValid) {
            $otp = rand(100000, 999999); // new code
        }

        // On resend, extend validity to 10 minutes from now (better UX)
        $user->otp             = $otp;
        $user->otp_expires_at  = now()->addMinutes(10);
        $user->otp_resend_count = ((int)$user->otp_resend_count) + 1;
        $user->otp_last_sent_at = now();
        $user->save();

        $actionUrl = route('login.otp.verify.form');
        Mail::to($user->email)->send(
            new OtpMail('Login', (string)$otp, '10 minutes', $actionUrl)
        );

        return back()->with('success', 'OTP resent successfully.');
    }

}
