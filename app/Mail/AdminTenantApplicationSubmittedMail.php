<?php

namespace App\Mail;

use App\Models\TenantProfile;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AdminTenantApplicationSubmittedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public \App\Models\User $user,
        public TenantProfile $profile,
        public int $referencesCount,
        public int $documentsCount
    ) {}

    public function build()
    {
        $appName = config('app.name', 'AssuredRent');
        $subject = "New Tenant Application Submitted – {$appName}";

        // Best-effort admin review link (adjust to your actual route if different)
        // If you have a dedicated review page, replace the URL below.
        $actionUrl = url('/admin/tenants/' . $this->user->id);

        $data = [
            'user'            => $this->user,
            'profile'         => $this->profile,
            'referencesCount' => $this->referencesCount,
            'documentsCount'  => $this->documentsCount,
            'subject'         => $subject,
            'heading'         => 'New Tenant Application Submitted',
            'subheading'      => "Tenant: {$this->user->name}",
            'actionUrl'       => $actionUrl,
            'actionText'      => 'Review application',
            'preheader'       => "Tenant {$this->user->name} submitted an application with {$this->referencesCount} reference(s) and {$this->documentsCount} document(s).",
        ];

        return $this->subject($subject)
            ->view('emails.admin.tenant_applications.submitted', $data)        // HTML
            ->text('emails.admin.tenant_applications.submitted_plain', $data); // Plain text
    }
}
