<?php

namespace App\Mail;

use App\Models\IncomeVerification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class LandlordIncomeVerificationExpiredMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public IncomeVerification $verification
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Tenant Income Verification Expired'
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.bank_verification.landlord_expired',
            with: [
                'tenantName' => $this->verification->tenant->name ?? 'Tenant',
                'propertyLine' => trim(implode(' / ', array_filter([
                    $this->verification->property?->property_title,
                    $this->verification->property?->property_address,
                ]))),
                'applicationId' => $this->verification->reference_id,
                'landlordName' => $this->verification->landlord->name ?? 'Landlord', // add/update by tanmay das 10-11-26: the view needs it
                'expiresAt' => $this->verification->expires_at ?? now(), // add/update by tanmay das 10-11-26: the view needs it (was never passed, so the mail always failed)
            ]
        );
    }
}
