<?php

namespace App\Mail;

use Carbon\CarbonInterface;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class IncomeVerificationMail extends Mailable implements ShouldQueue
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $tenantName,
        public string $landlordName,
        public string $propertyLine,
        public string $applicationId,
        public string $verificationUrl,
        public string $portalUrl,
        public CarbonInterface $expiresAt,
        public bool $selfRequested = false, // add/update by tanmay das 04-12-26: started by the tenant from their profile
    ) {}

    public function envelope(): Envelope
    {
        return new Envelope(
            subject: $this->selfRequested
                ? 'Complete Your Income Verification'
                : 'Income Verification Required for Your Rental Application'
        );
    }

    public function content(): Content
    {
        return new Content(
            view: 'emails.bank_verification.income',
            with: [
                'preheader'       => $this->selfRequested
                    ? 'Complete the income verification you started on your profile.'
                    : 'Your landlord has requested income verification for your rental application.',
                'selfRequested'   => $this->selfRequested,
                'tenantName'      => $this->tenantName,
                'landlordName'    => $this->landlordName,
                'propertyLine'    => $this->propertyLine,
                'applicationId'   => $this->applicationId,
                'verificationUrl' => $this->verificationUrl,
                'portalUrl'       => $this->portalUrl,
                'expiresAt'       => $this->expiresAt,
            ]
        );
    }
}
