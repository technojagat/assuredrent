<?php

namespace App\Mail;

use App\Models\TenantProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TenantProfileStatusUpdatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TenantProfile $profile,
        public string $oldStatus,
        public string $newStatus,
        public ?string $applicationId = null,
        public ?string $portalUrl = null,
        public ?string $supportEmail = null
    ) {
        $this->profile->loadMissing('user');
    }

    public function build()
    {
        $tenantName = $this->profile->user?->display_name
            ?: ($this->profile->user?->name ?? 'there');

        $fmt = fn ($s) => ucfirst(strtolower(trim((string) $s)));

        $data = [
            // Meta
            'subject'       => '🔔 Update on Your Application Status – AssuredRent',
            'preheader'     => "Status updated to {$fmt($this->newStatus)}.",
            'heading'       => "Hello {$tenantName},",

            // Details (profile-only)
            'tenantName'    => $tenantName,
            'applicationId' => $this->applicationId
                ?: ($this->profile->application_id
                    ?: ('TA-' . str_pad((string)($this->profile->id ?? 0), 6, '0', STR_PAD_LEFT))),
            'oldStatus'     => $fmt($this->oldStatus ?: 'Applied'),
            'newStatus'     => $fmt($this->newStatus),
            'updatedOn'     => now()->format('M j, Y'),

            // Links & support
            'portalUrl'     => $this->portalUrl ?? route('tenant.app.show'),
            'supportEmail'  => $this->supportEmail ?? config('mail.from.address'),
        ];

        return $this->subject($data['subject'])
            ->view('emails.tenants.profile_status_updated', $data);
    }
}
