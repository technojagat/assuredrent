<?php

namespace App\Mail;

use App\Models\RentReportingConsent;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// add/update by tanmay das 22-12-26: tells the landlord whether the tenant approved or declined rent payment reporting
class RentReportingConsentResponseMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public RentReportingConsent $consent)
    {
    }

    public function envelope(): Envelope
    {
        $word = $this->consent->isApproved() ? 'approved' : 'declined';
        $app = $this->consent->application?->application_id ?: ('#' . $this->consent->application_id);

        return new Envelope(subject: "Tenant {$word} Rent Payment Reporting - Application {$app}");
    }

    /** add/update by tanmay das 22-12-26: "January 2027: from 05 Jan 2027 until 12 Jan 2027, 11:59 PM (America/Halifax)" */
    private function firstWindow(): ?string
    {
        $consent = $this->consent;
        if (!$consent->isApproved() || !$consent->application) {
            return null;
        }
        $data = \App\Services\RentPaymentScheduleService::months($consent, $consent->application);
        $row = collect($data['rows'])->firstWhere('state', \App\Services\RentPaymentScheduleService::STATE_REPORTABLE) ?? $data['next'];
        if (!$row) {
            return null;
        }

        return $row['label'] . ': from ' . $row['due']->format('d M Y') . ' until '
            . \App\Models\RentReportingEvent::formatInZone($row['grace_end'], $data['tz']);
    }

    public function content(): Content
    {
        $consent = $this->consent;
        $consent->loadMissing(['application.property.user', 'application.tenant']);
        $application = $consent->application;
        $property = $application?->property;
        $landlord = $property?->user ?? $consent->landlord;
        $tenant = $application?->tenant ?? $consent->tenant;

        return new Content(
            view: 'emails.rent_reporting.landlord_consent_response',
            with: [
                'approved'       => $consent->isApproved(),
                'landlordName'   => $landlord?->display_name ?: ($landlord?->name ?? 'Landlord'),
                'tenantName'     => $tenant?->display_name ?: ($tenant?->name ?? 'The tenant'),
                'propertyTitle'  => $property?->property_title ?? 'the property',
                'propertyCode'   => $property?->property_identifier,
                'applicationRef' => $application?->application_id ?: ('#' . $consent->application_id),
                'agreementNo'    => $application?->agreement_id ?: $consent->agreement_id,
                'respondedAt'    => optional($consent->responded_at)->format('d M Y, g:i A'),
                'actionUrl'      => route('landlord.properties.applicants', $consent->property_id ?: $application?->property_id),
                // add/update by tanmay das 22-12-26: reporting window rules, the first window, and when/where the tenant answered
                'graceDays'      => \App\Services\RentPaymentScheduleService::graceDays(),
                'rentTerms'      => \App\Models\TenantApplication::rentTermsText($application?->final_rent_amount, $application?->rent_due_day),
                'firstWindow'    => $this->firstWindow(),
                'respondedLocal' => \App\Models\RentReportingEvent::formatInZone($consent->responded_at, $consent->responded_timezone),
                'respondedIp'    => $consent->responded_ip,
            ]
        );
    }
}
