<?php

namespace App\Http\Controllers\Auth;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\Support\Facades\Mail;
use App\Mail\WelcomeRegisteredUser;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Hash;
use App\Mail\OtpMail;
use Illuminate\Support\Str;
use Illuminate\Support\Facades\Validator;

class RegisteredUserController extends Controller
{
    /*
    |--------------------------------------------------------------------------
    | Small helpers for public uploads
    |--------------------------------------------------------------------------
    */
    private function ensurePublicDir(string $relative): string
    {
        $dir = public_path(trim($relative, '/'));
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir;
    }

    private function buildPublicUploadName(\Illuminate\Http\UploadedFile $file, string $prefix = 'avatar'): array
    {
        $original = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $ext      = strtolower($file->getClientOriginalExtension());
        $base     = Str::limit(Str::slug($original, '-'), 80, '');
        $stamp    = now()->format('YmdHis');
        $rand     = Str::random(6);
        $filename = "{$prefix}_{$stamp}_{$base}_{$rand}.{$ext}";
        return [$filename, $ext];
    }

    /*
    |--------------------------------------------------------------------------
    | STEP 1: Email + Mobile + Role
    |--------------------------------------------------------------------------
    */
    public function showEmailForm()
    {
        return view('auth.register-email');
    }

    public function sendOtp(Request $request)
    {
        if (session()->has('pending_email') && !$request->filled('email')) {
            $email  = session('pending_email');
            $mobile = session('pending_mobile');
            $role   = session('pending_role');
        } else {
            $request->validate([
                'email'      => ['required','email','max:255','unique:users,email'],
                'usermobile' => ['required','regex:/^\d{3}-\d{3}-\d{4}$/'],
                'role'       => ['required', Rule::in(['landlord','tenant'])],
                // add/update by tanmay das 29-08-26: acknowledgement gate, same rule the
                // final registration step already uses. Kept inside this branch only --
                // the resend path above posts no fields and must not be broken by it.
                'terms'      => ['accepted'],
            ], [
                'terms.accepted' => 'Please accept the Terms and Conditions to continue.',
            ]);
            $email  = $request->email;
            $mobile = $request->usermobile;
            $role   = $request->role;
        }

        $otp = random_int(100000, 999999);

        session([
            'pending_email'        => $email,
            'pending_mobile'       => $mobile,
            'pending_role'         => $role,
            'pending_otp'          => $otp,
            'pending_otp_expires'  => now()->addMinutes(10),
            'email_verified'       => false,
        ]);

        $actionUrl = route('register.email.otp.form');
        Mail::to($email)->send(
            new OtpMail('Registration', (string) $otp, '10 minutes', $actionUrl)
        );

        return redirect()->route('register.email.otp.form')->with('success', 'OTP sent to your email.');
    }

    /*
    |--------------------------------------------------------------------------
    | STEP 2: Verify OTP
    |--------------------------------------------------------------------------
    */
    public function showOtpForm()
    {
        if (!session('pending_email')) {
            return redirect()->route('register.email.form')->with('error', 'Please start registration again.');
        }

        return view('auth.register-verify-otp', [
            'email' => session('pending_email')
        ]);
    }

    public function verifyOtp(Request $request)
    {
        $request->validate([
            'otp' => ['required','digits:6'],
        ]);

        if (
            $request->otp != session('pending_otp') ||
            now()->greaterThan(session('pending_otp_expires'))
        ) {
            return back()->with('error', 'Invalid or expired OTP.');
        }

        session(['email_verified' => true]);

        return redirect()->route('register.details.form')
            ->with('success', 'Email verified. Please complete your details.');
    }

    /*
    |--------------------------------------------------------------------------
    | STEP 3: Profile Details (Create User)
    |--------------------------------------------------------------------------
    */
    public function showDetailsForm()
    {
        if (!session('email_verified')) {
            return redirect()->route('register.email.form')->with('error', 'Verify your email first.');
        }

        return view('auth.register-details');
    }

