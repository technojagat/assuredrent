<?php

namespace App\Mail;

use App\Models\LandlordProfile;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

// add/update by tanmay das 30-11-26: alert email sent to admins when a landlord submits profile documents
class AdminLandlordProfileSubmittedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public LandlordProfile $profile,
        public int $documentsCount = 0,
    ) {}

    public function build()
    {
        $appName = config('app.name', 'AssuredRent');
        $subject = "New Landlord Profile Submitted – {$appName}";

        $data = [
            'user'           => $this->user,
            'profile'        => $this->profile,
            'documentsCount' => $this->documentsCount,
            'subject'        => $subject,
            'heading'        => 'New Landlord Profile Submitted',
            'subheading'     => "Landlord: {$this->user->display_name}",
            'actionUrl'      => route('admin.landlord.profiles.show', $this->profile),
            'actionText'     => 'Review Landlord Profile',
            'preheader'      => "Landlord {$this->user->display_name} submitted {$this->documentsCount} Government ID document(s) for review.",
        ];

        return $this->subject($subject)
            ->view('emails.admin.landlord_profiles.submitted', $data)
            ->text('emails.admin.landlord_profiles.submitted_plain', $data);
    }
}
