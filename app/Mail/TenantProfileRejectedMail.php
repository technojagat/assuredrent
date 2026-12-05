<?php

namespace App\Mail;

use App\Models\TenantProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
// use Illuminate\Contracts\Queue\ShouldQueue;

class TenantProfileRejectedMail extends Mailable /* implements ShouldQueue */
{
    use Queueable, SerializesModels;

    public TenantProfile $profile;
    public string $reason;

    public function __construct(TenantProfile $profile, string $reason)
    {
        $this->profile = $profile->loadMissing('user');
        $this->reason  = $reason;
    }

    public function build()
    {
        $appName = config('app.name', 'AssuredRent');
        $subject = "Update on your tenant profile – {$appName}";

        $data = [
            'profile'    => $this->profile,
            'user'       => $this->profile->user,
            'reason'     => $this->reason,
            // layout helpers (optional—layout will read these if present)
            'subject'    => $subject,
            'heading'    => "Update on your tenant profile, {$this->profile->user->name}",
            'subheading' => 'We’re sorry — your tenant profile was rejected.',
            'actionUrl'  => url('/tenant/profile/edit'),
            'actionText' => 'Review / Update Profile',
            'preheader'  => 'Your tenant profile was rejected. Review the reason and update your profile to resubmit.',
        ];

        return $this->subject($subject)
            ->view('emails.tenants.profile_rejected', $data)        // HTML
            ->text('emails.tenants.profile_rejected_plain', $data); // Plain-text fallback
    }
}
