<?php

namespace App\Mail;

use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

// add/update by tanmay das 01-08-26
class ContactUsAdminMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public string $senderName,
        public string $senderEmail,
        public string $senderMobile, // add/update by tanmay das 29-08-26
        public string $messageBody,
    ) {}

    public function build()
    {
        $subject = 'New Contact Form Message from '.$this->senderName;

        $data = [
            'subject'     => $subject,
            'heading'     => 'New Contact Form Message',
            'subheading'  => 'Submitted via the AssuredRent website',
            'preheader'   => 'New message from '.$this->senderName,
            'senderName'  => $this->senderName,
            'senderEmail' => $this->senderEmail,
            'senderMobile' => $this->senderMobile,
            'messageBody' => $this->messageBody,
        ];

        // add/update by tanmay das 01-08-26: reply-to the sender so admin can just hit Reply
        return $this->subject($subject)
            ->replyTo($this->senderEmail, $this->senderName)
            ->view('emails.contact.admin_notification', $data);
    }
}
