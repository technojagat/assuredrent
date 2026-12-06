<?php

namespace App\Mail;

use App\Models\Property;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;

class PropertyStatusUpdatedMail extends Mailable
{
    use Queueable;

    public function __construct(
        public Property $property,
        public string $oldStatus,
        public string $newStatus
    ) {}

    public function build()
    {
        $appName     = config('app.name', 'AssuredRent');
        $supportMail = config('mail.from.address'); // fallback support email
        $loginUrl    = route('login');

        // Landlord display name (prefers first/middle/last via accessor)
        $landlordName = $this->property->user?->display_name
            ?: ($this->property->user?->name ?? 'there');

        // Normalize status labels
        $label = fn($s) => ucfirst(strtolower(trim((string) $s)));

        // Subject and preheader per the new spec
        $subject   = "🔔 Property Status Updated on {$appName}";
        $preheader = "Status changed from {$label($this->oldStatus)} to {$label($this->newStatus)} for “{$this->property->property_title}”.";

        $data = [
            'subject'      => $subject,
            'preheader'    => $preheader,
            'heading'      => "Hello {$landlordName},",
            // Body fields
            'property'     => $this->property,
            'propertyTitle'=> $this->property->property_title,
            'propertyId'   => $this->property->property_identifier ?? '—',
            'oldStatus'    => $label($this->oldStatus),
            'newStatus'    => $label($this->newStatus),
            'updatedOn'    => now()->format('M j, Y'),
            'loginUrl'     => $loginUrl,
            'supportEmail' => $supportMail,
        ];

        return $this->subject($subject)
            ->view('emails.landlords.properties.status_updated', $data)
            ->text('emails.landlords.properties.status_updated_plain', $data);
    }
}
