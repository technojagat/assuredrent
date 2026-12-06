<?php

namespace App\Mail;

use App\Models\User;               // ⬅️ add this
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class OtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public string $purpose;
    public string $otp;
    public string $expiresIn;
    public ?string $actionUrl;
    public ?string $actionText;

    public function __construct(
        string $purpose,
        string $otp,
        string $expiresIn = '10 minutes',
        ?string $actionUrl = null,
        ?string $actionText = null
    ) {
        $this->purpose    = $purpose;
        $this->otp        = $otp;
        $this->expiresIn  = $expiresIn;
        $this->actionUrl  = $actionUrl;
        $this->actionText = $actionText ?? "Continue {$purpose}";
    }

    public function build()
    {
        $appName = config('app.name', 'AssuredRent');

        // Try to get recipient email that was provided by Mail::to(...)
        $recipientEmail = data_get($this->to, '0.address');

        // Look up user if the email already exists (e.g., login OTP)
        $user = $recipientEmail
            ? User::where('email', $recipientEmail)->first()
            : null;

        // Derive nice-to-have fields for the template
        $roleLabel = $user?->role === 'landlord' ? 'Landlord' : ($user?->role === 'tenant' ? 'Tenant' : null);
        $userId    = match ($user?->role) {
            'landlord' => $user->landlord_id ?? '—',
            'tenant'   => $user->tenant_id   ?? '—',
            default    => '—',
        };
        $firstName = $user?->first_name ?: null;
        $regDate   = optional($user?->created_at)->format('M j, Y');
        $loginUrl  = $this->actionUrl ?? route('login');

        // Subject used by text fallback; the HTML blade sets its own subject line per your spec
        $subject = "User Login Status on AssuredRent";

        $data = [
            // original fields still available to the view
            'purpose'    => $this->purpose,
            'otp'        => $this->otp,
            'expiresIn'  => $this->expiresIn,
            'actionUrl'  => $loginUrl,
            'actionText' => $this->actionText,

            // layout helpers (your base layout can use these)
            'heading'    => 'Your One-Time Passcode',
            'subheading' => "Use the code below to complete your {$this->purpose}.",
            'preheader'  => "Use this code to complete your {$this->purpose}.",
            'subject'    => $subject,

            // NEW fields used by your updated otp.blade.php
            'firstName'  => $firstName,
            'roleLabel'  => $roleLabel,
            'userId'     => $userId,
            'userEmail'  => $recipientEmail,
            'regDate'    => $regDate,
        ];

        return $this->subject($subject)
            ->view('emails.auth.otp', $data)       // HTML version (your custom format)
            ->text('emails.auth.otp_plain', $data); // Plain-text fallback (optional to update too)
    }
}
