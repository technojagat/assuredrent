<?php

namespace App\Mail;

use App\Models\LandlordProfile;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

// add/update by tanmay das 30-11-26: confirmation email sent to landlord upon submitting Government ID documents
class LandlordProfileSubmittedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public LandlordProfile $profile,
        public int $documentsCount = 0,
    ) {}

    public function build()
    {
        $supportEmail = config('mail.from.address') ?? 'support@assuredrent.com';
        $landlordName = $this->user->display_name ?: ($this->user->name ?? 'there');
        $landlordCode = $this->user->landlord_id ?: ('LL-' . str_pad((string) ($this->profile->id ?? 0), 6, '0', STR_PAD_LEFT));

        $data = [
            'subject'        => 'Your Landlord Profile Has Been Submitted – AssuredRent',
            'preheader'      => 'We have received your documents and queued your landlord profile for admin review.',
            'heading'        => "Hello {$landlordName},",
            'landlordName'   => $landlordName,
            'submissionDate' => now()->format('M j, Y'),
            'landlordCode'   => $landlordCode,
            'documentsCount' => $this->documentsCount,
            'portalUrl'      => route('landlord.profile.show'),
            'supportEmail'   => $supportEmail,
        ];

        return $this->subject($data['subject'])
            ->view('emails.landlords.profile_submitted', $data)
            ->text('emails.landlords.profile_submitted_plain', $data);
    }
}
