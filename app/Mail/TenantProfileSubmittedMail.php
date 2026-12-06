<?php

namespace App\Mail;

use App\Models\User;
use App\Models\TenantProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TenantProfileSubmittedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $user,
        public TenantProfile $profile,
        public int $referencesCount = 0,
        public int $documentsCount = 0,
    ) {}

    public function build()
    {
        $supportEmail = config('mail.from.address') ?? 'support@example.com';

        $tenantName = $this->user->display_name ?: ($this->user->name ?? 'there');

        // Use stored application_id if you have it; otherwise a readable fallback
        $applicationId = $this->profile->application_id
            ?? ('TA-' . str_pad((string)($this->profile->id ?? 0), 6, '0', STR_PAD_LEFT));

        $data = [
            'subject'         => '✅ Your Application Has Been Successfully Submitted',
            'preheader'       => 'We’ve received your details and shared them for review.',
            'heading'         => "Hello {$tenantName},",

            // Summary fields (profile-only)
            'tenantName'      => $tenantName,
            'submissionDate'  => now()->format('M j, Y'),
            'applicationId'   => $applicationId,
            'referencesCount' => $this->referencesCount,
            'documentsCount'  => $this->documentsCount,

            // Links & support
            'portalUrl'       => route('tenant.app.show'),
            'supportEmail'    => $supportEmail,
        ];

        return $this->subject($data['subject'])
            ->view('emails.tenants.profile_submitted', $data)
            ->text('emails.tenants.profile_submitted_plain', $data);
    }
}
