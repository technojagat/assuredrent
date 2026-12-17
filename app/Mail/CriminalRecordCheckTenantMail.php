<?php

namespace App\Mail;

use App\Models\CriminalRecordCheck;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// add/update by tanmay das 11-12-26: tells the tenant the landlord requested a criminal record check and gives the
// Credibled link to complete it
class CriminalRecordCheckTenantMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public CriminalRecordCheck $check)
    {
    }

    public function envelope(): Envelope
    {
        $app = $this->check->application?->application_id ?: ('#' . $this->check->application_id);

        return new Envelope(subject: 'Action Required: Criminal Record Check for Application ' . $app);
    }

    public function content(): Content
    {
        $check = $this->check;
        $check->loadMissing(['application.property.user', 'application.tenant']);
        $application = $check->application;
        $property = $application?->property;
        $tenant = $application?->tenant ?? $check->tenant;
        $landlord = $property?->user ?? $check->landlord;

        return new Content(
            view: 'emails.criminal_record_check.tenant_requested',
            with: [
                'tenantName'     => $tenant?->display_name ?: ($tenant?->name ?? 'Tenant'),
                'landlordName'   => $landlord?->display_name ?: ($landlord?->name ?? 'The landlord'),
                'levelLabel'     => $check->level_label,
                'propertyTitle'  => $property?->property_title ?? 'the property',
                'propertyCode'   => $property?->property_identifier,
                'applicationRef' => $application?->application_id ?: ('#' . $check->application_id),
                'checkUrl'       => $check->credibled_application_url,
                // add/update by tanmay das 17-12-26: completion window and support contact shown in the email body
                'completeWithinHours' => 48,
                'supportEmail'   => \App\Support\Settings::get('SUPPORT_EMAIL') ?: config('mail.from.address'),
            ]
        );
    }
}
