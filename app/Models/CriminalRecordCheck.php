<?php

namespace App\Models;

use App\Support\Settings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * add/update by tanmay das 11-12-26: one landlord-paid Canadian Criminal Record Check (Credibled) for an application.
 * Holds the Stripe payment (same column names as the other payment tables) and the Credibled check state.
 */
class CriminalRecordCheck extends Model
{
    use SoftDeletes;

    public const LEVEL_BASIC = 'basic';
    public const LEVEL_ENHANCED = 'enhanced';
    public const LEVELS = [self::LEVEL_BASIC, self::LEVEL_ENHANCED];

    // payment status (same values as the other payment tables)
    public const STATUS_PENDING = 'pending';
    public const STATUS_CREATED = 'created';
    public const STATUS_SUCCEEDED = 'succeeded';
    public const STATUS_FAILED = 'failed';

    // Credibled application_status values
    public const CREDIBLED_COMPLETE = 'Complete';
    public const CREDIBLED_CANCELLED = 'Cancelled';

    /** Settings keys (cents) -- AssuredRent price shown/charged, and the internal Credibled cost. */
    public const PRICE_KEYS = [
        self::LEVEL_BASIC    => 'CRC_BASIC_AMOUNT_CENTS',
        self::LEVEL_ENHANCED => 'CRC_ENHANCED_AMOUNT_CENTS',
    ];
    public const COST_KEYS = [
        self::LEVEL_BASIC    => 'CRC_BASIC_CREDIBLED_COST_CENTS',
        self::LEVEL_ENHANCED => 'CRC_ENHANCED_CREDIBLED_COST_CENTS',
    ];

    protected $fillable = [
        'application_id', 'property_id', 'landlord_id', 'tenant_id',
        'level', 'credibled_check_type_uuid',
        'amount_cents', 'credibled_amount_cents', 'tax_cents', 'charged_cents', 'currency',
        'status', 'txn_no', 'invoice_no',
        'stripe_checkout_session_id', 'stripe_payment_intent_id', 'stripe_charge_id', 'stripe_balance_txn_id',
        'payment_method_type', 'receipt_url', 'client_ip', 'failure_code', 'failure_message',
        'credibled_check_uuid', 'credibled_application_url', 'credibled_status', 'credibled_result',
        'credibled_response', 'credibled_error',
        'requested_at', 'paid_at', 'fulfilled_at', 'submitted_at', 'invoiced_at', 'completed_at', 'status_checked_at',
    ];

    protected $casts = [
        'amount_cents'           => 'integer',
        'credibled_amount_cents' => 'integer',
        'tax_cents'              => 'integer',
        'charged_cents'          => 'integer',
        'credibled_response'     => 'array',
        'requested_at'           => 'datetime',
        'paid_at'                => 'datetime',
        'fulfilled_at'           => 'datetime',
        'submitted_at'           => 'datetime',
        'invoiced_at'            => 'datetime',
        'completed_at'           => 'datetime',
        'status_checked_at'      => 'datetime',
    ];

    // never serialise the Credibled link / raw response if the model ever ends up in JSON
    protected $hidden = ['credibled_application_url', 'credibled_response'];

    public function application()
    {
        return $this->belongsTo(TenantApplication::class, 'application_id');
    }

    public function landlord()
    {
        return $this->belongsTo(User::class, 'landlord_id');
    }

    public function tenant()
    {
        return $this->belongsTo(User::class, 'tenant_id');
    }

    public function property()
    {
        return $this->belongsTo(Property::class, 'property_id');
    }

    public function scopePaid($query)
    {
        return $query->where('status', self::STATUS_SUCCEEDED);
    }

    // add/update by tanmay das 11-12-26: paid but not finished yet (incl. not sent to Credibled) -- admin dashboard cards
    public function scopePendingForAdmin($query)
    {
        return $query->paid()->where(fn ($q) => $q->whereNull('credibled_status')
            ->orWhereNotIn('credibled_status', [self::CREDIBLED_COMPLETE, self::CREDIBLED_CANCELLED]));
    }

    /** AssuredRent price for a level, in cents (what the landlord pays, pre-tax). */
    public static function priceCents(string $level): int
    {
        return (int) Settings::get(self::PRICE_KEYS[$level] ?? '', 0);
    }

    /** Internal Credibled cost for a level, in cents (records only, never shown to landlords). */
    public static function credibledCostCents(string $level): int
    {
        return (int) Settings::get(self::COST_KEYS[$level] ?? '', 0);
    }

    public static function checkTypeUuid(string $level): ?string
    {
        return config('services.credibled.check_types.' . $level) ?: null;
    }

    public static function levelLabel(?string $level): string
    {
        return $level === self::LEVEL_ENHANCED
            ? 'Enhanced Canadian Criminal Record Check'
            : 'Basic Canadian Criminal Record Check';
    }

    public function getLevelLabelAttribute(): string
    {
        return self::levelLabel($this->level);
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_SUCCEEDED;
    }

    public function isComplete(): bool
    {
        return $this->credibled_status === self::CREDIBLED_COMPLETE;
    }

    /** Paid but Credibled could not be reached / refused the request -- admin follows up. */
    public function isSubmissionFailed(): bool
    {
        return $this->isPaid() && !$this->credibled_check_uuid && $this->credibled_error;
    }

    /** A paid check that still blocks buying another one for the same application. */
    public function blocksNewRequest(): bool
    {
        return $this->isPaid() && $this->credibled_status !== self::CREDIBLED_CANCELLED;
    }

