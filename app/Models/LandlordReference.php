<?php

namespace App\Models;

use Illuminate\Contracts\Encryption\DecryptException;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Crypt;

// add/update by tanmay das 07-10-26: a reference request emailed to a tenant's current landlord, answered through a
// no-login link (see Frontend\LandlordReferenceController). Answered once, after an OTP sent to landlord_email.
class LandlordReference extends Model
{
    /** The 0-10 rating questions -- wording exactly as in the reference email format (PDF), in its order. Keys are what `answers` stores. */
    public const QUESTIONS = [
        'rent_paid_on_time'   => 'Was the monthly rent paid on time?',
        'late_payments'       => 'How many times (if any) was the rent paid late?',
        'notice_period'       => "How would you rate this tenant's notice-serving time given before moving out.",
        'cleanliness'         => 'How would you rate their cleanliness',
        'damages'             => 'Rate this tenant for any damages beyond normal wear and tear',
        'neighbour_complaints'=> 'Rating of any complaints from neighbours regarding noise or behaviour',
        'property_rules'      => 'Rating the tenant on following the property rules (pets, smoking, guests, etc.)',
        'rent_again'          => 'Would you rent to this person again?',
    ];

    public const COMMENTS_QUESTION = 'Is there anything else you feel we should know?';
    public const COMMENTS_MAX = 100;

    public const OTP_TTL_MINUTES = 10;
    public const OTP_MAX_ATTEMPTS = 5;   // wrong codes allowed per code before a new one is needed
    public const OTP_MAX_SENDS = 5;      // codes that can be sent for one request
    public const OTP_RESEND_SECONDS = 60;

    protected $fillable = [
        'tenant_id', 'tenant_profile_id', 'landlord_name', 'landlord_email', 'sent_at',
        'answers', 'comments', 'submitted_at', 'submitted_ip',
        'otp_hash', 'otp_expires_at', 'otp_sent_at', 'otp_attempts', 'otp_send_count',
    ];

    protected $hidden = ['otp_hash'];

    protected $casts = [
        'answers'        => 'array',
        'sent_at'        => 'datetime',
        'submitted_at'   => 'datetime',
        'otp_expires_at' => 'datetime',
        'otp_sent_at'    => 'datetime',
    ];

    public function tenant()
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }

    public function isSubmitted(): bool
    {
        return $this->submitted_at !== null;
    }

    /**
     * The token in the reply link: the request id and the tenant id, encrypted with the app key and made URL-safe.
     * It can't be forged or altered, and reveals nothing without the key.
     */
    public function token(): string
    {
        // encryptString() already returns base64 -- only made URL-safe here (not encoded a second time, which made the
        // link ~30% longer)
        $payload = Crypt::encryptString(json_encode(['r' => $this->id, 't' => $this->tenant_id]));

        return rtrim(strtr($payload, '+/', '-_'), '=');
    }

    public function replyUrl(): string
    {
        return route('landlord-reference.show', ['token' => $this->token()]);
    }

    /** The request a reply-link token points at, or null for a bad / tampered token or a mismatched tenant. */
    public static function fromToken(string $token): ?self
    {
        $raw = strtr($token, '-_', '+/');
        $raw .= str_repeat('=', (4 - strlen($raw) % 4) % 4);
        try {
            $data = json_decode(Crypt::decryptString($raw), true);
        } catch (DecryptException) {
            return null;
        }
        if (!is_array($data) || !isset($data['r'], $data['t'])) {
            return null;
        }

        return static::whereKey((int) $data['r'])->where('tenant_id', (int) $data['t'])->first();
    }

    /** Average of the 0-10 answers, one decimal, or null before a reply. */
    public function averageScore(): ?float
    {
        $scores = collect($this->answers ?? [])->filter(fn ($v) => is_numeric($v));

        return $scores->isEmpty() ? null : round($scores->avg(), 1);
    }
}
