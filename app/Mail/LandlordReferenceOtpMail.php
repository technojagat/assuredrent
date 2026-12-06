<?php

namespace App\Mail;

use App\Models\LandlordReference;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

// add/update by tanmay das 07-10-26: the one-time code a landlord enters to confirm their tenant reference.
// Sent to the address the reference request went to, so only that inbox can submit the answers.
class LandlordReferenceOtpMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public LandlordReference $reference,
        public string $otp,
        public string $tenantName,
    ) {}

    public function build()
    {
        $data = [
            'subject'      => "Your verification code: {$this->otp}",
            'preheader'    => "Use this code to submit your reference for {$this->tenantName}.",
            'heading'      => filled($this->reference->landlord_name) ? "Hello {$this->reference->landlord_name}," : 'Hello,',
            'otp'          => $this->otp,
            'minutes'      => LandlordReference::OTP_TTL_MINUTES,
            'tenantName'   => $this->tenantName,
            'supportEmail' => config('mail.from.address'),
        ];

        return $this->subject($data['subject'])
            ->view('emails.landlords.reference_otp', $data)
            ->text('emails.landlords.reference_otp_plain', $data);
    }
}
