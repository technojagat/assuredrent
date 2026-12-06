<?php

namespace App\Mail;

use App\Models\TenantApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

// add/update by tanmay das 07-10-26: confirmation to the landlord after they generate the agreement number --
// which tenant the final agreement is with, and how many other applicants were told the property is rented out.
class LandlordAgreementFinalizedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TenantApplication $application,
        public string $landlordName,
        public string $tenantName,
        public int $otherApplicantsNotified,
    ) {}

    public function build()
    {
        $app = $this->application;

        $data = [
            'subject'        => 'Final agreement ' . $app->agreement_id . ' - ' . $this->tenantName,
            'heading'        => $this->landlordName !== '' ? "Hello {$this->landlordName}," : 'Hello,',
            'agreementNo'    => $app->agreement_id,
            'agreementDate'  => $app->agreement_date_display, // add/update by tanmay das 28-10-26
            'applicationNo'  => $app->application_id,
            'propertyTitle'  => optional($app->property)->property_title,
            'tenantName'     => $this->tenantName,
            'tenantId'       => optional($app->tenant)->tenant_id,
            'moveInDate'     => optional($app->final_move_on_date)->format('l, F j, Y'),
            'notified'       => $this->otherApplicantsNotified,
            'applicationUrl' => route('landlord.applications.show', ['application' => $app, 'tab' => 'agreement']),
            'supportEmail'   => config('mail.from.address'),
        ];

        return $this->subject($data['subject'])->view('emails.landlords.agreement_finalized', $data);
    }
}
