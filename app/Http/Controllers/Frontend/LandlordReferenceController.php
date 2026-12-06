<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Mail\LandlordReferenceOtpMail;
use App\Models\LandlordReference;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

/**
 * add/update by tanmay das 07-10-26: the tenant's current landlord answers the reference request from the email's
 * Reply button -- no login. Flow on one page: rate each question 0-10 (+ optional comment) -> Submit -> a 6-digit code
 * is emailed to the address the request went to -> enter it -> answers saved. A request can be answered once.
 *
 * The answers wait in the session between Submit and the code; nothing is written to the reference until the code
 * checks out. Only a hash of the code is stored.
 */
class LandlordReferenceController extends Controller
{
    private function sessionKey(LandlordReference $ref): string
    {
        return 'landlord_reference_pending.' . $ref->id;
    }

    private function resolve(string $token): LandlordReference
    {
        $ref = LandlordReference::fromToken($token);
        abort_if(!$ref, 404);

        return $ref;
    }

    private function tenantName(LandlordReference $ref): string
    {
        return $ref->tenant?->display_name ?: ($ref->tenant?->name ?? 'the tenant');
    }

    public function show(Request $request, string $token)
    {
        $ref = $this->resolve($token);
        $pending = $request->session()->get($this->sessionKey($ref));

        $state = match (true) {
            $ref->isSubmitted() => 'already',
            $pending !== null && $ref->otp_hash !== null => 'otp',
            default => 'form',
        };

        return view('frontend.landlord-reference', [
            'ref'          => $ref,
            'token'        => $token,
            'state'        => $state,
            'tenantName'   => $this->tenantName($ref),
            'tenantId'     => $ref->tenant?->tenant_id,
            'questions'    => LandlordReference::QUESTIONS,
            'answers'      => $pending['answers'] ?? [],
            'comments'     => $pending['comments'] ?? '',
            'maskedEmail'  => $this->maskEmail($ref->landlord_email),
            'resendIn'     => $ref->otp_sent_at ? max(0, LandlordReference::OTP_RESEND_SECONDS - $ref->otp_sent_at->diffInSeconds(now())) : 0,
        ]);
    }

    /** Step 1: validate the ratings, keep them in the session, email a code. */
    public function submit(Request $request, string $token)
    {
        $ref = $this->resolve($token);
        if ($ref->isSubmitted()) {
            return redirect()->route('landlord-reference.show', $token);
        }

        $rules = ['comments' => ['nullable', 'string', 'max:' . LandlordReference::COMMENTS_MAX]];
        $messages = [];
        foreach (LandlordReference::QUESTIONS as $key => $label) {
            $rules["answers.$key"] = ['required', 'integer', 'between:0,10'];
            $messages["answers.$key.required"] = "Please choose a rating (0-10) for: {$label}";
            $messages["answers.$key.integer"]  = "Please choose a rating (0-10) for: {$label}";
            $messages["answers.$key.between"]  = "Please choose a rating (0-10) for: {$label}";
        }
        $messages['comments.max'] = 'Your comment may not be longer than ' . LandlordReference::COMMENTS_MAX . ' characters.';
        $data = $request->validate($rules, $messages);

        $answers = [];
        foreach (array_keys(LandlordReference::QUESTIONS) as $key) {
            $answers[$key] = (int) $data['answers'][$key];
        }
        $request->session()->put($this->sessionKey($ref), [
            'answers'  => $answers,
            'comments' => trim((string) ($data['comments'] ?? '')) ?: null,
        ]);

        return $this->sendCode($request, $ref, $token);
    }

    /** Send (or re-send) the code. */
    public function resend(Request $request, string $token)
    {
        $ref = $this->resolve($token);
        if ($ref->isSubmitted() || !$request->session()->has($this->sessionKey($ref))) {
            return redirect()->route('landlord-reference.show', $token);
        }

        return $this->sendCode($request, $ref, $token);
    }

