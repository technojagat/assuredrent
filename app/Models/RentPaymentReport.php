<?php

namespace App\Models;

use App\Services\CanadaTaxService;
use App\Support\Settings;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletes;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * add/update by tanmay das 22-12-26: one landlord rent payment report (missed months) for a tenant who approved
 * Rent Payment Reporting. Holds the Stripe payment (same column names as criminal_record_checks, so the landlord
 * payments list can UNION it) and the admin FrontLobby filing workflow (report_status).
 */
class RentPaymentReport extends Model
{
    use SoftDeletes;

    // payment status (same values as the other payment tables)
    public const STATUS_PENDING = 'pending';
    public const STATUS_CREATED = 'created';
    public const STATUS_SUCCEEDED = 'succeeded';
    public const STATUS_FAILED = 'failed';

    // workflow status
    public const REPORT_PAYMENT_PENDING = 'payment_pending';
    public const REPORT_AWAITING_ADMIN = 'awaiting_admin';
    public const REPORT_REPORTED = 'reported';
    public const REPORT_REJECTED = 'rejected';
    public const REPORT_STATUSES = [self::REPORT_PAYMENT_PENDING, self::REPORT_AWAITING_ADMIN, self::REPORT_REPORTED, self::REPORT_REJECTED];
    /** Statuses the admin can set from the details page. */
    public const ADMIN_UPDATE_STATUSES = [self::REPORT_REPORTED, self::REPORT_REJECTED];

    public const FEE_KEY = 'RENT_REPORTING_AMOUNT_CENTS';
    public const ADMIN_SLA_HOURS = 72;
    public const ITEM_LABEL = 'Rent Payment Reporting (FrontLobby)';

    protected $fillable = [
        'consent_id', 'application_id', 'property_id', 'landlord_id', 'tenant_id', 'agreement_id',
        'monthly_rent_amount', 'rent_due_day',
        'unpaid_months', 'note', 'landlord_declared_at', 'client_ip',
        'client_timezone', 'client_user_agent', // add/update by tanmay das 22-12-26
        'amount_cents', 'tax_cents', 'charged_cents', 'currency',
        'status', 'txn_no', 'invoice_no',
        'stripe_checkout_session_id', 'stripe_payment_intent_id', 'stripe_charge_id', 'stripe_balance_txn_id',
        'payment_method_type', 'receipt_url', 'failure_code', 'failure_message',
        'paid_at', 'fulfilled_at', 'invoiced_at',
        'report_status', 'admin_due_at', 'admin_update_message', 'admin_updated_at', 'admin_updated_by',
    ];

    protected $casts = [
        'unpaid_months'        => 'array',
        'monthly_rent_amount'  => 'decimal:2',
        'rent_due_day'         => 'integer',
        'amount_cents'         => 'integer',
        'tax_cents'            => 'integer',
        'charged_cents'        => 'integer',
        'landlord_declared_at' => 'datetime',
        'paid_at'              => 'datetime',
        'fulfilled_at'         => 'datetime',
        'invoiced_at'          => 'datetime',
        'admin_due_at'         => 'datetime',
        'admin_updated_at'     => 'datetime',
    ];

    public function consent()
    {
        return $this->belongsTo(RentReportingConsent::class, 'consent_id');
    }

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

    public function adminUpdater()
    {
        return $this->belongsTo(User::class, 'admin_updated_by');
    }

    // add/update by tanmay das 22-12-26: the month records this report created, and its audit events
    public function records()
    {
        return $this->hasMany(RentPaymentRecord::class, 'rent_payment_report_id')->orderBy('period');
    }

    public function events()
    {
        return $this->hasMany(RentReportingEvent::class, 'report_id');
    }

    /** Latest event of an action for this report (e.g. report_submitted, payment_succeeded). */
    public function latestEvent(string $action): ?RentReportingEvent
    {
        return $this->events()->where('action', $action)->latest('id')->first();
    }

    /**
     * Months of this report with their due date and grace end (from the month records; computed when missing).
     *
     * @return array<int, array{label: string, due: string, grace: string}>
     */
    public function monthDetails(): array
    {
        $records = $this->records()->get()->keyBy(fn ($r) => $r->period->format('Y-m'));
        $application = $this->application;

        return collect((array) $this->unpaid_months)->map(function ($ym) use ($records, $application) {
            $rec = $records->get($ym);
            if ($rec) {
                return ['label' => $rec->period_label, 'due' => $rec->due_date->format('d M Y'), 'grace' => $rec->graceEndsLocal()];
            }
            $label = self::monthLabel($ym);
            if (!$application || $this->rent_due_day === null) {
                return ['label' => $label, 'due' => '—', 'grace' => '—'];
            }
            $tz = \App\Services\RentPaymentScheduleService::timezoneFor($application);
            $period = \Carbon\Carbon::createFromFormat('Y-m-d', $ym . '-01', $tz)->startOfDay();
            $due = \App\Services\RentPaymentScheduleService::dueDate($period, (int) $this->rent_due_day, $tz);
            $grace = \App\Services\RentPaymentScheduleService::graceEnd($due);

            return ['label' => $label, 'due' => $due->format('d M Y'), 'grace' => RentReportingEvent::formatInZone($grace, $tz)];
        })->values()->all();
    }

