<?php

namespace App\Mail;

use App\Models\Property;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class AdminNewPropertyMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Property $property) {}

    public function build()
    {
        $appName = config('app.name', 'AssuredRent');
        $subject = "New Property Added on AssuredRent";

        $data = [
            'property'    => $this->property,
            'subject'     => $subject,
            'heading'     => 'New Property Submitted',
            'subheading'  => $this->property->property_title,
            'actionUrl'   => route('landlord.properties.edit', $this->property->id),
            'actionText'  => 'Review Property',
            'preheader'   => "Submitted by: " . optional($this->property->user)->name,
        ];

        return $this->subject($subject)
            ->view('emails.admin.properties.new_property', $data)        // HTML
            ->text('emails.admin.properties.new_property_plain', $data); // Plain text
    }
}
