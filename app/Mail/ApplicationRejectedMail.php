<?php

namespace App\Mail;

use App\Models\TenantApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ApplicationRejectedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public TenantApplication $application) {}

    public function build()
    {
        // Ensure relations are present
        $this->application->loadMissing(['tenant', 'property.user']);

        $subject      = 'Your Application Has Been Rejected by the Landlord on AssuredRent';

        $tenantName   = $this->application->tenant?->display_name
                        ?: ($this->application->tenant?->name ?? 'there');

        $landlordName = $this->application->property?->user?->display_name
                        ?: ($this->application->property?->user?->name ?? 'Landlord');

        $propertyTitle   = $this->application->property?->property_title ?? '—';
        $propertyAddress = $this->application->property?->property_address ?? null;
        $propertyLine    = trim(implode(' / ', array_filter([$propertyTitle, $propertyAddress])));

        $data = [
            // meta (your base layout reads these)
            'subject'      => $subject,
            'preheader'    => "Your application {$this->application->application_id} was rejected.",
            'heading'      => "Hello {$tenantName},",

            // body fields (exact to your spec)
            'tenantName'   => $tenantName,
            'landlordName' => $landlordName,
            'propertyLine' => $propertyLine,
            'applicationId'=> $this->application->application_id
                              ?? ('PA-' . str_pad((string)$this->application->id, 6, '0', STR_PAD_LEFT)),
            'viewedOn'     => now()->format('M j, Y'), // using the label you requested

            // (Optional) keep a link handy, but we won't render a button in the blade
            'portalUrl'    => route('tenant.applications.show', $this->application),
        ];

        return $this->subject($subject)
            ->view('emails.property_applications.application_rejected', $data)
            ->text('emails.property_applications.application_rejected_plain', $data);
    }
}