    public function scopePaid($query)
    {
        return $query->where('status', self::STATUS_SUCCEEDED);
    }

    public function scopePaymentPending($query)
    {
        return $query->where('report_status', self::REPORT_PAYMENT_PENDING);
    }

    public function scopeAwaitingAdmin($query)
    {
        return $query->where('report_status', self::REPORT_AWAITING_ADMIN);
    }

    public function scopeOverdue($query)
    {
        return $query->awaitingAdmin()->whereNotNull('admin_due_at')->where('admin_due_at', '<', now());
    }

    public static function feeCents(): int
    {
        return (int) Settings::get(self::FEE_KEY, 0);
    }

    public function isPaid(): bool
    {
        return $this->status === self::STATUS_SUCCEEDED;
    }

    public function isOverdue(): bool
    {
        return $this->report_status === self::REPORT_AWAITING_ADMIN && $this->admin_due_at && $this->admin_due_at->isPast();
    }

    // add/update by tanmay das 22-12-26: rent terms text now includes the grace period
    public function getRentTermsTextAttribute(): ?string
    {
        return TenantApplication::rentTermsText($this->monthly_rent_amount, $this->rent_due_day);
    }

    /** "2026-10" -> "October 2026" */
    public static function monthLabel(string $ym): string
    {
        try {
            return Carbon::createFromFormat('Y-m-d', $ym . '-01')->format('F Y');
        } catch (\Throwable $e) {
            return $ym;
        }
    }

    public function getUnpaidMonthLabelsAttribute(): array
    {
        return array_map([self::class, 'monthLabel'], (array) $this->unpaid_months);
    }

    public function getUnpaidMonthsTextAttribute(): string
    {
        return implode(', ', $this->unpaid_month_labels);
    }

    public static function reportStatusLabel(?string $status): string
    {
        return match ($status) {
            self::REPORT_PAYMENT_PENDING => 'Payment Pending',
            self::REPORT_AWAITING_ADMIN  => 'Awaiting Admin Update',
            self::REPORT_REPORTED        => 'Reported to FrontLobby',
            self::REPORT_REJECTED        => 'Rejected',
            default                      => ucfirst(str_replace('_', ' ', (string) $status)),
        };
    }

    /** [bootstrap colour, text] for the report workflow status. */
    public static function badgeFor(?self $report): array
    {
        if (!$report) {
            return ['light', 'No report'];
        }

        return match ($report->report_status) {
            self::REPORT_PAYMENT_PENDING => ['secondary', 'Payment Pending'],
            self::REPORT_AWAITING_ADMIN  => $report->isOverdue() ? ['danger', 'Awaiting Admin (Overdue)'] : ['info', 'Awaiting Admin Update'],
            self::REPORT_REPORTED        => ['success', 'Reported'],
            self::REPORT_REJECTED        => ['danger', 'Rejected'],
            default                      => ['light', self::reportStatusLabel($report->report_status)],
        };
    }

    /**
     * Month choices for the report form: the last 24 months up to the current one, newest first.
     *
     * @return array<string, string> "Y-m" => "F Y"
     */
    public static function monthOptions(int $count = 24): array
    {
        $out = [];
        $cursor = now()->startOfMonth();
        for ($i = 0; $i < $count; $i++) {
            $out[$cursor->format('Y-m')] = $cursor->format('F Y');
            $cursor = $cursor->copy()->subMonth();
        }

        return $out;
    }

    /** @return Collection<int, Collection<int, self>> keyed by application_id, newest first */
    public static function forApplications($applicationIds, ?int $landlordId = null): Collection
    {
        $ids = collect($applicationIds)->filter()->unique()->values();
        if ($ids->isEmpty()) {
            return collect();
        }

        return self::whereIn('application_id', $ids)
            ->when($landlordId, fn ($q) => $q->where('landlord_id', $landlordId))
            ->orderByDesc('id')
            ->get()
            ->groupBy('application_id');
    }

    /** Data keys for the shared invoice email table / invoice page (same as CriminalRecordCheck::invoiceData()). */
    public function invoiceData(): array
    {
        $this->loadMissing(['application.property.user', 'application.tenant']);
        $application = $this->application;
        $landlord = $application?->property?->user ?? $this->landlord;

        $tax = CanadaTaxService::calculate($application?->property?->property_state, round($this->amount_cents / 100, 2));
        $appRef = $application?->application_id ?: ('#' . $this->application_id);

        return [
            'heading'         => 'Payment Receipt / Invoice',
            'landlordName'    => $landlord?->name ?? 'Landlord',
            'invoiceDate'     => optional($this->paid_at)->format('Y-m-d') ?? now()->format('Y-m-d'),
            'invoiceNo'       => $this->invoice_no,
            'orderId'         => $this->txn_no,
            'tenantName'      => $application?->tenant?->name ?? 'Tenant',
            'itemDescription' => self::ITEM_LABEL,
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
            $m->txn_no ??= 'RPR-' . now()->format('YmdHis') . '-' . strtoupper(Str::random(6));
        });

        static::created(function (self $m) {
            if (!$m->invoice_no) {
                $m->invoice_no = 'RR-' . now()->format('Y') . '-' . str_pad((string) $m->id, 6, '0', STR_PAD_LEFT);
                $m->saveQuietly();
            }
        });
    }
}