    /** True while Credibled can still change the status (worth polling). */
    public function isOpen(): bool
    {
        return $this->isPaid() && $this->credibled_check_uuid
            && !in_array($this->credibled_status, [self::CREDIBLED_COMPLETE, self::CREDIBLED_CANCELLED], true);
    }

    /** Pre-tax AssuredRent price minus the Credibled cost, in cents. */
    public function getMarginCentsAttribute(): int
    {
        return (int) $this->amount_cents - (int) $this->credibled_amount_cents;
    }

    /**
     * Badge for the applicant tile / lists: [bootstrap colour, text]. $check null = nothing requested.
     */
    public static function badgeFor(?self $check): array
    {
        if (!$check) {
            return ['light', 'Not requested'];
        }
        if (!$check->isPaid()) {
            return $check->status === self::STATUS_FAILED ? ['light', 'Not requested'] : ['secondary', 'Payment pending'];
        }
        if ($check->isSubmissionFailed()) {
            return ['danger', 'Failed'];
        }
        if (!$check->credibled_check_uuid) {
            return ['info', 'Processing'];
        }

        return match ($check->credibled_status) {
            'Waiting On Candidate' => ['warning', 'Waiting on tenant'],
            'In Progress'          => ['info', 'In progress'],
            'Action Required'      => ['warning', 'Action required'],
            'In Dispute'           => ['warning', 'In dispute'],
            'Cancelled'            => ['secondary', 'Cancelled'],
            'Complete'             => match ($check->credibled_result) {
                'Cleared' => ['success', 'Clear'],
                'Review'  => ['danger', 'Review'],
                default   => ['success', 'Completed'],
            },
            default                => ['info', $check->credibled_status ?: 'Submitted'],
        };
    }

    /**
     * Latest relevant check per application id: the newest paid one, else the newest still-unpaid checkout
     * (pending/created) started in the last hour (Stripe sessions expire after 30 minutes).
     *
     * @return Collection<int, self> keyed by application_id
     */
    public static function latestForApplications($applicationIds, ?int $landlordId = null): Collection
    {
        $ids = collect($applicationIds)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        $rows = self::whereIn('application_id', $ids)
            ->when($landlordId, fn ($q) => $q->where('landlord_id', $landlordId))
            ->where(function ($q) {
                $q->where('status', self::STATUS_SUCCEEDED)
                  ->orWhere(function ($x) {
                      $x->whereIn('status', [self::STATUS_PENDING, self::STATUS_CREATED])
                        ->where('created_at', '>=', now()->subHour());
                  });
            })
            ->orderByDesc('id')
            ->get();

        return $rows->groupBy('application_id')->map(function ($group) {
            return $group->first(fn ($c) => $c->isPaid()) ?? $group->first();
        });
    }

    /**
     * Data keys used by the shared invoice email table / invoice page (emails.bank_verification.partials._invoice_table,
     * landlord.financial_payment.invoice). Tax recomputed from the property's province, same as the other flows.
     */
    public function invoiceData(): array
    {
        $this->loadMissing(['application.property.user', 'application.tenant']);
        $application = $this->application;
        $landlord = $application?->property?->user ?? $this->landlord;

        $tax = \App\Services\CanadaTaxService::calculate($application?->property?->property_state, round($this->amount_cents / 100, 2));
        $appRef = $application?->application_id ?: ('#' . $this->application_id);

        return [
            'heading'         => 'Payment Receipt / Invoice',
            'landlordName'    => $landlord?->name ?? 'Landlord',
            'invoiceDate'     => optional($this->paid_at)->format('Y-m-d') ?? now()->format('Y-m-d'),
            'invoiceNo'       => $this->invoice_no,
            'orderId'         => $this->txn_no,
            'tenantName'      => $application?->tenant?->name ?? 'Tenant',
            'itemDescription' => $this->level_label,
            'qty'             => 1,
            'price'           => number_format($tax['subtotal'], 2),
            'subtotal'        => number_format($tax['subtotal'], 2),
            'taxLabel'        => $tax['primary_label'],
            'taxRatePct'      => round($tax['primary_rate'] * 100, 2),
            'hstRatePct'      => round($tax['primary_rate'] * 100, 2),
            'hst'             => number_format($tax['primary_amount'], 2),
            'pstLabel'        => $tax['pst_label'],
            'pstRatePct'      => round($tax['pst_rate'] * 100, 2),
            'pstAmount'       => number_format($tax['pst_amount'], 2),
            'total'           => number_format($tax['total'], 2),
            'totalFloat'      => (float) $tax['total'],
            'issuerLine'      => config('billing.issuer_line'),
            'paidWith'        => ucfirst($this->payment_method_type ?: 'card') . ' $' . number_format($tax['total'], 2) . ' (CAD)',
            'receiptUrl'      => $this->receipt_url,
            'subject'         => sprintf('%s Receipt: %s (App %s)', config('app.name', 'AssuredRent'), $this->invoice_no, $appRef),
        ];
    }

    protected static function booted()
    {
        static::creating(function (self $m) {
            $m->currency ??= config('stripe.currency', 'cad');
            $m->txn_no ??= 'CRC-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(6));
            $m->requested_at ??= now();
        });

        static::created(function (self $m) {
            if (!$m->invoice_no) {
                $m->invoice_no = 'CR-' . now()->format('Y') . '-' . str_pad((string) $m->id, 6, '0', STR_PAD_LEFT);
                $m->saveQuietly();
            }
        });
    }
}
