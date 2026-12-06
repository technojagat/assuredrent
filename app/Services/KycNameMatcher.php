<?php

namespace App\Services;

use App\Models\TenantKycVerification;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Str;

// add/update by tanmay das 10-10-26: compares the name Didit read off the tenant's ID with the
// name they registered with, and records the result (+ the reason when it isn't a full match)
// on the KYC row. add/update by tanmay das 28-10-26: autoDecide() then approves or rejects the KYC
// on an exact first + last name match; the admin only decides when Didit gave no name.
class KycNameMatcher
{
    public const MATCH = 'match';
    public const PARTIAL = 'partial';
    public const MISMATCH = 'mismatch';
    public const UNAVAILABLE = 'unavailable';

    // Common English short forms, both ways. Keys and values are normalised (lower case, ASCII).
    private const NICKNAMES = [
        'robert' => ['bob', 'rob', 'bobby', 'robbie'],
        'william' => ['bill', 'will', 'billy', 'liam'],
        'richard' => ['rick', 'dick', 'rich', 'ricky'],
        'james' => ['jim', 'jimmy', 'jamie'],
        'john' => ['jack', 'johnny'],
        'joseph' => ['joe', 'joey'],
        'michael' => ['mike', 'mikey', 'mick'],
        'thomas' => ['tom', 'tommy'],
        'charles' => ['charlie', 'chuck'],
        'christopher' => ['chris'],
        'daniel' => ['dan', 'danny'],
        'matthew' => ['matt'],
        'anthony' => ['tony'],
        'edward' => ['ed', 'eddie', 'ted', 'ned'],
        'alexander' => ['alex', 'sandy'],
        'benjamin' => ['ben', 'benny'],
        'nicholas' => ['nick', 'nicky'],
        'samuel' => ['sam', 'sammy'],
        'steven' => ['steve'],
        'stephen' => ['steve'],
        'andrew' => ['andy', 'drew'],
        'jonathan' => ['jon'],
        'elizabeth' => ['liz', 'beth', 'betty', 'lizzie', 'eliza'],
        'katherine' => ['kate', 'katie', 'kathy', 'kat'],
        'catherine' => ['cathy', 'kate', 'cat'],
        'margaret' => ['maggie', 'meg', 'peggy'],
        'jennifer' => ['jen', 'jenny'],
        'patricia' => ['pat', 'patty', 'trish'],
        'deborah' => ['deb', 'debbie'],
        'rebecca' => ['becky', 'becca'],
        'susan' => ['sue', 'susie'],
        'victoria' => ['vicky', 'tori'],
        'abigail' => ['abby'],
        'jessica' => ['jess', 'jessie'],
    ];

    public function __construct(private DiditKycService $didit)
    {
    }

