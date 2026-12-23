<?php

namespace App\Mail;

use App\Models\RentReportingConsent;
use App\Models\TenantApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// add/update by tanmay das 22-12-26: asks the tenant to approve that the landlord may report their rent payments to
// FrontLobby. Sent synchronously (no ShouldQueue) -- the live server has no queue worker.
class RentReportingConsentRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public RentReportingConsent $consent)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: 'Action Required: Approve Rent Payment Reporting for Agreement ' . ($this->consent->agreement_id ?: ''));
    }

    public function content(): Content
    {
        $consent = $this->consent;
        $consent->loadMissing(['application.property.user', 'application.tenant']);
        $application = $consent->application;
        $property = $application?->property;
        $tenant = $application?->tenant ?? $consent->tenant;
        $landlord = $property?->user ?? $consent->landlord;

        return new Content(
            view: 'emails.rent_reporting.tenant_consent_request',
            with: [
                'tenantName'     => $tenant?->display_name ?: ($tenant?->name ?? 'Tenant'),
                'landlordName'   => $landlord?->display_name ?: ($landlord?->name ?? 'Your landlord'),
                'propertyTitle'  => $property?->property_title ?? 'the property',
                'propertyCode'   => $property?->property_identifier,
                'applicationRef' => $application?->application_id ?: ('#' . $consent->application_id),
                'agreementNo'    => $application?->agreement_id ?: $consent->agreement_id,
                'rentTerms'      => TenantApplication::rentTermsText($application?->final_rent_amount, $application?->rent_due_day),
                'consentUrl'     => route('tenant.rent-reporting.consent.show', $consent->token),
                'consentText'    => RentReportingConsent::CONSENT_TEXT,
                'supportEmail'   => \App\Support\Settings::get('SUPPORT_EMAIL') ?: config('mail.from.address'),
                // add/update by tanmay das 22-12-26: grace period rule + when/where the request was sent from
                'graceDays'      => \App\Services\RentPaymentScheduleService::graceDays(),
                'requestedAt'    => \App\Models\RentReportingEvent::formatInZone($consent->requested_at, $consent->requested_timezone),
            ]
        );
    }
}
