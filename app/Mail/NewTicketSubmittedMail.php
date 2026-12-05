<?php

namespace App\Mail;

use App\Models\Ticket;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Carbon;

class NewTicketSubmittedMail extends Mailable
{
    use Queueable, SerializesModels;

    public Ticket $ticket;

    public function __construct(Ticket $ticket)
    {
        $this->ticket = $ticket->loadMissing(['user']);
    }

    public function build()
    {
        $subject = 'New Support Ticket Submitted — ' . $this->ticket->ticket_number;
        $heading = 'New Support Ticket Submitted';
        $subheading = 'Ticket #' . $this->ticket->ticket_number;
        
        $adminUrl = route('admin.tickets.show', $this->ticket);

        // Safe formatted date
        $dateStr = Carbon::parse($this->ticket->created_at)
            ->timezone(config('app.timezone'))
            ->format('d M Y, h:i A');

        $data = [
            'subject'       => $subject,
            'heading'       => $heading,
            'subheading'    => $subheading,
            'actionUrl'     => $adminUrl,
            'actionText'    => 'View Ticket in Admin',
            'preheader'     => 'Ticket #' . $this->ticket->ticket_number . ' - ' . $this->ticket->issue_type,
            'ticket'        => $this->ticket,
            'dateStr'       => $dateStr,
        ];

        return $this->subject($subject)
            ->view('emails.admin.tickets.new_ticket', $data)
            ->text('emails.admin.tickets.new_ticket_plain', $data);
    }
}