    /**
     * Fetch the ID name from Didit (server-to-server, never from the unsigned webhook body),
     * compare it with the tenant's registered name, and save the result on the KYC row.
     * $allowStoredFallback lets the admin page use the saved webhook data for older rows
     * when the Didit API can't be reached; the reason says so.
     */
    public function check(TenantKycVerification $kyc, bool $allowStoredFallback = false): TenantKycVerification
    {
        $idName = null;
        $idMeta = ['dob' => null, 'doc_type' => null];
        $fromStored = false;

        if ($kyc->session_id) {
            try {
                $sessionPayload = $this->didit->getSession($kyc->session_id);
                $idName = $this->extractIdName($sessionPayload);
                $idMeta = $this->extractIdMeta($sessionPayload);
            } catch (\Throwable $e) {
                Log::warning('KYC name check: Didit decision fetch failed', [
                    'kyc_id' => $kyc->id,
                    'error' => $e->getMessage(),
                ]);
            }
        }

        if (!$idName && $allowStoredFallback) {
            foreach (array_reverse($kyc->webhook_data ?? []) as $hook) {
                $hookData = $hook['full_data'] ?? [];
                $idName = $this->extractIdName($hookData);
                if ($idName) {
                    $idMeta = $this->extractIdMeta($hookData);
                    $fromStored = true;
                    break;
                }
            }
        } elseif (!$idMeta['dob'] && $allowStoredFallback) {
            foreach (array_reverse($kyc->webhook_data ?? []) as $hook) {
                $meta = $this->extractIdMeta($hook['full_data'] ?? []);
                if ($meta['dob'] || $meta['doc_type']) {
                    $idMeta = $meta;
                    break;
                }
            }
        }

        $user = $kyc->user;

        if (!$idName) {
            $result = [
                'status' => self::UNAVAILABLE,
                'reason' => 'Didit did not return a name from the ID document, so the name could not be compared.',
            ];
        } else {
            $result = $this->compare(
                [$user->first_name ?? '', $user->middle_name ?? '', $user->last_name ?? ''],
                $idName
            );
            if ($fromStored && $result['reason']) {
                $result['reason'] .= ' (Checked from saved verification data; the Didit API could not be reached.)';
            }
        }

        $kyc->forceFill([
            'id_first_name' => $idName ? Str::limit($idName['first'], 188) : null,
            'id_last_name' => $idName ? Str::limit($idName['last'], 188) : null,
            'id_full_name' => $idName ? Str::limit($idName['full'], 188) : null,
            // add/update by tanmay das 03-12-26: a landlord's date of birth is only saved on approval (storeIdMeta)
            'id_date_of_birth' => ($user?->role !== 'landlord' && $idMeta['dob']) ? $idMeta['dob'] : $kyc->id_date_of_birth?->toDateString(),
            'id_document_type' => $idMeta['doc_type'] ? Str::limit($idMeta['doc_type'], 97) : $kyc->id_document_type,
            'name_match_status' => $result['status'],
            'name_match_reason' => $result['reason'] ? Str::limit($result['reason'], 497) : null,
            'name_checked_at' => now(),
        ])->save();

        return $kyc;
    }

    /**
     * add/update by tanmay das 12-10-26: after check(), reject a KYC that Didit approved when the ID
     * carries a completely different name (no word of the registered first or last name on it).
     * A partial difference (changed surname, short first name) is left for the admin as before.
     * Same effect as an admin reject: status, completed_at, reason, and the rejection email.
     * Returns true when it rejected.
     */
    public function autoRejectIfDifferentPerson(TenantKycVerification $kyc): bool
    {
        if ($kyc->status !== TenantKycVerification::STATUS_PENDING_REVIEW
            || $kyc->name_match_status !== self::MISMATCH) {
            return false;
        }

        $user = $kyc->user;
        $result = $this->compare(
            [$user->first_name ?? '', $user->middle_name ?? '', $user->last_name ?? ''],
            ['first' => (string) $kyc->id_first_name, 'middle' => '', 'last' => (string) $kyc->id_last_name, 'full' => (string) $kyc->id_full_name]
        );

        if (empty($result['no_overlap'])) {
            return false;
        }

        $reason = 'The name on your ID does not match the name on your AssuredRent account. '
            . 'Please verify again with a government ID in your own name. If your legal name has changed, contact support.';

        $kyc->update([
            'status' => TenantKycVerification::STATUS_REJECTED,
            'completed_at' => now(),
            'rejection_reason' => $reason,
        ]);

        Log::info('KYC auto-rejected: name on ID is a different person', ['kyc_id' => $kyc->id, 'user_id' => $kyc->user_id]);

        try {
            \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\KycAdminRejectedMail($user, $kyc, $reason));
        } catch (\Throwable $e) {
            Log::error('KYC auto-reject email failed', ['kyc_id' => $kyc->id, 'error' => $e->getMessage()]);
        }

