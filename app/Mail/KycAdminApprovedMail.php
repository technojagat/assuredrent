<?php

namespace App\Mail;

use App\Models\TenantKycVerification;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class KycAdminApprovedMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;
    public TenantKycVerification $kyc;

    public function __construct(User $user, TenantKycVerification $kyc)
    {
        $this->user = $user;
        $this->kyc = $kyc;
    }

    public function build()
    {
        $appName = config('app.name', 'AssuredRent');
        $subject = "Your KYC verification has been approved – {$appName}";
        // add/update by tanmay das 30-11-26: role-aware CTA URL & text for landlords vs tenants
        $isLandlord = $this->user->role === 'landlord';

        $data = [
            'user'       => $this->user,
            'kyc'        => $this->kyc,
            'subject'    => $subject,
            'heading'    => "Congratulations, {$this->user->display_name}!",
            'subheading' => 'Your KYC verification has been approved.',
            'actionUrl'  => $isLandlord ? route('landlord.properties.create') : route('tenant.properties.index'),
            'actionText' => $isLandlord ? 'Create Property' : 'Browse Properties',
            'preheader'  => $isLandlord
                ? 'Your KYC verification has been approved. You can now list and manage properties.'
                : 'Your KYC verification has been approved. You can now view and apply for properties.',
        ];

        return $this->subject($subject)
            ->view('emails.kyc_admin_approved', $data)
            ->text('emails.kyc_admin_approved_plain', $data);
    }
}