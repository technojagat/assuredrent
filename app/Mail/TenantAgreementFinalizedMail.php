<?php

namespace App\Mail;

use App\Models\TenantApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

// add/update by tanmay das 07-10-26: sent to the tenant when the landlord generates the agreement number on the
// applicants page -- their agreement is final. Landlord NAME only, like the other tenant mails; replies go to AssuredRent.
class TenantAgreementFinalizedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TenantApplication $application,
        public string $tenantName,
        public string $landlordName,
    ) {}

    public function build()
    {
        $app = $this->application;
        $supportEmail = config('mail.from.address');

        $data = [
            // add/update by tanmay das 14-10-26: says outright that the application was accepted
            'subject'        => 'Application accepted - Agreement ID ' . $app->agreement_id,
            'heading'        => $this->tenantName !== '' ? "Congratulations, {$this->tenantName}!" : 'Congratulations!',
            'agreementNo'    => $app->agreement_id,
            'applicationNo'  => $app->application_id,
            'propertyTitle'  => optional($app->property)->property_title,
            'landlordName'   => $this->landlordName,
            'moveInDate'     => optional($app->final_move_on_date)->format('l, F j, Y'),
            'applicationUrl' => route('tenant.applications.show', ['application' => $app, 'tab' => 'agreement']),
            'supportEmail'   => $supportEmail,
        ];

        return $this->subject($data['subject'])
            ->replyTo($supportEmail, config('mail.from.name'))
            ->view('emails.tenants.agreement_finalized', $data);
    }
}
