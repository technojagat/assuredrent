<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TenantProfileRequest extends FormRequest
{
    public function authorize(): bool { return auth()->check(); }

    // add/update by tanmay das 16-09-26: step 1 asks "My current address is the same as my permanent address";
    // the stored flag is the opposite question, permanent_address_different ("the two addresses differ").
    protected function prepareForValidation(): void
    {
        // add/update by tanmay das 16-09-26: emails are compared and stored lower-cased, without stray spaces
        if (is_string($this->input('current_landlord_email'))) {
            $this->merge(['current_landlord_email' => strtolower(trim($this->input('current_landlord_email')))]);
        }

        if ($this->has('current_address_same')) {
            $this->merge(['permanent_address_different' => $this->boolean('current_address_same') ? '0' : '1']);
        }
    }

    public function rules(): array
    {
        return [
            'landlord_address' => ['exclude_unless:lives_in_rented_property,1', 'nullable', 'string', 'max:500'], // NEW

            // add/update by tanmay das 16-09-26: permanent address is always collected - it is prefilled from the
            // address entered at register/details.
            'permanent_address'     => ['nullable', 'string', 'max:191'],
            'permanent_house_no'    => ['required', 'string', 'max:50'],
            'permanent_street'      => ['required', 'string', 'max:191'],
            'permanent_postal_code' => ['required', 'string', 'max:20', 'regex:/^[A-Za-z]\d[A-Za-z]\s?\d[A-Za-z]\d$/'],
            'permanent_country'     => ['required', 'string', 'max:191'],
            'permanent_province'    => ['required', 'string', 'max:191'],
            'permanent_city'        => ['required', 'string', 'max:191'],

            // add/update by tanmay das 16-09-26: current address - validated (and required) only when the
            // "current address is different from my permanent address" checkbox is ticked; otherwise the controller
            // copies the permanent address into these columns. exclude_unless drops the fields entirely, so leftover
            // text in the hidden section can never fail validation the tenant can't see. living_from is always asked.
            'permanent_address_different' => ['nullable', 'boolean'],
            'tenant_address'    => ['exclude_unless:permanent_address_different,1', 'nullable', 'string', 'max:500'],
            'living_house_no'   => ['exclude_unless:permanent_address_different,1', 'required', 'string', 'max:50'],
            'living_street'     => ['exclude_unless:permanent_address_different,1', 'required', 'string', 'max:255'],
            'living_postal_code'=> ['exclude_unless:permanent_address_different,1', 'required', 'string', 'max:20', 'regex:/^[A-Za-z]\d[A-Za-z]\s?\d[A-Za-z]\d$/'],
            'living_country_id' => ['exclude_unless:permanent_address_different,1', 'required', 'string', 'max:255'],
            'living_province_id'=> ['exclude_unless:permanent_address_different,1', 'required', 'string', 'max:255'],
            'living_city_id'    => ['exclude_unless:permanent_address_different,1', 'required', 'string', 'max:255'],
            'living_from'       => ['required', 'date', 'before:today'],

            // add/update by tanmay das 15-09-26: "Do you currently live in a rented property?"
            // Yes -> landlord details required. No -> how long in Canada required (+ optional remark).
            // exclude_unless drops the other branch entirely, so text left in a hidden section never fails.
            'lives_in_rented_property'  => ['required', 'boolean'],
            'canada_residency_duration' => ['exclude_unless:lives_in_rented_property,0', 'required', 'in:' . implode(',', array_keys(\App\Models\TenantProfile::CANADA_RESIDENCY_DURATIONS))],
            'canada_residency_remark'   => ['exclude_unless:lives_in_rented_property,0', 'nullable', 'string', 'max:100'],

            'current_landlord_name'        => ['exclude_unless:lives_in_rented_property,1', 'required', 'string', 'max:150'],
            // add/update by tanmay das 15-09-26: digits only, exactly 10 (digits:10 rejects letters, spaces, hyphens, +1)
            'current_landlord_mobile'      => ['exclude_unless:lives_in_rented_property,1', 'required', 'digits:10'],
            // add/update by tanmay das 16-09-26: rfc + filter rejects dotless domains (a@b, x@localhost) and non-ASCII;
            // the regex also requires a 2+ letter TLD, matching the pattern on the input
            'current_landlord_email'       => ['exclude_unless:lives_in_rented_property,1', 'required', 'string', 'max:191', 'email:rfc,filter', 'regex:/\.[A-Za-z]{2,}$/'],
            'current_landlord_house_no'    => ['exclude_unless:lives_in_rented_property,1', 'required', 'string', 'max:50'],
            'current_landlord_street'      => ['exclude_unless:lives_in_rented_property,1', 'required', 'string', 'max:255'],
            'current_landlord_postal_code' => ['exclude_unless:lives_in_rented_property,1', 'required', 'string', 'max:20', 'regex:/^[A-Za-z]\d[A-Za-z]\s?\d[A-Za-z]\d$/'],
            'current_landlord_country_id'  => ['exclude_unless:lives_in_rented_property,1', 'required', 'string', 'max:191'],
            'current_landlord_province_id' => ['exclude_unless:lives_in_rented_property,1', 'required', 'string', 'max:191'],
            'current_landlord_city_id'     => ['exclude_unless:lives_in_rented_property,1', 'required', 'string', 'max:191'],

            // add/update by tanmay das 15-09-26: Screening tab. Every question must be answered; vehicles are
            // required (and validated) only when the tenant answers Yes to "Do you have a vehicle?".
            'smokes_or_vapes'          => ['required', 'boolean'],
            'given_notice_to_landlord' => ['required', 'in:' . implode(',', array_keys(\App\Models\TenantProfile::SCREENING_QUESTIONS['given_notice_to_landlord']['options']))],
            'refused_to_pay_rent'      => ['required', 'boolean'],
            'been_evicted'             => ['required', 'boolean'],
            'has_criminal_record'      => ['required', 'boolean'],
            'has_vehicle'              => ['required', 'boolean'],
            'vehicles'                 => ['exclude_unless:has_vehicle,1', 'required', 'array', 'min:1', 'max:' . \App\Models\TenantProfile::MAX_VEHICLES],
            'vehicles.*.make'          => ['exclude_unless:has_vehicle,1', 'required', 'string', 'max:50'],
            'vehicles.*.model'         => ['exclude_unless:has_vehicle,1', 'required', 'string', 'max:50'],
            'vehicles.*.year'          => ['exclude_unless:has_vehicle,1', 'required', 'integer', 'between:1900,' . (now()->year + 1)],
            'vehicles.*.license_plate' => ['exclude_unless:has_vehicle,1', 'required', 'string', 'max:15', 'regex:/^[A-Za-z0-9 -]+$/'],
            'screening_disclosure'     => ['nullable', 'string', 'max:200'],
        ];
    }

    public function messages(): array
    {
        return [
            'living_postal_code.regex' => 'Please enter a valid Canadian postal code for your current address (e.g., L1N 0J5)',
            'current_landlord_postal_code.regex' => 'Please enter a valid Canadian postal code (e.g., L1N 0J5)',
            // add/update by tanmay das 15-09-26
            'current_landlord_mobile.required' => "Please enter your landlord's mobile number.",
            'current_landlord_mobile.digits' => "Your landlord's mobile number must be exactly 10 digits (numbers only).",
            // add/update by tanmay das 16-09-26
            'current_landlord_email.required' => "Please enter your landlord's email address.",
            'current_landlord_email.email' => "Please enter a valid email address for your landlord (e.g. name@example.com).",
            'current_landlord_email.regex' => "Please enter a valid email address for your landlord (e.g. name@example.com).",
            'current_landlord_email.max' => "Your landlord's email address may not be longer than 191 characters.",
            'permanent_postal_code.regex' => 'Please enter a valid Canadian postal code for your permanent address (e.g., L1N 0J5)',
            'lives_in_rented_property.required' => 'Please tell us whether you currently live in a rented property.',
            'canada_residency_duration.required' => 'Please select how long you have been living in Canada.',
            'canada_residency_duration.in' => 'Please select a valid option for how long you have been living in Canada.',
            'vehicles.required' => 'Please add at least one vehicle, or answer No to "Do you have a vehicle?".',
            'vehicles.max' => 'You can add up to ' . \App\Models\TenantProfile::MAX_VEHICLES . ' vehicles.',
            'vehicles.*.year.between' => 'Please enter a valid vehicle year.',
            'vehicles.*.license_plate.regex' => 'A license plate can only contain letters, numbers, spaces and hyphens.',
        ] + $this->screeningMessages();
    }

    // add/update by tanmay das 15-09-26: "Please answer: <question>" for each unanswered Screening question
    private function screeningMessages(): array
    {
        $messages = [];
        foreach (\App\Models\TenantProfile::SCREENING_QUESTIONS as $field => $question) {
            $messages["{$field}.required"] = 'Please answer: ' . $question['label'];
        }

        return $messages;
    }

    // add/update by tanmay das 15-09-26: readable names for the permanent address errors
    public function attributes(): array
    {
        return [
            // add/update by tanmay das 16-09-26: current address is now the optional one, so name it too
            'living_house_no'       => 'current House/Apt No.',
            'living_street'         => 'current Street Name',
            'living_postal_code'    => 'current Postal Code',
            'living_country_id'     => 'current Country',
            'living_province_id'    => 'current Province',
            'living_city_id'        => 'current City',
            'living_from'           => 'Living From Date',
            'permanent_house_no'    => 'permanent House/Apt No.',
            'permanent_street'      => 'permanent Street Name',
            'permanent_postal_code' => 'permanent Postal Code',
            'permanent_country'     => 'permanent Country',
            'permanent_province'    => 'permanent Province',
            'permanent_city'        => 'permanent City',
            'canada_residency_remark' => 'remark',
            'vehicles.*.make'          => 'vehicle make',
            'vehicles.*.model'         => 'vehicle model',
            'vehicles.*.year'          => 'vehicle year',
            'vehicles.*.license_plate' => 'license plate',
            'screening_disclosure'     => 'disclosure',
        ];
    }
}