    private function sendCode(Request $request, LandlordReference $ref, string $token)
    {
        $back = redirect()->route('landlord-reference.show', $token);

        if ($ref->otp_sent_at && $ref->otp_sent_at->diffInSeconds(now()) < LandlordReference::OTP_RESEND_SECONDS && $ref->otp_hash) {
            return $back->with('info', 'A code was sent a moment ago. Please check your inbox (and spam folder).');
        }
        if ($ref->otp_send_count >= LandlordReference::OTP_MAX_SENDS) {
            $request->session()->forget($this->sessionKey($ref));
            return $back->with('error', 'Too many codes have been requested for this reference. Please contact '
                . config('mail.from.address') . ' for help.');
        }

        $otp = (string) random_int(100000, 999999);

        try {
            Mail::to([['email' => $ref->landlord_email, 'name' => $ref->landlord_name ?: null]])
                ->send(new LandlordReferenceOtpMail($ref, $otp, $this->tenantName($ref)));
        } catch (\Throwable $e) {
            Log::error('Landlord reference OTP mail failed', ['landlord_reference_id' => $ref->id, 'error' => $e->getMessage()]);
            return $back->with('error', 'We could not send the verification code right now. Please try again in a few minutes.');
        }

        $ref->forceFill([
            'otp_hash'       => Hash::make($otp),
            'otp_expires_at' => now()->addMinutes(LandlordReference::OTP_TTL_MINUTES),
            'otp_sent_at'    => now(),
            'otp_attempts'   => 0,
            'otp_send_count' => $ref->otp_send_count + 1,
        ])->save();

        return $back->with('success', 'We sent a 6-digit code to ' . $this->maskEmail($ref->landlord_email) . '. Enter it below to submit your reference.');
    }

    /** Step 2: check the code, then save the answers. */
    public function verify(Request $request, string $token)
    {
        $ref = $this->resolve($token);
        $back = redirect()->route('landlord-reference.show', $token);

        if ($ref->isSubmitted()) {
            return $back;
        }
        $pending = $request->session()->get($this->sessionKey($ref));
        if (!$pending) {
            return $back->with('error', 'Your session expired. Please fill in the ratings again.');
        }

        $request->validate(['otp' => ['required', 'digits:6']], [
            'otp.required' => 'Please enter the 6-digit code from your email.',
            'otp.digits'   => 'The code is 6 digits.',
        ]);

        if (!$ref->otp_hash || !$ref->otp_expires_at || $ref->otp_expires_at->isPast()) {
            return $back->withErrors(['otp' => 'This code has expired. Please request a new one.']);
        }
        if ($ref->otp_attempts >= LandlordReference::OTP_MAX_ATTEMPTS) {
            return $back->withErrors(['otp' => 'Too many wrong attempts. Please request a new code.']);
        }
        if (!Hash::check($request->input('otp'), $ref->otp_hash)) {
            $ref->increment('otp_attempts');
            $left = LandlordReference::OTP_MAX_ATTEMPTS - $ref->otp_attempts;
            return $back->withErrors(['otp' => $left > 0
                ? "That code is not correct. {$left} attempt" . ($left === 1 ? '' : 's') . ' left.'
                : 'Too many wrong attempts. Please request a new code.']);
        }

        $ref->forceFill([
            'answers'        => $pending['answers'],
            'comments'       => $pending['comments'],
            'submitted_at'   => now(),
            'submitted_ip'   => $request->ip(),
            'otp_hash'       => null,
            'otp_expires_at' => null,
        ])->save();
        $request->session()->forget($this->sessionKey($ref));

        return $back->with('success', 'Thank you! Your reference has been submitted.');
    }

    /** Edit the ratings again before the code is entered. */
    public function edit(Request $request, string $token)
    {
        $ref = $this->resolve($token);
        if (!$ref->isSubmitted()) {
            $ref->forceFill(['otp_hash' => null, 'otp_expires_at' => null])->save();
        }

        return redirect()->route('landlord-reference.show', $token);
    }

    private function maskEmail(string $email): string
    {
        if (!str_contains($email, '@')) {
            return $email;
        }
        [$local, $domain] = explode('@', $email, 2);

        return mb_substr($local, 0, 2) . str_repeat('*', max(3, mb_strlen($local) - 2)) . '@' . $domain;
    }
}
