<?php

namespace App\Mail;

use App\Models\TenantApplication;
use App\Models\PropertyCommunication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ApplicationCommunicationMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TenantApplication $application,
        public PropertyCommunication $log,
        public string $senderRole = 'tenant' // 'tenant' or 'landlord'
    ) {}

    public function build()
    {
        $this->application->loadMissing(['tenant','property.user']);

        $appName      = config('app.name', 'AssuredRent');
        $supportEmail = config('mail.from.address') ?? 'support@example.com';
        $subject      = "Application Communication Update – {$appName}";

        // Recipient side (opposite of sender)
        $viewerRole = $this->senderRole === 'landlord' ? 'tenant' : 'landlord';

        $tenantName   = $this->application->tenant?->display_name
            ?: ($this->application->tenant?->name ?? 'Tenant');

        $landlordName = $this->application->property?->user?->display_name
            ?: ($this->application->property?->user?->name ?? 'Landlord');

        $greetingName = $viewerRole === 'tenant' ? $tenantName : $landlordName;

        $propertyTitle   = $this->application->property?->property_title ?? '—';
        $propertyAddress = $this->application->property?->property_address ?? null;
        $propertyLine    = trim(implode(' / ', array_filter([$propertyTitle, $propertyAddress])));

        $applicationId   = $this->application->application_id
            ?? ('PA-' . str_pad((string)$this->application->id, 6, '0', STR_PAD_LEFT));

        $agreementId     = $this->application->agreement_id ?? 'TBD';
        $finalMoveDate   = optional($this->application->final_move_on_date)->format('M j, Y') ?? 'TBD';
        $agreementDate   = optional($this->application->agreement_date)->format('M j, Y') ?? 'TBD';
        $submittedOn     = optional($this->application->submitted_at)->format('M j, Y') ?? '—';
        $status          = $this->application->status ?? '—';

        $sentOn          = optional($this->log->created_at)->format('M j, Y') ?? now()->format('M j, Y');

        $actionUrl = $viewerRole === 'tenant'
            ? route('tenant.applications.show', $this->application->id)
            : route('landlord.applications.show', $this->application->id);

        $data = [
            // layout/meta
            'subject'        => $subject,
            'preheader'      => "New message • Agreement {$agreementId}",
            'heading'        => "Hello {$greetingName},",

            // details
            'tenantName'     => $tenantName,
            'landlordName'   => $landlordName,
            'propertyLine'   => $propertyLine,
            'applicationId'  => $applicationId,
            'agreementId'    => $agreementId,
            'finalMoveDate'  => $finalMoveDate,
            'agreementDate'  => $agreementDate,
            'submittedOn'    => $submittedOn,
            'status'         => $status,
            'sentOn'         => $sentOn,

            // message body
            'messageText'    => $this->log->remarks ?? null,

            // links
            'portalUrl'      => $actionUrl,
            'supportEmail'   => $supportEmail,
        ];

        return $this->subject($subject)
            ->view('emails.property_applications.application_communication', $data)
            ->text('emails.property_applications.application_communication_plain', $data);
    }
}
