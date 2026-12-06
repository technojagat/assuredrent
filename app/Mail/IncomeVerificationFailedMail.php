<?php

namespace App\Mail;

use App\Models\IncomeVerification;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;

/**
 * add/update by tanmay das 04-12-26: sent to the tenant and to the landlord when Inverite reports the tenant's
 * income verification as failed (webhook, polling or the local simulator). Not ShouldQueue: the live server has no
 * queue worker, callers use sendNow().
 */
class IncomeVerificationFailedMail extends Mailable
{
    public function __construct(
        public IncomeVerification $verification,
        public string $recipientRole // 'tenant' | 'landlord'
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->recipientRole === 'landlord'
                ? 'Tenant Income Verification Was Not Completed - ' . $this->applicationNumber()
                : 'Your Income Verification Was Not Completed'
        );
    }

    public function content(): Content
    {
        $v = $this->verification;
        $isLandlord = $this->recipientRole === 'landlord';
        $property = $v->property;

        return new Content(
            view: 'emails.bank_verification.failed',
            with: [
                'heading'        => 'Hello ' . (($isLandlord ? $property?->user?->name : $v->tenant?->name) ?: ($isLandlord ? 'Landlord' : 'there')) . ',',
                'isLandlord'     => $isLandlord,
                'selfRequested'  => $v->isSelfRequested(), // add/update by tanmay das 04-12-26
                'tenantName'     => $v->tenant?->name ?: 'The tenant',
                'tenantCode'     => $v->tenant?->tenant_id,
                'propertyTitle'  => $property?->property_title,
                'propertyId'     => $property?->property_identifier,
                'applicationNo'  => $this->applicationNumber(),
                'failedAt'       => now()->format('d M Y, g:i A'),
                'actionUrl'      => $isLandlord
                    ? route('landlord.applications.show', ['application' => $v->application_id, 'tab' => 'tenant-profile', 'sub' => 'income'])
                    : ($v->isSelfRequested() ? route('tenant.app.show') . '#income' : route('tenant.dashboard')),
                'actionText'     => $isLandlord ? 'Open the application' : 'Go to my dashboard',
            ]
        );
    }

    private function applicationNumber(): string
    {
        return (string) ($this->verification->reference_id
            ?: optional($this->verification->application)->application_id
            ?: ('#' . $this->verification->application_id));
    }
}
