<?php

namespace App\Mail;

use App\Models\TenantApplication;
use App\Models\PropertyCommunication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class ApplicationAgreementMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TenantApplication $application,
        public string $senderRole = 'landlord',      // 'landlord' or 'tenant' (who triggered)
        public ?PropertyCommunication $log = null
    ) {}

    public function build()
    {
        // Load minimal but sufficient relations
        $this->application->loadMissing(['tenant','property.user']);

        $appName      = config('app.name', 'AssuredRent');
        $supportEmail = config('mail.from.address') ?? 'support@example.com';
        $subject      = "Application Update – {$appName}";

        // Who will read this? (opposite of sender)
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

        $actionUrl = $viewerRole === 'tenant'
            ? route('tenant.applications.show', $this->application->id)
            : route('landlord.applications.show', $this->application->id);

        $data = [
            // layout/meta
            'subject'        => $subject,
            'preheader'      => trim("Agreement {$agreementId} • Status: {$status}"),
            'heading'        => "Hello {$greetingName},",

            // details block
            'tenantName'     => $tenantName,
            'landlordName'   => $landlordName,
            'propertyLine'   => $propertyLine,
            'applicationId'  => $applicationId,
            'agreementId'    => $agreementId,
            'finalMoveDate'  => $finalMoveDate,
            'agreementDate'  => $agreementDate,
            'submittedOn'    => $submittedOn,
            'status'         => $status,

            // misc
            'portalUrl'      => $actionUrl,
            'supportEmail'   => $supportEmail,
            'log'            => $this->log,         // optional remark to show
            'senderRole'     => $this->senderRole,
        ];

        return $this->subject($subject)
            ->view('emails.property_applications.application_agreement', $data)
            ->text('emails.property_applications.application_agreement_plain', $data);
    }
}
