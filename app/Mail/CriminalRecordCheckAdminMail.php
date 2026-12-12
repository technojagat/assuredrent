<?php

namespace App\Mail;

use App\Models\CriminalRecordCheck;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// add/update by tanmay das 11-12-26: admin alert for a new paid Canadian Criminal Record Check (incl. Credibled failures)
class CriminalRecordCheckAdminMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public CriminalRecordCheck $check)
    {
    }

    public function envelope(): Envelope
    {
        $level = $this->check->level === CriminalRecordCheck::LEVEL_ENHANCED ? 'Enhanced' : 'Basic';
        $prefix = $this->check->credibled_check_uuid ? '' : '[ACTION NEEDED] ';
        $app = $this->check->application?->application_id ?: ('#' . $this->check->application_id);

        return new Envelope(subject: "{$prefix}{$level} Criminal Record Check requested - {$app}");
    }

    public function content(): Content
    {
        $check = $this->check;
        $check->loadMissing(['application.property.user', 'application.tenant']);
        $application = $check->application;
        $property = $application?->property;
        $landlord = $property?->user ?? $check->landlord;
        $tenant = $application?->tenant ?? $check->tenant;
        $data = $check->invoiceData();

        return new Content(
            view: 'emails.criminal_record_check.admin_requested',
            with: $data + [
                'levelShort'      => $check->level === CriminalRecordCheck::LEVEL_ENHANCED ? 'Enhanced' : 'Basic',
                'levelLabel'      => $check->level_label,
                'landlordName'    => $landlord?->name ?? 'Landlord',
                'landlordCode'    => $landlord?->landlord_id ?: $check->landlord_id,
                'tenantName'      => $tenant?->name ?? 'Tenant',
                'tenantCode'      => $tenant?->tenant_id ?: $check->tenant_id,
                'propertyTitle'   => $property?->property_title,
                'propertyCode'    => $property?->property_identifier,
                'applicationRef'  => $application?->application_id ?: ('#' . $check->application_id),
                'assuredAmount'   => number_format($check->amount_cents / 100, 2),
                'credibledAmount' => number_format($check->credibled_amount_cents / 100, 2),
                'marginAmount'    => number_format($check->margin_cents / 100, 2),
                'checkUuid'       => $check->credibled_check_uuid,
                'credibledStatus' => $check->credibled_status,
                'credibledError'  => $check->credibled_error,
                'adminUrl'        => route('admin.criminal_record_checks.show', $check),
            ]
        );
    }
}
