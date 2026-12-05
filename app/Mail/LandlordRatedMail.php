<?php

namespace App\Mail;

use App\Models\LandlordRating;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class LandlordRatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public LandlordRating $rating) {}

    public function build()
    {
        $rating  = $this->rating->loadMissing(['tenant','landlord','property','application']);
        $dateStr = $rating->rated_at ? Carbon::parse($rating->rated_at)->format('d M Y') : null;

        $subject    = 'You received a new rating';
        $heading    = 'You were rated by a Tenant';
        $subheading = optional($rating->property)->property_title ?: '—';

        // If you add a landlord “view rating” page, put the route here. For now: omit.
        $data = [
            'subject'     => $subject,
            'heading'     => $heading,
            'subheading'  => $subheading,
            'preheader'   => "Rating: {$rating->rating}/5 on {$dateStr}",
            'actionUrl'   => null,
            'actionText'  => null,
            'rating'      => $rating,
            'dateStr'     => $dateStr,
        ];

        return $this->subject($subject)
            ->view('emails.ratings.landlord_rated', $data)
            ->text('emails.ratings.landlord_rated_plain', $data);
    }
}
