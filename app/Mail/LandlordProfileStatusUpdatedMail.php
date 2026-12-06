<?php

namespace App\Mail;

use App\Models\LandlordProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

// add/update by tanmay das 30-11-26: notification email sent to landlord when Admin approves or rejects their profile
class LandlordProfileStatusUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public LandlordProfile $profile,
        public string $oldStatus,
        public string $newStatus,
        public ?string $portalUrl = null,
        public ?string $supportEmail = null
    ) {
        $this->profile->loadMissing('user');
    }

    public function build()
    {
        $landlordName = $this->profile->user?->display_name
            ?: ($this->profile->user?->name ?? 'there');

        $fmt = fn ($s) => ucfirst(strtolower(trim((string) $s)));

        $data = [
            'subject'      => 'Update on Your Landlord Profile Status – AssuredRent',
            'preheader'    => "Your landlord profile status was updated to {$fmt($this->newStatus)}.",
            'heading'      => "Hello {$landlordName},",
            'landlordName' => $landlordName,
            'landlordCode' => $this->profile->user?->landlord_id
                ?: ('LL-' . str_pad((string) ($this->profile->id ?? 0), 6, '0', STR_PAD_LEFT)),
            'oldStatus'    => $fmt($this->oldStatus ?: 'Pending'),
            'newStatus'    => $fmt($this->newStatus),
            'adminNote'    => $this->profile->admin_note,
            'updatedOn'    => now()->format('M j, Y'),
            'portalUrl'    => $this->portalUrl ?? route('landlord.profile.show'),
            'kycUrl'       => route('landlord.kyc.start'),
            'supportEmail' => $this->supportEmail ?? config('mail.from.address'),
        ];

        return $this->subject($data['subject'])
            ->view('emails.landlords.profile_status_updated', $data);
    }
}
