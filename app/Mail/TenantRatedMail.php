<?php

namespace App\Mail;

use App\Models\TenantRating;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class TenantRatedMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(public TenantRating $rating) {}

    public function build()
    {
        $rating     = $this->rating->loadMissing(['tenant','landlord','property','application']);
        $dateStr    = $rating->rated_at ? Carbon::parse($rating->rated_at)->format('d M Y') : null;

        $subject   = 'You received a new rating';
        $heading   = 'You were rated by a Landlord';
        $subheading= optional($rating->property)->property_title ?: '—';

        // Tenants usually don’t have a “view-my-ratings” page; omit action if none.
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
            ->view('emails.ratings.tenant_rated', $data)
            ->text('emails.ratings.tenant_rated_plain', $data);
    }
}
