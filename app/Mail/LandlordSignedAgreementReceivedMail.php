<?php

namespace App\Mail;

use App\Models\TenantApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

// add/update by tanmay das 06-10-26: tells the landlord the tenant has uploaded the signed agreement,
// with the signed copy attached, so they can review it and generate the agreement number from the
// applicants page. Sent from Tenant uploadSignedAgreement() (which lives in the Landlord controller).
class LandlordSignedAgreementReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TenantApplication $application,
        public string $landlordName,
        public string $tenantName,
        public ?string $signedPath,      // absolute path of the signed copy, or null
    ) {}

    public function build()
    {
        $app = $this->application;

        $data = [
            'subject'       => 'Signed agreement received for application ' . $app->application_id,
            'heading'       => $this->landlordName !== '' ? "Hello {$this->landlordName}," : 'Hello,',
            'tenantName'    => $this->tenantName,
            'applicationNo' => $app->application_id,
            'propertyTitle' => optional($app->property)->property_title,
            'moveInDate'    => optional($app->final_move_on_date)->format('l, F j, Y'),
            // add/update by tanmay das 28-10-26: in the zone the tenant uploaded from (same as the Agreement tab)
            'uploadedAt'    => $app->signed_agreement_uploaded_display ?: now()->format('d M Y, g:i A'),
            'hasAttachment' => (bool) $this->signedPath,
            'reviewUrl'     => $app->property_id ? route('landlord.properties.applicants', $app->property_id) : null,
            'supportEmail'  => config('mail.from.address'),
        ];

        $mail = $this->subject($data['subject'])->view('emails.landlords.signed_agreement_received', $data);

        if ($this->signedPath) {
            $mail->attach($this->signedPath, ['as' => 'Signed_Agreement_' . $app->application_id . '.pdf']);
        }

        return $mail;
    }
}
