<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

/**
 * add/update by tanmay das 22-12-26: one tracked rent month of an approved Rent Payment Reporting consent.
 * status "unpaid" = the landlord reported it (source landlord_report); "paid" = the grace period ended without a
 * report and the system recorded it as paid (source auto_grace_expired).
 */
class RentPaymentRecord extends Model
{
    public const STATUS_PAID = 'paid';
    public const STATUS_UNPAID = 'unpaid';

    public const SOURCE_AUTO = 'auto_grace_expired';
    public const SOURCE_LANDLORD = 'landlord_report';

    protected $fillable = [
        'application_id', 'consent_id', 'tenant_id', 'landlord_id', 'property_id', 'agreement_id',
        'period', 'due_date', 'grace_ends_at', 'status', 'source', 'rent_payment_report_id', 'amount',
        'recorded_at', 'recorded_timezone', 'recorded_by_type', 'recorded_by', 'recorded_ip', 'notes',
    ];

    protected $casts = [
        'period'        => 'date',
        'due_date'      => 'date',
        'grace_ends_at' => 'datetime',
        'recorded_at'   => 'datetime',
        'amount'        => 'decimal:2',
    ];

    public function report()
    {
        return $this->belongsTo(RentPaymentReport::class, 'rent_payment_report_id');
    }

    public function application()
    {
        return $this->belongsTo(TenantApplication::class, 'application_id');
    }

    public function getPeriodLabelAttribute(): string
    {
        return $this->period?->format('F Y') ?? '';
    }

    /** "Paid – auto after grace period" / "Reported unpaid" */
    public function getStatusLabelAttribute(): string
    {
        if ($this->status === self::STATUS_PAID) {
            return $this->source === self::SOURCE_AUTO ? 'Paid – auto after grace period' : 'Paid';
        }

        return 'Reported unpaid';
    }

    public function getStatusBadgeAttribute(): string
    {
        return $this->status === self::STATUS_PAID ? 'success' : 'danger';
    }

    public function getSourceLabelAttribute(): string
    {
        return match ($this->source) {
            self::SOURCE_AUTO     => 'System (grace period ended)',
            self::SOURCE_LANDLORD => 'Landlord report',
            default               => ucfirst(str_replace('_', ' ', (string) $this->source)),
        };
    }

    /** Grace end in the property's time zone, e.g. "12 Jan 2027, 11:59 PM (America/Halifax)". */
    public function graceEndsLocal(): string
    {
        $tz = $this->recorded_timezone ?: config('app.timezone');

        return RentReportingEvent::formatInZone($this->grace_ends_at, $tz);
    }

    public function recordedAtLocal(): string
    {
        return RentReportingEvent::formatInZone($this->recorded_at, $this->recorded_timezone ?: config('app.timezone'));
    }
}
