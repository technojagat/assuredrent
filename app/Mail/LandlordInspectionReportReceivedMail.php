<?php

namespace App\Mail;

use App\Models\TenantApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

// add/update by tanmay das 06-10-26: tells the landlord the tenant uploaded the move-in inspection report.
// The report is attached, and the confirmation wording the tenant accepted with it is quoted. No tenant
// contact details. Sent from Tenant\PropertyApplyController::uploadInspectionReport().
class LandlordInspectionReportReceivedMail extends Mailable
{
    use Queueable, SerializesModels;

    /**
     * @param array<int, string> $consentPoints  the confirmation wording the tenant ticked (snapshot)
     */
    public function __construct(
        public TenantApplication $application,
        public string $landlordName,
        public string $tenantName,
        public ?string $reportPath,          // absolute path of the uploaded report, or null
        public ?string $reportName,
        public array $consentPoints = [],
    ) {}

    public function build()
    {
        $app = $this->application;

        $data = [
            'subject'       => 'Move-in inspection report received for application ' . $app->application_id,
            'heading'       => $this->landlordName !== '' ? "Hello {$this->landlordName}," : 'Hello,',
            'tenantName'    => $this->tenantName,
            'applicationNo' => $app->application_id,
            'propertyTitle' => optional($app->property)->property_title,
            'moveInDate'    => optional($app->final_move_on_date)->format('l, F j, Y'),
            // add/update by tanmay das 28-10-26: in the zone the tenant uploaded from (same as the Move-in tab)
            'uploadedAt'    => $app->inspection_report_uploaded_display ?: now()->format('d M Y, g:i A'),
            'hasAttachment' => (bool) $this->reportPath,
            'consentPoints' => $this->consentPoints,
            'reviewUrl'     => route('landlord.applications.show', ['application' => $app, 'tab' => 'prerequisites']),
            'supportEmail'  => config('mail.from.address'),
        ];

        $mail = $this->subject($data['subject'])->view('emails.landlords.inspection_report_received', $data);

        if ($this->reportPath) {
            $ext = pathinfo($this->reportPath, PATHINFO_EXTENSION) ?: 'pdf';
            $mail->attach($this->reportPath, ['as' => 'Move_In_Inspection_Report_' . $app->application_id . '.' . $ext]);
        }

        return $mail;
    }
}
