<?php

namespace App\Mail;

use App\Models\RentPaymentReport;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// add/update by tanmay das 22-12-26: landlord's invoice/receipt for a rent payment report (same layout as the criminal
// record check invoice); says the admin team will update them within 72 hours
class RentPaymentReportInvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public RentPaymentReport $report)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->report->invoiceData()['subject']);
    }

    public function content(): Content
    {
        $report = $this->report;
        $data = $report->invoiceData();
        $application = $report->application;
        $property = $application?->property;

        return new Content(
            view: 'emails.rent_reporting.landlord_invoice',
            with: $data + [
                'preheader'      => 'Your invoice for Rent Payment Reporting',
                'propertyTitle'  => $property?->property_title,
                'propertyCode'   => $property?->property_identifier,
                'applicationRef' => $application?->application_id ?: ('#' . $report->application_id),
                'agreementNo'    => $report->agreement_id,
                'months'         => $report->unpaid_months_text,
                'slaHours'       => RentPaymentReport::ADMIN_SLA_HOURS,
                'statusUrl'      => route('landlord.applications.rent-reporting.show', $report->application_id),
                // add/update by tanmay das 22-12-26: months with due date / grace end, and where/when it was submitted and paid
                'monthDetails'   => $report->monthDetails(),
                'submittedLocal' => \App\Models\RentReportingEvent::formatInZone($report->created_at, $report->client_timezone),
                'submittedIp'    => $report->client_ip,
                'paymentEvent'   => $report->latestEvent('payment_succeeded'),
            ]
        );
    }
}