        return true;
    }

    /**
     * add/update by tanmay das 28-10-26: after check(), decide a KYC that Didit approved without the admin.
     * First AND last name on the ID must exactly match the registered name (case, accents, punctuation
     * and extra spaces ignored) -> approved; otherwise -> rejected. Same effect + email as the admin's
     * Approve / Reject. If Didit returned no name (or could not be reached) nothing is decided and the
     * KYC stays in pending_review for the admin. Returns 'approved', 'rejected' or null.
     */
    public function autoDecide(TenantKycVerification $kyc): ?string
    {
        if ($kyc->status !== TenantKycVerification::STATUS_PENDING_REVIEW
            || $kyc->name_match_status === self::UNAVAILABLE
            || $kyc->name_match_status === null) {
            return null;
        }

        $user = $kyc->user;
        $idName = [
            'first' => (string) $kyc->id_first_name,
            'last' => (string) $kyc->id_last_name,
            'full' => (string) $kyc->id_full_name,
        ];
        $result = $this->exactMatch($user->first_name, $user->middle_name, $user->last_name, $idName);

        if ($result['ok']) {
            $kyc->update([
                'status' => TenantKycVerification::STATUS_APPROVED,
                'completed_at' => now(),
                'rejection_reason' => null,
            ]);
            Log::info('KYC auto-approved: first and last name match the ID', ['kyc_id' => $kyc->id, 'user_id' => $kyc->user_id]);

            try {
                \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\KycAdminApprovedMail($user, $kyc));
            } catch (\Throwable $e) {
                Log::error('KYC auto-approve email failed', ['kyc_id' => $kyc->id, 'error' => $e->getMessage()]);
            }

            return TenantKycVerification::STATUS_APPROVED;
        }

        $reason = 'Your first and last name must exactly match the name on your ID. '
            . 'Name on your ID: "' . trim($idName['full']) . '". Name on your AssuredRent account: "'
            . trim(($user->first_name ?? '') . ' ' . ($user->last_name ?? '')) . '". '
            . 'Please verify again with a government ID in your own name. If the name on your account is wrong or your legal name has changed, contact support.';

        $kyc->update([
            'status' => TenantKycVerification::STATUS_REJECTED,
            'completed_at' => now(),
            'rejection_reason' => Str::limit($reason, 990),
        ]);
        Log::info('KYC auto-rejected: name does not exactly match the ID', ['kyc_id' => $kyc->id, 'user_id' => $kyc->user_id, 'why' => $result['why']]);

        try {
            \Illuminate\Support\Facades\Mail::to($user->email)->send(new \App\Mail\KycAdminRejectedMail($user, $kyc, $reason));
        } catch (\Throwable $e) {
            Log::error('KYC auto-reject email failed', ['kyc_id' => $kyc->id, 'error' => $e->getMessage()]);
        }

        return TenantKycVerification::STATUS_REJECTED;
    }

    /**
     * add/update by tanmay das 28-10-26: exact first + last name comparison.
     * ID first name may be the registered first name, or "first middle" when Didit puts the middle
     * name in the first-name field. With no separate first/last on the ID, the full name must be
     * "first last" or "first middle last".
     * @return array{ok: bool, why: string}
     */
    public function exactMatch(?string $regFirst, ?string $regMiddle, ?string $regLast, array $idName): array
    {
        $first = $this->normalized($regFirst);
        $middle = $this->normalized($regMiddle);
        $last = $this->normalized($regLast);

        if ($first === '' || $last === '') {
            return ['ok' => false, 'why' => 'registered first or last name is empty'];
        }

        $idFirst = $this->normalized($idName['first'] ?? '');
        $idLast = $this->normalized($idName['last'] ?? '');
        $firstForms = array_filter([$first, $middle !== '' ? $first . ' ' . $middle : null]);

        if ($idFirst !== '' || $idLast !== '') {
            $firstOk = in_array($idFirst, $firstForms, true);
            $lastOk = $idLast === $last;
            if ($firstOk && $lastOk) {
                return ['ok' => true, 'why' => ''];
            }
            return ['ok' => false, 'why' => trim((!$firstOk ? 'first name differs; ' : '') . (!$lastOk ? 'last name differs' : ''), '; ')];
        }

        $idFull = $this->normalized($idName['full'] ?? '');
        $fullForms = array_map(fn ($f) => $f . ' ' . $last, $firstForms);

        return in_array($idFull, $fullForms, true)
            ? ['ok' => true, 'why' => '']
            : ['ok' => false, 'why' => 'full name differs'];
    }

    /** Lower case, accents removed, apostrophes dropped, other non-letters become single spaces. */
    private function normalized(?string $name): string
    {
        return implode(' ', $this->tokens($name));
    }

    /**
     * Pull first / middle / last / full name out of a Didit decision. Handles the decision
     * endpoint body, the webhook body (wrapped in "decision"), and the v2 single-object shape.
     */
    public function extractIdName(array $payload): ?array
    {
        $decision = $payload['decision'] ?? $payload;
        $iv = $decision['id_verifications'][0] ?? $decision['id_verification'] ?? null;

        if (!is_array($iv)) {
            return null;
        }

        $first = trim((string) ($iv['first_name'] ?? ''));
        $last = trim((string) ($iv['last_name'] ?? ''));
        $middle = trim((string) ($iv['extra_fields']['middle_name'] ?? ''));
        $full = trim((string) ($iv['full_name'] ?? ''));

        if ($first === '' && $last === '' && $full === '') {
            return null;
        }

        return [
            'first' => $first,
            'middle' => $middle,
            'last' => $last,
            'full' => $full !== '' ? $full : implode(' ', array_filter([$first, $middle, $last])),
        ];
    }

    /**
     * add/update by tanmay das 30-11-26: save the date of birth (and document type) from the Didit ID scan on the
     * KYC row, for tenants and landlords, whatever Didit decided. Asks the Didit API first (server-to-server);
     * falls back to the saved webhook data when $allowStoredFallback. Only fills what is still empty, never
     * touches the name-check or status fields. Returns true when a date of birth is on the row afterwards.
     */
    public function storeIdMeta(TenantKycVerification $kyc, bool $allowStoredFallback = true): bool
    {
        if ($kyc->id_date_of_birth && $kyc->id_document_type) {
            return true;
        }

        // add/update by tanmay das 03-12-26: a landlord's date of birth is saved only once the KYC is approved,
        // and only from the Didit API (never from the saved webhook data).
        if ($kyc->user?->role === 'landlord') {
            if (!$kyc->isApproved()) {
                return false;
            }
            $allowStoredFallback = false;
        }

        $meta = ['dob' => null, 'doc_type' => null];
        if ($kyc->session_id) {
            try {
                $meta = $this->extractIdMeta($this->didit->getSession($kyc->session_id));
            } catch (\Throwable $e) {
                Log::warning('KYC DOB fetch: Didit decision fetch failed', ['kyc_id' => $kyc->id, 'error' => $e->getMessage()]);
            }
        }
        if (!$meta['dob'] && $allowStoredFallback) {
            foreach (array_reverse($kyc->webhook_data ?? []) as $hook) {
                $stored = $this->extractIdMeta($hook['full_data'] ?? []);
                if ($stored['dob']) {
                    $meta = $stored;
                    break;
                }
            }
        }

        $changes = [];
        if (!$kyc->id_date_of_birth && $meta['dob']) {
            $changes['id_date_of_birth'] = $meta['dob'];
        }
        if (!$kyc->id_document_type && $meta['doc_type']) {
            $changes['id_document_type'] = Str::limit($meta['doc_type'], 97);
        }
        if ($changes) {
            $kyc->forceFill($changes)->save(); // the model's saved hook copies an approved DOB onto landlord_profiles
        }

        return (bool) $kyc->id_date_of_birth;
    }

    /**
     * add/update by tanmay das 30-11-26: pull date_of_birth (YYYY-MM-DD) and document_type from Didit's
     * id_verifications payload. Validates the calendar date so malformed OCR strings never break a date column.
     *
     * @return array{dob: ?string, doc_type: ?string}
     */
    public function extractIdMeta(array $payload): array
    {
        $decision = $payload['decision'] ?? $payload;
        $iv = $decision['id_verifications'][0] ?? $decision['id_verification'] ?? null;

        if (!is_array($iv)) {
            return ['dob' => null, 'doc_type' => null];
        }

        $rawDob = trim((string) ($iv['date_of_birth'] ?? ''));
        $dob = null;
        if (preg_match('/^(\d{4})-(\d{2})-(\d{2})$/', $rawDob, $m) && checkdate((int) $m[2], (int) $m[3], (int) $m[1])) {
            $dob = $rawDob;
        }

        $docType = trim((string) ($iv['document_type'] ?? ''));

        return [
            'dob' => $dob,
            'doc_type' => $docType !== '' ? $docType : null,
        ];
    }

    /**
     * @param array $registered [first, middle, last] as the tenant registered them
     * @param array $idName     from extractIdName()
     * @return array{status: string, reason: ?string}
     */
    public function compare(array $registered, array $idName): array
    {
        [$regFirst, , $regLast] = $registered;

        $firstTokens = $this->tokens($regFirst);
        $lastTokens = $this->tokens($regLast);

        // Every word on the ID, wherever Didit put it -- this is what makes reversed order
        // ("DAS TANMAY") and first names that include the middle name still match.
        $idTokens = array_values(array_unique(array_merge(
            $this->tokens($idName['first']),
            $this->tokens($idName['middle']),
            $this->tokens($idName['last']),
            $this->tokens($idName['full'])
        )));

        $registeredLabel = trim(implode(' ', array_filter($registered)));
        $idLabel = $idName['full'];

        if (empty($firstTokens) || empty($lastTokens)) {
            return [
                'status' => self::PARTIAL,
                'reason' => "The registered name \"{$registeredLabel}\" is missing a first or last name, so it was only partly compared with \"{$idLabel}\" on the ID.",
            ];
        }

        $lastFound = array_values(array_intersect($lastTokens, $idTokens));
        $lastFull = count($lastFound) === count($lastTokens);

        // First name: the first word of the registered first name is what has to be on the ID.
        $first = $firstTokens[0];
        $firstExact = in_array($first, $idTokens, true);
        $firstShort = !$firstExact && $this->isShortFormOfAny($first, $idTokens);

        if (empty($lastFound)) {
            // add/update by tanmay das 12-10-26: neither the first name (or a short form of it) nor
            // any part of the last name is on the ID -- a different person's ID. Auto-rejected.
            $noOverlap = !$firstExact && !$firstShort;

            return [
                'status' => self::MISMATCH,
                'reason' => ($noOverlap ? 'Completely different name: neither the first nor the last name is on the ID. ' : "Last name \"{$regLast}\" is not on the ID. ")
                    . "Registered name: \"{$registeredLabel}\". Name on ID: \"{$idLabel}\".",
                'no_overlap' => $noOverlap,
            ];
        }

        if ($firstExact && $lastFull) {
            return ['status' => self::MATCH, 'reason' => null];
        }

        $problems = [];
        if (!$lastFull) {
            $missing = implode(' ', array_diff($lastTokens, $lastFound));
            $problems[] = "only part of the last name \"{$regLast}\" is on the ID (\"{$missing}\" is missing)";
        }
        if ($firstShort) {
            $problems[] = "first name \"{$regFirst}\" looks like a short form of the name on the ID";
        } elseif (!$firstExact) {
            $problems[] = "first name \"{$regFirst}\" is not on the ID";
        }

        return [
            'status' => self::PARTIAL,
            'reason' => ucfirst(implode('; ', $problems)) . ". Registered name: \"{$registeredLabel}\". Name on ID: \"{$idLabel}\".",
        ];
    }

    /** Lower case, accents removed, apostrophes dropped, hyphens/dots/etc. become spaces. */
    private function tokens(?string $name): array
    {
        $name = Str::lower(Str::ascii((string) $name));
        $name = str_replace(["'", '`'], '', $name);
        $name = preg_replace('/[^a-z]+/', ' ', $name);

        return array_values(array_filter(explode(' ', trim($name)), fn ($t) => $t !== ''));
    }

    private function isShortFormOfAny(string $name, array $idTokens): bool
    {
        foreach ($idTokens as $token) {
            if (in_array($name, self::NICKNAMES[$token] ?? [], true)
                || in_array($token, self::NICKNAMES[$name] ?? [], true)) {
                return true;
            }
            // "Rob" / "Robert", "Alex" / "Alexandra": one starts with the other, 3+ letters.
            $short = strlen($name) <= strlen($token) ? $name : $token;
            $long = $short === $name ? $token : $name;
            if (strlen($short) >= 3 && str_starts_with($long, $short)) {
                return true;
            }
        }

        return false;
    }
}
