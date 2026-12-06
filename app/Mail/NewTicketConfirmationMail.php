<?php

namespace App\Mail;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

// add/update by tanmay das 18-07-26
class NewTicketConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    public Ticket $ticket;

    public function __construct(Ticket $ticket)
    {
        $this->ticket = $ticket->loadMissing(['user']);
    }

    public function build()
    {
        $subject = 'Support Ticket Received — ' . $this->ticket->ticket_number;
        $heading = 'Support Ticket Received';
        $subheading = 'Ticket #' . $this->ticket->ticket_number;

        $viewUrl = route('tickets.show', $this->ticket);

        $dateStr = Carbon::parse($this->ticket->created_at)
            ->timezone(config('app.timezone'))
            ->format('d M Y, h:i A');

        $data = [
            'subject'       => $subject,
            'heading'       => $heading,
            'subheading'    => $subheading,
            'actionUrl'     => $viewUrl,
            'actionText'    => 'View Ticket',
            'preheader'     => 'We have received your support ticket and will get back to you soon.',
            'ticket'        => $this->ticket,
            'dateStr'       => $dateStr,
        ];

        return $this->subject($subject)
            ->view('emails.tickets.ticket_created', $data)
            ->text('emails.tickets.ticket_created_plain', $data);
    }
}
