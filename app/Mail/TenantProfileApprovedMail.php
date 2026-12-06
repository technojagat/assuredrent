<?php

namespace App\Mail;

use App\Models\TenantProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
// use Illuminate\Contracts\Queue\ShouldQueue; // uncomment to queue emails

class TenantProfileApprovedMail extends Mailable /* implements ShouldQueue */
{
    use Queueable, SerializesModels;

    public TenantProfile $profile;

    public function __construct(TenantProfile $profile)
    {
        $this->profile = $profile->loadMissing('user');
    }

    public function build()
    {
        $appName = config('app.name', 'AssuredRent');
        $subject = "Your tenant profile has been approved – {$appName}";

        $data = [
            'profile'    => $this->profile,
            'user'       => $this->profile->user,
            'subject'    => $subject,
            'heading'    => "Congratulations, {$this->profile->user->name}!",
            'subheading' => 'Your tenant profile has been approved.',
            'actionUrl'  => url('/tenant/properties'),
            'actionText' => 'Browse Properties',
            'preheader'  => 'Your tenant profile has been approved. You can now apply to properties right away.',
        ];

        return $this->subject($subject)
            ->view('emails.tenants.profile_approved', $data)   // HTML
            ->text('emails.tenants.profile_approved_plain', $data); // Plain text fallback
    }
}
