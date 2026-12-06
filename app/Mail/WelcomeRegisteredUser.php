<?php

namespace App\Mail;

use App\Models\User;
use Illuminate\Mail\Mailable;
use Illuminate\Queue\SerializesModels;

class WelcomeRegisteredUser extends Mailable  
{
    use SerializesModels;

    public function __construct(public User $user) {}

    public function build()
    {
        $roleLabel = $this->user->role === 'landlord' ? 'Landlord' : 'Tenant';
        $userId    = $this->user->role === 'landlord'
            ? ($this->user->landlord_id ?? '—')
            : ($this->user->tenant_id   ?? '—');

        $subject = "User Registration Status on AssuredRent";

        return $this->subject($subject)
            ->view('emails.welcome-registered-user', [
                // Layout variables
                'subject'     => $subject,
                'heading'     => "Welcome, {$this->user->first_name}!",
                'subheading'  => "Your {$roleLabel} account has been created successfully.",
                'preheader'   => "Welcome to AssuredRent — account created for {$roleLabel}.",
                'actionUrl'   => route('login'),
                'actionText'  => 'Log in',

                // Content variables
                'roleLabel'   => $roleLabel,
                'userEmail'   => $this->user->email,
                'regDate'     => optional($this->user->created_at)->format('M j, Y'),
                'userId'      => $userId,
            ]);
    }
}
