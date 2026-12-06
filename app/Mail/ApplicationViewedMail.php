<?php

namespace App\Mail;

use App\Models\TenantApplication;
use App\Models\User;
use App\Models\Property;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ApplicationViewedMail extends Mailable
{
    use Queueable, SerializesModels;

    public int $applicationIdPk;
    public ?string $applicationCode;
    public int $propertyId;
    public int $tenantId;
    public ?string $submittedAt;

    public function __construct(array $appLite)
    {
        // Expecting: ['id','application_id','property_id','tenant_id','submitted_at']
        $this->applicationIdPk = (int)$appLite['id'];
        $this->applicationCode = $appLite['application_id'] ?? null;
        $this->propertyId      = (int)$appLite['property_id'];
        $this->tenantId        = (int)$appLite['tenant_id'];
        $this->submittedAt     = $appLite['submitted_at'] ?? null;
    }

    public function build()
    {
        // Fetch only what we need (single columns)
        $tenant   = User::select('id','first_name','middle_name','last_name','name','email')
                        ->find($this->tenantId);
        $property = Property::select('id','property_title','property_address','user_id')
                            ->find($this->propertyId);
        $landlord = $property?->user()
                        ->select('id','first_name','middle_name','last_name','name','email')
                        ->first();

        $tenantName = $tenant?->display_name ?: ($tenant?->name ?? 'there');
        $landlordName = $landlord?->display_name ?: ($landlord?->name ?? 'Landlord');

        $propertyTitle   = $property?->property_title ?? '—';
        $propertyAddress = $property?->property_address ?? null;
        $propertyLine    = trim(implode(' / ', array_filter([$propertyTitle, $propertyAddress])));

        $subject = '👀 Your Application Has Been Viewed by the Landlord on AssuredRent';

        $data = [
            'subject'       => $subject,
            'preheader'     => "The landlord viewed your application for {$propertyTitle}.",
            'heading'       => "Hello {$tenantName},",

            'tenantName'    => $tenantName,
            'landlordName'  => $landlordName,
            'propertyLine'  => $propertyLine,
            'applicationId' => $this->applicationCode ?: ('PA-' . str_pad((string)$this->applicationIdPk, 6, '0', STR_PAD_LEFT)),
            'viewedOn'      => now()->format('M j, Y'),

            'portalUrl'     => route('tenant.applications.show', $this->applicationIdPk), // pass id, not whole model
        ];

        return $this->subject($subject)
            ->view('emails.property_applications.application_viewed', $data)
            ->text('emails.property_applications.application_viewed_plain', $data);
    }
}
