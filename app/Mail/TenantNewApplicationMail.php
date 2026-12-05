<?php

namespace App\Mail;

use App\Models\TenantApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class TenantNewApplicationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public TenantApplication $application) {}

    public function build()
    {
        $appName      = config('app.name', 'AssuredRent');
        $subject      = "New Tenant Application Received – {$appName}";
        $supportEmail = config('mail.from.address') ?? 'support@example.com';

        // Eager relations if not loaded
        $this->application->loadMissing(['tenant', 'property.user']);

        $landlordName = $this->application->property?->user?->display_name
            ?: ($this->application->property?->user?->name ?? 'Landlord');

        $tenantName   = $this->application->tenant?->display_name
            ?: ($this->application->tenant?->name ?? '—');

        // Property line: Title / Address (safe fallbacks)
        $propertyTitle   = $this->application->property?->property_title ?? '—';
        $propertyAddress = $this->application->property?->property_address ?? null;
        $propertyLine    = trim(implode(' / ', array_filter([$propertyTitle, $propertyAddress])));

        $data = [
            'subject'        => $subject,
            'preheader'      => "New application for {$propertyTitle}.",
            'heading'        => "Hello {$landlordName},",

            // Body fields per your new format
            'landlordName'   => $landlordName,
            'tenantName'     => $tenantName,
            'propertyLine'   => $propertyLine,
            'applicationId'  => $this->application->application_id ?? ('PA-' . str_pad((string)$this->application->id, 6, '0', STR_PAD_LEFT)),
            'submittedOn'    => optional($this->application->submitted_at)->format('M j, Y') ?? now()->format('M j, Y'),

            // Links & support
            'portalUrl'      => route('landlord.properties.applications.index', $this->application->property_id),
            'supportEmail'   => $supportEmail,
        ];

        return $this->subject($subject)
            ->view('emails.property_applications.tenant_new_application', $data)
            ->text('emails.property_applications.tenant_new_application_plain', $data);
    }
}
