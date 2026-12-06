<?php

namespace App\Mail;

use App\Models\IncomeVerification;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

class IncomeVerificationReminderMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public IncomeVerification $verification
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: 'Reminder: Complete Your Income Verification'
        );
    }

    public function content(): Content
    {
        $tenant = $this->verification->tenant;
        $property = $this->verification->property;

        return new Content(
            view: 'emails.bank_verification.reminder',
            with: [
                'tenantName' => $tenant->display_name
                    ?? trim(collect([
                        $tenant->first_name,
                        $tenant->middle_name,
                        $tenant->last_name,
                    ])->filter()->implode(' ')),

                'verificationUrl' => $this->verification->iframe_url,

                'propertyLine' => trim(
                    implode(' / ', array_filter([
                        $property?->property_title,
                        $property?->property_address,
                    ]))
                ),

                'expiresAt' => $this->verification->expires_at,
            ]
        );
    }
}