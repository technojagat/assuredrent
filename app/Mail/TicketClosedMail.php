<?php

namespace App\Mail;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class TicketClosedMail extends Mailable
{
    use Queueable, SerializesModels;

    public Ticket $ticket;

    public function __construct(Ticket $ticket)
    {
        $this->ticket = $ticket->loadMissing(['user', 'repliedBy']);
    }

    public function build()
    {
        $userRole = ucfirst($this->ticket->user_role);
        $subject = 'Your Support Ticket #' . $this->ticket->ticket_number . ' has been closed';
        $heading = 'Support Ticket Closed';
        $subheading = 'Ticket #' . $this->ticket->ticket_number;
        
        $viewUrl = route('tickets.show', $this->ticket);

        $dateStr = Carbon::parse($this->ticket->created_at)
            ->timezone(config('app.timezone'))
            ->format('d M Y, h:i A');
        
        $closedAtStr = $this->ticket->replied_at 
            ? Carbon::parse($this->ticket->replied_at)->format('d M Y, h:i A')
            : Carbon::now()->format('d M Y, h:i A');

        $data = [
            'subject'       => $subject,
            'heading'       => $heading,
            'subheading'    => $subheading,
            'actionUrl'     => $viewUrl,
            'actionText'    => 'View Ticket',
            'preheader'     => 'Your ticket has been resolved and closed.',
            'ticket'        => $this->ticket,
            'dateStr'       => $dateStr,
            'closedAtStr'   => $closedAtStr,
            'userRole'      => $userRole,
        ];

        return $this->subject($subject)
            ->view('emails.tickets.ticket_closed', $data)
            ->text('emails.tickets.ticket_closed_plain', $data);
    }
}