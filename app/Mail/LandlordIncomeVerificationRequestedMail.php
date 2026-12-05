<?php

namespace App\Mail;

use App\Models\IncomeVerification;
use App\Models\TenantApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// add/update by tanmay das 28-10-26: confirmation to the landlord that their income-verification request
// went out to the tenant. Sent synchronously (no ShouldQueue) -- the live server has no queue worker.
class LandlordIncomeVerificationRequestedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TenantApplication $application,
        public IncomeVerification $verification,
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Income Verification Request Sent - ' . ($this->application->application_id ?: 'Application #' . $this->application->id)
        );
    }

    public function content(): Content
    {
        $property = $this->application->property;
        $landlord = $property?->user;
        $tenant = $this->application->tenant;

        return new Content(
            view: 'emails.bank_verification.landlord_requested',
            with: [
                'landlordName' => $landlord?->display_name ?: ($landlord?->name ?? 'Landlord'),
                'tenantName' => $tenant?->display_name ?: ($tenant?->name ?? 'the tenant'),
                'tenantCode' => $tenant?->tenant_id,
                'propertyTitle' => $property?->property_title ?? 'your property',
                'propertyCode' => $property?->property_identifier,
                'propertyAddress' => $property?->property_address,
                'applicationId' => $this->application->application_id
                    ?: 'PA-' . str_pad((string) $this->application->id, 6, '0', STR_PAD_LEFT),
                'sentAt' => $this->verification->email_sent_at,
                'expiresAt' => $this->verification->expires_at,
                'applicationUrl' => route('landlord.applications.show', [
                    'application' => $this->application->id,
                    'tab' => 'tenant-profile',
                    'sub' => 'income',
                ]),
            ]
        );
    }
}
