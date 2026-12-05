<?php

namespace App\Mail;

use App\Models\IncomeVerification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class IncomeVerificationSuccessMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public IncomeVerification $verification
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Income Verification Completed Successfully'
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.bank_verification.tenant_success',
            with: [
                'selfRequested' => $this->verification->isSelfRequested(), // add/update by tanmay das 04-12-26
                'tenantName' => $this->verification->tenant->name ?? 'Tenant',
                'propertyLine' => trim(implode(' / ', array_filter([
                    $this->verification->property?->property_title,
                    $this->verification->property?->property_address,
                ]))),
                'applicationId' => $this->verification->reference_id,
                'verifiedAt' => $this->verification->verified_at,
            ]
        );
    }
}