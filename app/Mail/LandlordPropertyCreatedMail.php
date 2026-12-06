<?php

namespace App\Mail;

use App\Models\Property;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class LandlordPropertyCreatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public Property $property) {}

    public function build()
    {
        // NOTE: You wrote "AssurentRent" in the requested copy.
        // We'll keep that spelling in the email text, but still read app name for general use.
        $appName      = config('app.name', 'AssurentRent');
        $supportEmail = config('mail.from.address') ?? 'contactus@assuredrent.com';
        $loginUrl     = route('login');

        $landlordName = $this->property->user?->display_name
            ?: ($this->property->user?->name ?? 'there');

        // Prefer your custom identifier; otherwise fall back to an ID format
        $baseId = $this->property->property_identifier
            ?: ('PR' . str_pad((string) $this->property->id, 6, '0', STR_PAD_LEFT));

        $listingId = "AssurentRent-PROP-{$baseId}";

        // Location line: Address / City (if you store numeric city IDs, replace with a relation/name)
        $location = trim(($this->property->property_address ?? '') . ' / ' . ($this->property->property_city ?? ''), " /");

        $data = [
            'subject'      => "Your newly created property is currently under review",
            'preheader'    => "Your new property listing “{$this->property->property_title}” is now live on AssurentRent.",
            'heading'      => "Hello {$landlordName},",
            'propertyTitle'=> $this->property->property_title,
            'location'     => $location ?: '—',
            'createdOn'    => optional($this->property->created_at)->format('M j, Y \a\t g:i A') ?? now()->format('M j, Y \a\t g:i A'),
            'listingId'    => $listingId,
            'loginUrl'     => $loginUrl,
            'supportEmail' => 'info@assuredrent.com',
        ];



        return $this->subject($data['subject'])
            ->view('emails.landlords.properties.created', $data)
            ->text('emails.landlords.properties.created_plain', $data);
    }
}
