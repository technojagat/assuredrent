<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class TenantApplication extends Model
{
    // add/update by tanmay das 28-10-26: the move-in inspection report can be re-uploaded for this many days after
    // the FIRST upload; after that it is final (button hidden, upload/delete refused)
    public const INSPECTION_REUPLOAD_DAYS = 3;

    protected $fillable = [
        'tenant_id','property_id',
        'id_proof_1','id_proof_2',
        'orea_410_form','orea_400_form',
        'pay_slip_1','pay_slip_2','pay_slip_3',
        'credit_report',
        'bank_statement_1','bank_statement_2','bank_statement_3',
        'requested_move_in','remarks',
        'status','final_move_on_date','agreement_id','agreement_date','submitted_at', 'application_id',
         'total_occupants', 'adults', 'minors', 'has_pets', 'pet_types',
        //  add/update by tanmay das 07-07-26
        'landlord_background_check_status', 'background_check_note', 'background_check_url',
        // add/update by tanmay das 03-08-26
        'background_check_acknowledgment_id', 'income_verification_acknowledgment_id',
        // add/update by tanmay das 11-07-26
        'bi_weekly',
        // add/update by tanmay das 18-07-26
        'submission_timezone',
        // add/update by tanmay das 01-08-26
        'lease_agreement_consent',
        'lease_agreement_consented_at',
        // add/update by tanmay das 15-08-26: province form labels captured at submission time
        // add/update by tanmay das 17-08-26: renamed orea_form_* -> lease_form_*
        'lease_form_card_label',
        'lease_form_1_label',
        'lease_form_2_label',
        // add/update by tanmay das 22-12-26: rent terms set with the agreement number
        'final_rent_amount', 'rent_due_day', 'rent_terms_set_at',

    ];

    protected $casts = [
        'requested_move_in' => 'date',
        'final_move_on_date'=> 'date',
        'agreement_date'    => 'date',
        // add/update by tanmay das 22-12-26: rent terms set with the agreement number
        'final_rent_amount' => 'decimal:2',
        'rent_due_day'      => 'integer',
        'rent_terms_set_at' => 'datetime',
        'submitted_at'      => 'datetime',
        'tenant_accepted_at'=> 'datetime',
        'tenant_requested_edit_at' => 'datetime',
        'landlord_verified_at' => 'datetime',
        // add/update by tanmay das 01-08-26
        'lease_agreement_consent' => 'boolean',
        'lease_agreement_consented_at' => 'datetime',
        // add/update by tanmay das 06-10-26: "Finalize Tenant" + agreement-number audit
        'finalized_at' => 'datetime',
        'agreement_generated_at' => 'datetime',
        'in_person_meeting_date' => 'date',
        'agreement_sign_by' => 'date',
        'agreement_sent_at' => 'datetime',
        'inspection_report_uploaded_at' => 'datetime',
        'inspection_report_first_uploaded_at' => 'datetime', // add/update by tanmay das 28-10-26
        'agreement_submitted_at' => 'datetime',
        'movein_submitted_at'    => 'datetime', // add/update by tanmay das 14-10-26
        'signed_agreement_uploaded_at' => 'datetime', // add/update by tanmay das 28-10-26
    ];

    /**
     * add/update by tanmay das 18-07-26
     */
    /**
     * add/update by tanmay das 14-10-26: the calendar date the tenant applied on (Y-m-d), in the timezone they
     * applied from -- the same date "Applied On" shows. Static so query-builder rows can use it too.
     */
    public static function appliedOnDateFor($submittedAt, ?string $timezone): ?string
    {
        if (!$submittedAt) {
            return null;
        }

        return \Carbon\Carbon::parse($submittedAt)->setTimezone($timezone ?: config('app.timezone'))->format('Y-m-d');
    }

    public function appliedOnDate(): ?string
    {
        return self::appliedOnDateFor($this->submitted_at ?? $this->created_at, $this->submission_timezone);
    }

    public function getSubmittedAtDisplayAttribute(): ?string
    {
        if (!$this->submitted_at) {
            return null;
        }

        $tz = $this->submission_timezone ?: config('app.timezone');

        return \App\Services\TimezoneService::formatLocalDateTime($this->submitted_at, $tz, \App\Services\TimezoneService::cityFromTimezone($tz));
    }

    /**
     * The requested move-in date belongs to the PROPERTY's calendar, not the
     * tenant's own location — "move in July 21" for a Toronto property means
     * July 21 in Toronto regardless of where the tenant is browsing from.
     * add/update by tanmay das 18-07-26
     */
    public function getRequestedMoveInDisplayAttribute(): ?string
    {
        if (!$this->requested_move_in) {
            return null;
        }

        $property = $this->property;
        $tz = $property?->available_timezone ?: \App\Services\TimezoneService::timezoneForProvince($property?->property_state);
        $province = \App\Services\TimezoneService::provinceAbbreviation($property?->property_state);
        $label = trim(($property?->property_city ?: '') . ($province ? ', ' . $province : ''), ', ');

        return \App\Services\TimezoneService::formatLocalDateTime($this->requested_move_in, $tz, $label ?: null);
    }

    public function tenant()  { return $this->belongsTo(User::class, 'tenant_id'); }
    /**
     * add/update by tanmay das 14-10-26: status wording shown to the landlord (applicants cards and the
     * application page). Display only -- the stored status is unchanged. Static so query-builder rows
     * (the applicants list) can use it as well as models.
     */
    public static function landlordStatusLabelFor(?string $status, bool $hasInspectionReport): string
    {
        return match ($status) {
            'Pending'  => 'Pending For Landlord Review',
            'Approved' => $hasInspectionReport ? 'Accepted' : 'Accepted and move-in inspection pending',
            default    => ucfirst((string) $status),
        };
    }

    public function landlordStatusLabel(): string
    {
        return self::landlordStatusLabelFor($this->status, (bool) $this->inspection_report_file);
    }

    /**
     * add/update by tanmay das 06-10-26: the inspection-report consent the tenant accepted most recently --
     * the snapshot rows (label + acknowledged_at) saved with their latest upload. Empty when none.
     */
    public function latestInspectionConsent()
    {
        $rows = $this->requiredDocumentAcknowledgments()
            ->where('context', \App\Models\RequiredDocument::CONTEXT_TENANT_INSPECTION_REPORT)
            ->orderByDesc('acknowledged_at')->orderBy('id')->get();
        $latest = optional($rows->first())->acknowledged_at;

        return $latest ? $rows->filter(fn ($r) => (string) $r->acknowledged_at === (string) $latest)->values() : collect();
    }

    // add/update by tanmay das 06-10-26: every "Finalize Tenant" email sent for this application
    public function agreementSends() { return $this->hasMany(TenantAgreementSend::class, 'tenant_application_id')->latest('id'); }
    public function property(){ return $this->belongsTo(Property::class, 'property_id'); }

    /**
     * The province form labels to display for this application: the snapshot taken when it was
     * submitted, falling back to the property's current province for applications filed before
     * those columns existed (they're all null on older rows).
     *
     * Slot mapping matches the apply form: form_1 -> orea_410_form, form_2 -> orea_400_form.
     *
     * `form_2_enabled` says whether this application was filed in a province that collects a
     * second form -- from its own snapshot first, so clearing a province's label later can't
     * retro-hide a document this tenant actually uploaded.
     *
     * add/update by tanmay das 15-08-26, form_2_enabled added 17-08-26
     *
     * @return array{card: string, form_1: string, form_2: string, form_2_enabled: bool}
     */
    public function formLabels(): array
    {
        $fallback = Province::formLabelsFor(optional($this->property)->property_state);

        return [
            'card'           => $this->lease_form_card_label ?: $fallback['card'],
            'form_1'         => $this->lease_form_1_label ?: $fallback['form_1'],
            'form_2'         => $this->lease_form_2_label ?: $fallback['form_2'],
            'form_2_enabled' => trim((string) $this->lease_form_2_label) !== ''
                || filled($this->orea_400_form)
                || $fallback['form_2_enabled'],
        ];
    }
    // add/update by tanmay das 01-08-26
    public function requiredDocumentAcknowledgments(){ return $this->morphMany(\App\Models\RequiredDocumentAcknowledgment::class, 'acknowledgable'); }
    public function tenantRating()   { return $this->hasOne(\App\Models\TenantRating::class, 'tenant_application_id'); }
    public function tenantComplaint(){ return $this->hasOne(\App\Models\TenantComplaint::class, 'tenant_application_id'); }

    public function incomeVerification()
    {
        return $this->hasOne(IncomeVerification::class, 'application_id');
    }

    public function communications()
    {
        return $this->hasMany(\App\Models\PropertyCommunication::class, 'tenant_application_id');
    }

    // add/update by tanmay das 07-07-26
    public function backgroundCheckDocuments()
    {
        return $this->hasMany(\App\Models\BackgroundCheckDocument::class, 'application_id');
    }

    /**
     * add/update by tanmay das 28-10-26: when the signed agreement was uploaded, in full local form --
     * e.g. "4:12 P.M. Wednesday, October 28, 2026 (EDT), Time in Toronto". Uses the zone the tenant uploaded
     * from; older uploads (zone never recorded) fall back to the tenant's province zone. Null when no upload.
     */
    public function getSignedAgreementUploadedDisplayAttribute(): ?string
    {
        if (!$this->signed_agreement_file || !$this->signed_agreement_uploaded_at) {
            return null;
        }

        $tz = $this->signed_agreement_timezone;
        if ($tz && \App\Services\TimezoneService::isValid($tz)) {
            return \App\Services\TimezoneService::formatLocalDateTime(
                $this->signed_agreement_uploaded_at,
                $tz,
                \App\Services\TimezoneService::cityFromTimezone($tz)
            );
        }

        return optional($this->tenant)->formatInOwnTimezone($this->signed_agreement_uploaded_at)
            ?? \App\Services\TimezoneService::formatLocalDateTime($this->signed_agreement_uploaded_at, config('app.timezone'));
    }

    /**
     * add/update by tanmay das 28-10-26: the Agreement Date in full local form -- when the agreement number was
     * generated, in the zone the landlord generated it from (e.g. "2:05 P.M. Wednesday, October 28, 2026 (EDT),
     * Time in Toronto"). Generated before the zone was recorded: the landlord's province zone. Applications that
     * only ever had a plain agreement_date (older flow) show that date. Null when there is none.
     */
    public function getAgreementDateDisplayAttribute(): ?string
    {
        $at = $this->agreement_generated_at ? \Carbon\Carbon::parse($this->agreement_generated_at) : null;

        if ($at) {
            $tz = $this->agreement_generated_timezone;
            if ($tz && \App\Services\TimezoneService::isValid($tz)) {
                return \App\Services\TimezoneService::formatLocalDateTime($at, $tz, \App\Services\TimezoneService::cityFromTimezone($tz));
            }
            $by = $this->agreement_generated_by ? \App\Models\User::find($this->agreement_generated_by) : null;
            $landlord = $by ?: optional($this->property)->user;
            if ($landlord) {
                return $landlord->formatInOwnTimezone($at);
            }
            return \App\Services\TimezoneService::formatLocalDateTime($at, config('app.timezone'));
        }

        return $this->agreement_date ? \Carbon\Carbon::parse($this->agreement_date)->format('d M Y') : null;
    }

    /**
     * add/update by tanmay das 28-10-26: when the move-in inspection report was uploaded, in full local form, in the
     * zone the tenant uploaded from; older uploads (zone never recorded) in the tenant's province zone.
     */
    public function getInspectionReportUploadedDisplayAttribute(): ?string
    {
        if (!$this->inspection_report_file || !$this->inspection_report_uploaded_at) {
            return null;
        }

        $tz = $this->inspection_report_timezone;
        if ($tz && \App\Services\TimezoneService::isValid($tz)) {
            return \App\Services\TimezoneService::formatLocalDateTime(
                $this->inspection_report_uploaded_at,
                $tz,
                \App\Services\TimezoneService::cityFromTimezone($tz)
            );
        }

        return optional($this->tenant)->formatInOwnTimezone($this->inspection_report_uploaded_at)
            ?? \App\Services\TimezoneService::formatLocalDateTime($this->inspection_report_uploaded_at, config('app.timezone'));
    }

    /** add/update by tanmay das 28-10-26: last moment the inspection report may be re-uploaded (null = none uploaded yet). */
    public function inspectionReuploadDeadline(): ?\Carbon\Carbon
    {
        return $this->inspection_report_first_uploaded_at
            ? $this->inspection_report_first_uploaded_at->copy()->addDays(self::INSPECTION_REUPLOAD_DAYS)
            : null;
    }

    /** add/update by tanmay das 28-10-26: true before the first upload and during the re-upload window. */
    public function canUploadInspectionReport(): bool
    {
        $deadline = $this->inspectionReuploadDeadline();

        return !$deadline || now()->lt($deadline);
    }

    /** add/update by tanmay das 28-10-26: the deadline in full local form, in the zone the report was uploaded from. */
    public function getInspectionReuploadDeadlineDisplayAttribute(): ?string
    {
        $deadline = $this->inspectionReuploadDeadline();
        if (!$deadline) {
            return null;
        }

        $tz = $this->inspection_report_timezone;
        if ($tz && \App\Services\TimezoneService::isValid($tz)) {
            return \App\Services\TimezoneService::formatLocalDateTime($deadline, $tz, \App\Services\TimezoneService::cityFromTimezone($tz));
        }

        return optional($this->tenant)->formatInOwnTimezone($deadline)
            ?? \App\Services\TimezoneService::formatLocalDateTime($deadline, config('app.timezone'));
    }

    // add/update by tanmay das 22-12-26: rent terms (set with the agreement number) helpers
    public function hasRentTerms(): bool
    {
        return $this->final_rent_amount !== null && $this->rent_due_day !== null;
    }

    public static function rentTermsText($amount, $dueDay): ?string
    {
        if ($amount === null || $dueDay === null) {
            return null;
        }

        // add/update by tanmay das 22-12-26: grace period (admin setting RENT_REPORTING_GRACE_DAYS) added to the text
        return '$' . number_format((float) $amount, 2) . ' CAD / month, due on day ' . (int) $dueDay . ' of each month'
            . \App\Services\RentPaymentScheduleService::graceText((int) $dueDay);
    }

    /** Validation rules shared by every form that sets the rent terms. */
    public static function rentTermsRules(): array
    {
        return [
            'final_rent_amount' => ['required', 'numeric', 'min:1', 'max:1000000'],
            'rent_due_day'      => ['required', 'integer', 'min:1', 'max:31'],
        ];
    }
}
