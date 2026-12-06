<?php

namespace App\Mail;

use App\Models\TenantApplication;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class BackgroundCheckCompletedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public TenantApplication $application,
        public string $landlordName,
        public string $tenantName,
        public ?string $note = null
    ) {}

    public function build()
    {
        $applicationIdText = $this->application->application_id;

        $subject = "Background Check — Application #{$applicationIdText}";

        return $this->subject($subject)
            ->view('emails.background_check.completed', [
                'heading'            => $subject,
                'landlordName'       => $this->landlordName,
                'tenantName'         => $this->tenantName,
                'applicationIdText'  => $applicationIdText,
                'reviewedOn'         => now()->format('M j, Y'),
                'applicationUrl'     => route('landlord.applications.show', $this->application),
                'note'               => $this->note,
            ]);
    }
}
