<?php

namespace App\Mail;

use App\Models\CriminalRecordCheck;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Mail\Mailables\Content;
use Illuminate\Mail\Mailables\Envelope;
use Illuminate\Queue\SerializesModels;

// add/update by tanmay das 11-12-26: landlord's invoice/receipt for a Canadian Criminal Record Check. Sent
// synchronously (no ShouldQueue) -- the live server has no queue worker, same as the income-verification mails.
class CriminalRecordCheckInvoiceMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public CriminalRecordCheck $check)
    {
    }

    public function envelope(): Envelope
    {
        return new Envelope(subject: $this->check->invoiceData()['subject']);
    }

    public function content(): Content
    {
        $data = $this->check->invoiceData();
        $application = $this->check->application;
        $property = $application?->property;

        return new Content(
            view: 'emails.criminal_record_check.landlord_invoice',
            with: $data + [
                'preheader'      => 'Your invoice for the ' . $this->check->level_label,
                'levelLabel'     => $this->check->level_label,
                'tenantCode'     => $application?->tenant?->tenant_id,
                'propertyTitle'  => $property?->property_title,
                'propertyCode'   => $property?->property_identifier,
                'applicationRef' => $application?->application_id ?: ('#' . $this->check->application_id),
                'submitted'      => (bool) $this->check->credibled_check_uuid,
                'statusUrl'      => route('landlord.applications.criminal.show', $this->check->application_id),
            ]
        );
    }
}
