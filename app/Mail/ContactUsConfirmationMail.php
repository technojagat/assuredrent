<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

// add/update by tanmay das 01-08-26
class ContactUsConfirmationMail extends Mailable
{
    use Queueable, SerializesModels;

    // add/update by tanmay das 29-08-26: the confirmation echoed only the message body back to
    // the sender; it now repeats everything they submitted, so they have a record of it.
    public function __construct(
        public string $senderName,
        public string $senderEmail,
        public string $senderMobile,
        public string $messageBody,
    ) {}

    public function build()
    {
        $brand   = config('app.name', 'AssuredRent');
        $subject = $brand.' — We received your message';

        $data = [
            'subject'     => $subject,
            'heading'     => 'Thanks for reaching out!',
            'subheading'  => 'We received your message and will get back to you within 24 hours.',
            'preheader'   => 'We received your message.',
            'senderName'   => $this->senderName,
            'senderEmail'  => $this->senderEmail,
            'senderMobile' => $this->senderMobile,
            'messageBody'  => $this->messageBody,
        ];

        return $this->subject($subject)
            ->view('emails.contact.confirmation', $data);
    }
}
