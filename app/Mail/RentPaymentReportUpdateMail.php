<?php

namespace App\Mail;

use App\Models\RentPaymentReport;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

// add/update by tanmay das 22-12-26: the admin's FrontLobby update on a rent payment report, sent to the landlord
class RentPaymentReportUpdateMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public RentPaymentReport $report)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Update on your rent payment report ' . $this->report->invoice_no . ': '
            . RentPaymentReport::reportStatusLabel($this->report->report_status));
    }

    public function content(): Content
    {
        $report = $this->report;
        $report->loadMissing(['application.property.user', 'application.tenant']);
        $application = $report->application;
        $landlord = $application?->property?->user ?? $report->landlord;

        return new Content(
            view: 'emails.rent_reporting.landlord_update',
            with: [
                'landlordName'   => $landlord?->display_name ?: ($landlord?->name ?? 'Landlord'),
                'tenantName'     => $application?->tenant?->name ?? 'the tenant',
                'propertyTitle'  => $application?->property?->property_title,
                'agreementNo'    => $report->agreement_id,
                'invoiceNo'      => $report->invoice_no,
                'months'         => $report->unpaid_months_text,
                'statusLabel'    => RentPaymentReport::reportStatusLabel($report->report_status),
                'reported'       => $report->report_status === RentPaymentReport::REPORT_REPORTED,
                'adminMessage'   => $report->admin_update_message,
                'statusUrl'      => route('landlord.applications.rent-reporting.show', $report->application_id),
                // add/update by tanmay das 22-12-26: months with due date / grace end, when the update was posted, and the
                // landlord's own submission (IP + local time)
                'monthDetails'   => $report->monthDetails(),
                'updatedLocal'   => \App\Models\RentReportingEvent::formatInZone($report->admin_updated_at,
                    $report->latestEvent('admin_updated')?->timezone ?: ($report->client_timezone ?: config('app.timezone'))),
                'submittedLocal' => \App\Models\RentReportingEvent::formatInZone($report->created_at, $report->client_timezone),
                'submittedIp'    => $report->client_ip,
            ]
        );
    }
}
