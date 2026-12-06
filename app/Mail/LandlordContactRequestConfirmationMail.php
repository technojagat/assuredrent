<?php

namespace App\Mail;

use App\Models\TenantApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

// add/update by tanmay das 29-09-26: confirmation to the landlord after they accept the
// "Request for Contact info" consent -- lists every point they agreed to.
class LandlordContactRequestConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param  array<int, array{label: string, description: ?string}>  $points
     */
    public function __construct(
        public TenantApplication $application,
        public string $landlordName,
        public string $tenantName,
        public array $points,
    ) {}

    public function build()
    {
        $data = [
            'subject'           => 'Contact info request sent for application ' . $this->application->application_id,
            'preheader'         => "You agreed to the terms and requested {$this->tenantName}'s contact details.",
            'heading'           => $this->landlordName !== '' ? "Hello {$this->landlordName}," : 'Hello,',
            'tenantName'        => $this->tenantName,
            'applicationNumber' => $this->application->application_id,
            'propertyTitle'     => optional($this->application->property)->property_title,
            'requestedAt'       => now()->format('d M Y, g:i A'),
            'points'            => $this->points,
            'supportEmail'      => config('mail.from.address'),
        ];

        return $this->subject($data['subject'])
            ->view('emails.landlords.contact_request_confirmation', $data);
    }
}
