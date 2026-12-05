<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TenantProfile extends Model
{
    protected $fillable = [
        'user_id',
        'tenant_address', // Store tenant's selected address
        'landlord_address', // NEW: Store landlord's selected address
        'application_id',
        // Present address
        'living_house_no', 'living_street', 'living_postal_code',
        'living_country_id', 'living_province_id', 'living_city_id',
        'living_from',
        // add/update by tanmay das 15-09-26: permanent address (only when different from current)
        'permanent_address_different', 'permanent_address',
        'current_address_same', // add/update by tanmay das 16-09-26
        'permanent_house_no', 'permanent_street', 'permanent_postal_code',
        'permanent_country', 'permanent_province', 'permanent_city',
        // add/update by tanmay das 15-09-26: rental status (landlord details only when renting)
        'lives_in_rented_property', 'canada_residency_duration', 'canada_residency_remark',
        // add/update by tanmay das 15-09-26: Screening tab
        'smokes_or_vapes', 'given_notice_to_landlord', 'refused_to_pay_rent', 'been_evicted',
        'has_criminal_record', 'has_vehicle', 'screening_disclosure',
        // add/update by tanmay das 25-09-26: step 3 credit score
        'credit_score', 'credit_score_max', 'credit_score_provider',
        // Current landlord
        'current_landlord_name',
        'current_landlord_mobile', // add/update by tanmay das 15-09-26
        'current_landlord_email', // add/update by tanmay das 16-09-26
        'current_landlord_house_no', 'current_landlord_street', 'current_landlord_postal_code',
        'current_landlord_country_id', 'current_landlord_province_id', 'current_landlord_city_id',
        'status',
        'admin_note',
        // add/update by tanmay das 03-08-26
        'kyc_acknowledgment_id',
    ];

    protected $casts = [
        'living_from' => 'date',
        'permanent_address_different' => 'boolean', // add/update by tanmay das 15-09-26
        'current_address_same' => 'boolean', // add/update by tanmay das 16-09-26 (null = never answered)
        'landlord_feedback_requested_at' => 'datetime', // add/update by tanmay das 16-09-26
        'submitted_at'                   => 'datetime', // add/update by tanmay das 27-10-26
        'lives_in_rented_property'    => 'boolean', // add/update by tanmay das 15-09-26 (NULL = never answered)
        // add/update by tanmay das 15-09-26: Screening tab yes/no answers (NULL = never answered)
        'smokes_or_vapes'     => 'boolean',
        'refused_to_pay_rent' => 'boolean',
        'been_evicted'        => 'boolean',
        'has_criminal_record' => 'boolean',
        'has_vehicle'         => 'boolean',
        'credit_score'        => 'integer', // add/update by tanmay das 25-09-26
        'credit_score_max'    => 'integer',
    ];

    /**
     * add/update by tanmay das 25-09-26: the companies a tenant can pick for "Credit Score Checked With" on step 3 --
     * admin/settings -> Credit Score, plus the one this profile already saved if the admin has since removed it, so
     * re-saving step 3 doesn't force the tenant to change an answer that was valid when given.
     */
    public static function creditScoreProviderOptions(?self $profile): array
    {
        $options = \App\Support\Settings::creditScoreProviders();
        $saved   = $profile?->credit_score_provider;

        if (filled($saved) && !in_array($saved, $options, true)) {
            $options[] = $saved;
        }

        return $options;
    }

    /**
     * add/update by tanmay das 25-09-26: credit score bands for the gauge, from Equifax Canada's 300-900 ranges
     * (Poor < 560, Fair < 660, Good < 725, Very Good < 760, Excellent), scaled to the admin-set maximum so an 850 scale
     * gets proportional bands. The gauge starts at a third of the maximum (300 on a 900 scale), the lowest real score.
     */
    public static function creditScoreBands(int $max): array
    {
        $scale = fn (int $onNine) => (int) round($max * $onNine / 900);
        $min   = $scale(300);

        $bands = [
            ['label' => 'Poor',      'from' => $min,         'color' => '#d9534f'],
            ['label' => 'Fair',      'from' => $scale(560),  'color' => '#f0883e'],
            ['label' => 'Good',      'from' => $scale(660),  'color' => '#f5c342'],
            ['label' => 'Very Good', 'from' => $scale(725),  'color' => '#8bc34a'],
            ['label' => 'Excellent', 'from' => $scale(760),  'color' => '#2e9e5b'],
        ];
        foreach ($bands as $i => $band) {
            $bands[$i]['to'] = isset($bands[$i + 1]) ? $bands[$i + 1]['from'] - 1 : $max;
        }

        return ['min' => $min, 'max' => $max, 'bands' => $bands];
    }

    public const STATUS_INCOMPLETE = 'Incomplete';
    public const STATUS_PENDING  = 'Pending';
    public const STATUS_APPROVED = 'Approved';
    public const STATUS_REJECTED = 'Rejected';

    // add/update by tanmay das 15-09-26: answers to "How long have you been living in Canada?"
    // (asked when the tenant does not live in a rented property). Keys are what's stored.
    public const CANADA_RESIDENCY_DURATIONS = [
        'lt_1' => 'Less than 1 year',
        'lt_2' => 'Less than 2 years',
        'lt_3' => 'Less than 3 years',
        'lt_4' => 'Less than 4 years',
        'lt_5' => 'Less than 5 years',
        'gt_5' => 'More than 5 years',
    ];

    // add/update by tanmay das 15-09-26: Screening tab questions, in the order they're asked. Keys are the
    // tenant_profiles columns; option keys are what's posted and stored. The form, validation and error
    // messages all read this list, so wording or an option only ever changes here.
    public const SCREENING_QUESTIONS = [
        'smokes_or_vapes' => [
            'label'   => 'Do you smoke or vape?',
            'options' => ['1' => 'Yes', '0' => 'No'],
        ],
        'given_notice_to_landlord' => [
            'label'   => 'Have you given notice to your current landlord?',
            'options' => ['yes' => 'Yes', 'no' => 'No', 'not_applicable' => 'Not Applicable'],
        ],
        'refused_to_pay_rent' => [
            'label'   => 'Have you ever refused to pay rent?',
            'options' => ['1' => 'Yes', '0' => 'No'],
        ],
        'been_evicted' => [
            'label'   => 'Have you ever been evicted from a rental property?',
            'options' => ['1' => 'Yes', '0' => 'No'],
        ],
        'has_criminal_record' => [
            'label'   => 'Do you have a criminal record?',
            'options' => ['1' => 'Yes', '0' => 'No'],
        ],
        'has_vehicle' => [
            'label'   => 'Do you have a vehicle?',
            'options' => ['1' => 'Yes', '0' => 'No'],
        ],
    ];

    // add/update by tanmay das 15-09-26: most vehicles a tenant can list on the Screening tab
    public const MAX_VEHICLES = 5;

    // add/update by tanmay das 15-09-26: a Screening answer as its radio value ('1' / '0' / 'not_applicable' ...),
    // or null when the question has never been answered.
    public function screeningAnswer(string $field): ?string
    {
        $value = $this->{$field};

        if ($value === null) {
            return null;
        }

        return is_bool($value) ? ($value ? '1' : '0') : (string) $value;
    }

    // add/update by tanmay das 15-09-26: the step 1 rental answer as the radio value ('1' / '0'), or null when
    // unanswered. Profiles saved before the question existed but already holding landlord details count as '1',
    // so returning tenants see their landlord information rather than a blank question.
    public function rentedPropertyAnswer(): ?string
    {
        if ($this->lives_in_rented_property === null) {
            return filled($this->current_landlord_name) ? '1' : null;
        }

        return $this->lives_in_rented_property ? '1' : '0';
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    // add/update by tanmay das 03-08-26
    public function requiredDocumentAcknowledgments()
    {
        return $this->morphMany(RequiredDocumentAcknowledgment::class, 'acknowledgable');
    }
}