    public function storeDetails(Request $request)
    {
        if (!session('email_verified')) {
            return redirect()->route('register.email.form')->with('error', 'Session expired. Please start again.');
        }

        $ip  = $request->ip();
        $ua  = $request->userAgent();

        // add/update by tanmay das 16-09-26: validated with an explicit redirect back to this form. validate() uses
        // back(), i.e. the session's "previous URL" - and the CAPTCHA <img> on this page is a GET that loads after
        // the page, so that URL was /captcha.svg: every failed submit landed the tenant on a bare CAPTCHA image.
        $validator = Validator::make($request->all(), [
            // Name parts
            'first_name'          => ['required','string','max:100'],
            'middle_name'         => ['nullable','string','max:100'],
            'last_name'           => ['required','string','max:100'],
            'date_of_birth'       => \App\Models\User::dateOfBirthRules(true), // add/update by tanmay das 30-11-26

            // Address fields
            'user_address'        => ['nullable', 'string', 'max:500'],
            'UserDetailsHouseNo'  => ['required','string','max:255'],
            'UserDetailsRoadName' => ['required','string','max:255'],
            'UserDetailsCountry'  => ['required','string','max:255'],
            'UserDetailsState'    => ['required','string','max:255'],
            'UserDetailsCity'     => ['required','string','max:255'],
            'UserDetailsPostalCode' => ['required','string','max:20'], // NEW postal code validation

            // Terms
            'terms'               => ['accepted'],

            // Optional profile picture
            'profile_picture'     => ['nullable','image','mimes:jpg,jpeg,png,webp','max:2048'],

            // add/update by tanmay das 16-09-26: case-insensitive - the code is always upper case
            // (CaptchaController::generateCode) and the image doesn't tell the tenant that.
            'captcha' => ['required', function($attr, $value, $fail) {
                $expected = session('captcha_code');
                if (!$expected || strtoupper(trim((string) $value)) !== strtoupper(trim($expected))) {
                    $fail('The CAPTCHA text does not match. Please try again with the new image.');
                }
            }],
        ], \App\Models\User::dateOfBirthMessages()); // add/update by tanmay das 30-11-26

        if ($validator->fails()) {
            return redirect()->route('register.details.form')->withErrors($validator)->withInput();
        }

        // Handle avatar upload
        $avatarPath = null;
        if ($request->hasFile('profile_picture')) {
            $file = $request->file('profile_picture');

            if (!$file->isValid()) {
                return redirect()->route('register.details.form') // add/update by tanmay das 16-09-26: not back(), see above
                    ->withInput()
                    ->with('error', 'Profile picture upload failed: '.$file->getErrorMessage());
            }

            $relativeDir = 'upload/avatars';
            $this->ensurePublicDir($relativeDir);

            [$filename] = $this->buildPublicUploadName($file, 'avatar');
            $file->move(public_path($relativeDir), $filename);

            $avatarPath = $relativeDir.'/'.$filename;
        }

        // Create user with all fields including postal code
        $user = User::create([
            'first_name'   => $request->first_name,
            'middle_name'  => $request->middle_name,
            'last_name'    => $request->last_name,
            'date_of_birth' => $request->date_of_birth, // add/update by tanmay das 30-11-26
            'name'         => trim($request->first_name . ' ' . $request->last_name),

            'email'        => session('pending_email'),
            'mobile'       => session('pending_mobile'),
            'role'         => session('pending_role'),

            'user_address' => $request->user_address,
            'house_no'     => $request->UserDetailsHouseNo,
            'street_name'  => $request->UserDetailsRoadName,
            'country'      => $request->UserDetailsCountry,
            'province'     => $request->UserDetailsState,
            'city'         => $request->UserDetailsCity,
            'postal_code'  => $request->UserDetailsPostalCode, // NEW postal code

            'avatar'       => $avatarPath,

            'password'     => Hash::make(Str::random(10)),
            'is_verified'  => true,

            'registration_ip'         => $ip,
            'registration_user_agent' => $ua,
            // add/update by tanmay das 27-10-26: browser time zone posted by register/details (null if missing/invalid,
            // so created_at_display falls back to the province's zone)
            'registration_timezone'   => \App\Services\TimezoneService::postedTimezone($request),
            'last_login_ip'           => $ip,
            'last_login_user_agent'   => $ua,
            'last_login_at'           => now(),
        ]);

        // Clear session
        session()->forget([
            'pending_email','pending_mobile','pending_role',
            'pending_otp','pending_otp_expires','email_verified'
        ]);

        Auth::login($user);

        try {
            \Log::info('Welcome mail: attempting send', ['user_id' => $user->id, 'email' => $user->email]);
            Mail::to($user->email)->send(new WelcomeRegisteredUser($user));
        } catch (\Throwable $e) {
            \Log::error('Welcome mail: exception during send()', [
                'user_id' => $user->id,
                'error'   => $e->getMessage(),
            ]);
        }

        // Role-based redirect
        if ($user->role === 'landlord') {
            // add/update by tanmay das 30-11-26: initialize LandlordProfile as Incomplete and send to Government ID upload
            \App\Models\LandlordProfile::firstOrCreate(
                ['user_id' => $user->id],
                ['status'  => \App\Models\LandlordProfile::STATUS_INCOMPLETE]
            );
            return redirect()->route('landlord.onboarding.documents')
                ->with('success', 'Welcome! Please upload your Government ID Proof to submit your landlord profile for approval.');
        }
        return redirect()->route('tenant.app.step1')->with('success', 'Welcome! Please complete your tenant application to unlock your dashboard.');
    }

    public function resendRegistrationOtp()
    {
        if (!session('pending_email')) {
            return redirect()->route('register.email.form')->with('error', 'Please start registration again.');
        }

        $email = session('pending_email');

        $otp = random_int(100000, 999999);
        session([
            'pending_otp'         => $otp,
            'pending_otp_expires' => now()->addMinutes(10),
        ]);

        $actionUrl = route('register.email.otp.form');
        Mail::to($email)->send(
            new OtpMail('Registration', (string) $otp, '10 minutes', $actionUrl)
        );

        return back()->with('success', 'OTP resent successfully.');
    }
}