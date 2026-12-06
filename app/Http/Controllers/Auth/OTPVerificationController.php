<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use App\Models\User;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Mail;
use App\Mail\OtpMail;

class OTPVerificationController extends Controller
{
    // Show OTP verification form (GET)
    public function showForm(Request $request)
    {
        $email = $request->email ?? Session::get('register_email');

        if (!$email) {
            return redirect()->route('register.form')->with('error', 'Invalid access. Please register first.');
        }

        Session::put('register_email', $email); // Store email in session

        return view('auth.verify-otp', ['email' => $email]);
    }

    // Handle OTP verification (POST)
    public function verify(Request $request)
    {
        $request->validate([
            'email' => 'required|email',
            'otp' => 'required|digits:6'
        ]);

        $user = User::where('email', $request->email)
                    ->where('otp', $request->otp)
                    ->where('otp_expires_at', '>', now())
                    ->first();

        if (!$user) {
            return redirect()->back()->with('error', 'Invalid or expired OTP.');
        }

        $user->update([
            'otp' => null,
            'otp_expires_at' => null,
            'otp_resend_count' => 0,
            'otp_last_sent_at' => null,
            'is_verified' => true,
        ]);

        Session::forget('register_email');
        Auth::login($user);

        // ✅ Role-based redirection
        if ($user->role === 'admin') {
            return redirect()->route('admin.dashboard')->with('success', 'Your email has been verified and you are now logged in.');
        } elseif ($user->role === 'landlord') {
            return redirect()->route('landlord.dashboard')->with('success', 'Your email has been verified and you are now logged in.');
        } elseif ($user->role === 'tenant') {
            return redirect()->route('tenant.app.step1')
                ->with('success','Welcome! Please complete your tenant application to unlock your dashboard.');
        }

        // 🔁 Fallback
        return redirect('/')->with('success', 'Verification complete. Logged in.');
    }

    // Handle OTP Resend (POST)
    public function resend(Request $request)
    {
        $email = Session::get('register_email');

        if (!$email) {
            return redirect()->route('register.form')->with('error', 'Session expired. Please register again.');
        }

        $user = User::where('email', $email)
                    ->where('is_verified', false)
                    ->first();

        if (!$user) {
            return redirect()->route('register.form')->with('error', 'Invalid or already verified user.');
        }

        // Prevent resend if existing OTP is still valid
        if ($user->otp_expires_at && $user->otp_expires_at->isFuture()) {
            return back()->with('error', 'OTP is still valid. Please check your email.');
        }

        // Allow max 3 resends within 10 minutes
        if ($user->otp_last_sent_at && $user->otp_last_sent_at->diffInMinutes(now()) < 10) {
            if ($user->otp_resend_count >= 3) {
                return back()->with('error', 'Maximum OTP resend attempts reached. Try again in 10 minutes.');
            }
        } else {
            $user->otp_resend_count = 0; // Reset counter after 10 mins
        }

        $otp = rand(100000, 999999);

        $user->update([
            'otp' => $otp,
            'otp_expires_at' => now()->addMinutes(10),
            'otp_resend_count' => $user->otp_resend_count + 1,
            'otp_last_sent_at' => now(),
        ]);

        // Professional email
        $actionUrl = route('register.email.otp.form'); // registration OTP page
        Mail::to($user->email)->send(
            new OtpMail('Registration', (string) $otp, '10 minutes', $actionUrl)
        );

        return back()->with('success', 'OTP resent successfully.');
    }
}
