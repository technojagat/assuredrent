<?php

namespace App\Mail;

use App\Models\TenantApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

// add/update by tanmay das 29-09-26: tells the tenant that the landlord of a property they
// applied to has requested their contact info. Deliberately carries NO landlord contact
// details (email / mobile / address) -- only the application number, property name and the
// landlord's name. Replies go to AssuredRent, never to the landlord.
class TenantContactInfoRequestedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TenantApplication $application,
        public string $landlordName,
        public string $tenantName,
    ) {}

    public function build()
    {
        $supportEmail = config('mail.from.address');

        $data = [
            'subject'           => 'A landlord has requested your contact info',
            'preheader'         => "{$this->landlordName} requested your contact info for application {$this->application->application_id}.",
            'heading'           => $this->tenantName !== '' ? "Hello {$this->tenantName}," : 'Hello,',
            'landlordName'      => $this->landlordName,
            'applicationNumber' => $this->application->application_id,
            'propertyTitle'     => optional($this->application->property)->property_title,
            'applicationUrl'    => route('tenant.applications.show', $this->application),
            'supportEmail'      => $supportEmail,
        ];

        return $this->subject($data['subject'])
            ->replyTo($supportEmail, config('mail.from.name'))
            ->view('emails.tenants.contact_info_requested', $data);
    }
}
