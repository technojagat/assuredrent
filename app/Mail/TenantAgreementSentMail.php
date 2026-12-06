<?php

namespace App\Mail;

use App\Models\TenantApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

// add/update by tanmay das 06-10-26: sent to the tenant when the landlord finalizes them on the
// applicants page. Attaches the landlord's agreement / lease copy and the admin's generic move-in
// inspection form (either is skipped if its file is missing). Like the other tenant mails it carries
// the landlord's NAME only -- no landlord contact details -- and replies go to AssuredRent.
class TenantAgreementSentMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param string|null $agreementPath   absolute path of the agreement file, or null
     * @param string|null $inspectionPath  absolute path of the move-in inspection form, or null
     */
    public function __construct(
        public TenantApplication $application,
        public string $tenantName,
        public string $landlordName,
        public ?string $agreementPath,
        public ?string $inspectionPath,
    ) {}

    public function build()
    {
        $supportEmail = config('mail.from.address');
        $app = $this->application;

        $data = [
            'subject'        => 'Your rental agreement is ready to sign',
            'heading'        => $this->tenantName !== '' ? "Hello {$this->tenantName}," : 'Hello,',
            'landlordName'   => $this->landlordName,
            'applicationNo'  => $app->application_id,
            'agreementNo'    => $app->agreement_id,
            'propertyTitle'  => optional($app->property)->property_title,
            'meetingDate'    => optional($app->in_person_meeting_date)->format('l, F j, Y'),
            'moveInDate'     => optional($app->final_move_on_date)->format('l, F j, Y'),
            'signByDate'     => optional($app->agreement_sign_by)->format('l, F j, Y'),
            'hasAgreement'   => (bool) $this->agreementPath,
            'hasInspection'  => (bool) $this->inspectionPath,
            'applicationUrl' => route('tenant.applications.show', ['application' => $app, 'tab' => 'agreement']),
            'supportEmail'   => $supportEmail,
        ];

        $mail = $this->subject($data['subject'])
            ->replyTo($supportEmail, config('mail.from.name'))
            ->view('emails.tenants.agreement_sent', $data);

        if ($this->agreementPath) {
            $ext = pathinfo($this->agreementPath, PATHINFO_EXTENSION) ?: 'pdf';
            $mail->attach($this->agreementPath, ['as' => 'Rental_Agreement_' . ($app->agreement_id ?: $app->id) . '.' . $ext]);
        }
        if ($this->inspectionPath) {
            $ext = pathinfo($this->inspectionPath, PATHINFO_EXTENSION) ?: 'pdf';
            $mail->attach($this->inspectionPath, ['as' => 'Move_In_Inspection_Form.' . $ext]);
        }

        return $mail;
    }
}
