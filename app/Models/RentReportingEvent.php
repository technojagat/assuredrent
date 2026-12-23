<?php

namespace App\Models;

use App\Services\TimezoneService;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * add/update by tanmay das 22-12-26: append-only audit trail for Rent Payment Reporting. Every step stores the actor,
 * IP, user agent, the actor's time zone (browser zone posted in the form, else the property's province zone) and when.
 */
class RentReportingEvent extends Model
{
    public const UPDATED_AT = null;

    public const ACTOR_LANDLORD = 'landlord';
    public const ACTOR_TENANT = 'tenant';
    public const ACTOR_ADMIN = 'admin';
    public const ACTOR_SYSTEM = 'system';

    /** Hidden input name the forms post the browser time zone in. */
    public const TZ_FIELD = 'rr_tz';

    protected $fillable = [
        'application_id', 'consent_id', 'report_id', 'record_id',
        'actor_type', 'actor_id', 'action', 'ip', 'user_agent', 'timezone', 'occurred_at', 'meta',
    ];

    protected $casts = [
        'occurred_at' => 'datetime',
        'meta'        => 'array',
    ];

    /** Human labels for the timeline. */
    public const ACTION_LABELS = [
        'consent_requested'    => 'Consent requested by landlord',
        'consent_resent'       => 'Consent request re-sent by landlord',
        'consent_viewed'       => 'Consent page opened by tenant',
        'consent_approved'     => 'Consent approved by tenant',
        'consent_declined'     => 'Consent declined by tenant',
        'report_submitted'     => 'Report submitted by landlord (declaration accepted)',
        'checkout_started'     => 'Checkout started by landlord',
        'payment_succeeded'    => 'Payment received',
        'admin_updated'        => 'Admin update posted',
        'month_auto_paid'      => 'Month recorded as paid (grace period ended)',
        'month_reported_unpaid' => 'Month recorded as unpaid (landlord report)',
    ];

    public function getActionLabelAttribute(): string
    {
        return self::ACTION_LABELS[$this->action] ?? ucfirst(str_replace('_', ' ', $this->action));
    }

    public function getOccurredLocalAttribute(): string
    {
        return self::formatInZone($this->occurred_at, $this->timezone ?: config('app.timezone'));
    }

    /** "22 Dec 2026, 7:42 PM (America/Toronto)" */
    public static function formatInZone(?CarbonInterface $at, ?string $tz): string
    {
        if (!$at) {
            return '—';
        }
        $tz = $tz ?: config('app.timezone');

        return $at->copy()->setTimezone($tz)->format('d M Y, g:i A') . ' (' . $tz . ')';
    }

    /** Browser zone posted with the form, else the fallback (the property's province zone). */
    public static function requestTimezone(?Request $request, ?string $fallback): string
    {
        $tz = $request ? TimezoneService::postedTimezone($request, self::TZ_FIELD) : null;

        return $tz ?: ($fallback ?: config('app.timezone'));
    }

    /**
     * Append one event. $refs: application_id / consent_id / report_id / record_id. When a request is given its IP and
     * user agent are stored; the time zone is the posted browser zone, else $fallbackTz.
     */
    public static function log(string $action, array $refs, string $actorType, ?int $actorId, ?Request $request = null, ?string $fallbackTz = null, array $meta = [], ?string $timezone = null): self
    {
        return self::create([
            'application_id' => $refs['application_id'] ?? null,
            'consent_id'     => $refs['consent_id'] ?? null,
            'report_id'      => $refs['report_id'] ?? null,
            'record_id'      => $refs['record_id'] ?? null,
            'actor_type'     => $actorType,
            'actor_id'       => $actorId,
            'action'         => $action,
            'ip'             => $request?->ip(),
            'user_agent'     => $request ? mb_substr((string) $request->userAgent(), 0, 500) : null,
            'timezone'       => $timezone ?: self::requestTimezone($request, $fallbackTz),
            'occurred_at'    => now(),
            'meta'           => $meta ?: null,
        ]);
    }
}
