<?php

namespace App\Mail;

use App\Models\RentPaymentReport;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// add/update by tanmay das 22-12-26: admin alerts for a rent payment report -- "submitted" (payment pending) and
// "paid" (file it on FrontLobby and update the landlord within 72 hours)
class RentPaymentReportAdminMail extends Mailable
{
    use Queueable, SerializesModels;

    public const KIND_SUBMITTED = 'submitted';
    public const KIND_PAID = 'paid';

    public function __construct(public RentPaymentReport $report, public string $kind = self::KIND_SUBMITTED)
    {
    }

    public function envelope(): Envelope
    {
        $agr = $this->report->agreement_id ?: ('App #' . $this->report->application_id);

        return new Envelope(subject: $this->kind === self::KIND_PAID
            ? "[ACTION NEEDED] Rent payment report paid - file on FrontLobby within 72 hours - {$agr}"
            : "New rent payment report (payment pending) - {$agr}");
    }

    public function content(): Content
    {
        $report = $this->report;
        $report->loadMissing(['application.property.user', 'application.tenant', 'landlord', 'tenant']);
        $application = $report->application;
        $property = $application?->property;
        $landlord = $property?->user ?? $report->landlord;
        $tenant = $application?->tenant ?? $report->tenant;

        return new Content(
            view: 'emails.rent_reporting.admin_report',
            with: [
                'paid'           => $this->kind === self::KIND_PAID,
                'landlordName'   => $landlord?->name ?? 'Landlord',
                'landlordCode'   => $landlord?->landlord_id ?: $report->landlord_id,
                'landlordEmail'  => $landlord?->email,
                'tenantName'     => $tenant?->name ?? 'Tenant',
                'tenantCode'     => $tenant?->tenant_id ?: $report->tenant_id,
                'tenantEmail'    => $tenant?->email,
                'propertyTitle'  => $property?->property_title,
                'propertyCode'   => $property?->property_identifier,
                'applicationRef' => $application?->application_id ?: ('#' . $report->application_id),
                'agreementNo'    => $report->agreement_id ?: $application?->agreement_id,
                'rentTerms'      => $report->rent_terms_text,
                'months'         => $report->unpaid_month_labels,
                'note'           => $report->note,
                'invoiceNo'      => $report->invoice_no,
                'orderId'        => $report->txn_no,
                'feeAmount'      => number_format($report->amount_cents / 100, 2),
                'totalAmount'    => number_format($report->charged_cents / 100, 2),
                'paidAt'         => optional($report->paid_at)->format('d M Y, g:i A'),
                'dueAt'          => optional($report->admin_due_at)->format('d M Y, g:i A'),
                'adminUrl'       => route('admin.rent_payment_reports.show', $report),
                // add/update by tanmay das 22-12-26: months with due date / grace end, and IP + local time of each step
                'monthDetails'   => $report->monthDetails(),
                'submittedLocal' => \App\Models\RentReportingEvent::formatInZone($report->created_at, $report->client_timezone),
                'submittedIp'    => $report->client_ip,
                'paymentEvent'   => $report->latestEvent('payment_succeeded'),
                'consentLocal'   => \App\Models\RentReportingEvent::formatInZone($report->consent?->responded_at, $report->consent?->responded_timezone),
                'consentIp'      => $report->consent?->responded_ip,
                'dueLocal'       => $report->admin_due_at ? \App\Models\RentReportingEvent::formatInZone($report->admin_due_at, config('app.timezone')) : null,
            ]
        );
    }
}
