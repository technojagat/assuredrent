<?php

namespace App\Mail;

use App\Models\TenantKycVerification;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class KycAdminRejectedMail extends Mailable
{
    use Queueable, SerializesModels;

    public User $user;
    public TenantKycVerification $kyc;
    public string $reason;

    public function __construct(User $user, TenantKycVerification $kyc, string $reason)
    {
        $this->user = $user;
        $this->kyc = $kyc;
        $this->reason = $reason;
    }

    public function build()
    {
        $appName = config('app.name', 'AssuredRent');
        $subject = "Update on your KYC verification – {$appName}";
        // add/update by tanmay das 30-11-26: role-aware retry link
        $isLandlord = $this->user->role === 'landlord';

        $data = [
            'user'       => $this->user,
            'kyc'        => $this->kyc,
            'reason'     => $this->reason,
            'subject'    => $subject,
            'heading'    => "Update on your KYC verification, {$this->user->display_name}",
            'subheading' => 'We’re sorry — your KYC verification was rejected.',
            'actionUrl'  => $isLandlord ? route('landlord.kyc.start') : route('tenant.kyc.start'),
            'actionText' => 'Try Again',
            'preheader'  => 'Your KYC verification was rejected. Review the reason and start a new verification.',
        ];

        return $this->subject($subject)
            ->view('emails.kyc_admin_rejected', $data)
            ->text('emails.kyc_admin_rejected_plain', $data);
    }
}