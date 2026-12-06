<?php

namespace App\Mail;

use App\Models\LandlordReference;
use App\Models\TenantProfile;
use App\Models\User;
use Illuminate\Bus\Queueable;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

// add/update by tanmay das 16-09-26: sent to the tenant's current landlord (tenant step 1 → Landlord Email) when the
// tenant submits step 3, asking for feedback on the tenancy. Replies go to AssuredRent, which is also BCC'd.
// add/update by tanmay das 07-10-26: format and questions per "Old Landlord Email format with Questions" (0-10 scale).
// The Reply button opens the no-login answer page for this request (LandlordReference::replyUrl()).
class LandlordTenantFeedbackRequestMail extends Mailable
{
    use Queueable, SerializesModels;

    public function __construct(
        public User $tenant,
        public TenantProfile $profile,
        public LandlordReference $reference, // add/update by tanmay das 07-10-26
    ) {}

    public function build()
    {
        $supportEmail = config('mail.from.address');
        $tenantName   = $this->tenant->display_name ?: ($this->tenant->name ?? 'the tenant');
        $landlordName = trim((string) $this->profile->current_landlord_name);

        $rentalAddress = collect([
            trim($this->profile->living_house_no . ' ' . $this->profile->living_street),
            $this->profile->living_city_id,
            $this->profile->living_province_id,
            $this->profile->living_postal_code,
        ])->filter(fn ($part) => filled($part))->implode(', ');

        $data = [
            'subject'      => "Tenant reference request for {$tenantName}",
            'preheader'    => "{$tenantName} listed you as their current landlord. Please reply with a quick reference.",
            'heading'      => $landlordName !== '' ? "Hello {$landlordName}," : 'Hello,',
            'tenantName'   => $tenantName,
            'tenantId'     => $this->tenant->tenant_id,
            'tenantEmail'  => $this->tenant->email,
            'tenantMobile' => $this->tenant->mobile,
            'rentalAddress'=> $rentalAddress,
            'livingSince'  => $this->profile->living_from ? \Carbon\Carbon::parse($this->profile->living_from)->format('M j, Y') : null,
            'questions'    => LandlordReference::QUESTIONS, // add/update by tanmay das 07-10-26
            'commentsQuestion' => LandlordReference::COMMENTS_QUESTION,
            'commentsMax'  => LandlordReference::COMMENTS_MAX,
            'replyUrl'     => $this->reference->replyUrl(),
            'supportEmail' => $supportEmail,
        ];

        return $this->subject($data['subject'])
            ->replyTo($supportEmail, config('mail.from.name'))
            ->view('emails.landlords.tenant_feedback_request', $data)
            ->text('emails.landlords.tenant_feedback_request_plain', $data);
    }
}
