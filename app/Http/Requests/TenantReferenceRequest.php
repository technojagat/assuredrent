<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TenantReferenceRequest extends FormRequest
{
    public function authorize(): bool { return auth()->check(); }

    public function rules(): array
    {
        return [
            'name'           => ['required','string','max:150'],
            'email'          => ['nullable','email','max:150'],
            'phone'          => ['nullable','string','max:40'],

            // add/update by tanmay das 09-10-26: id of an active row in the admin-managed relationships table
            'relation_id'    => ['required','integer', Rule::exists('relationships','id')->where('is_active', 1)],
            'years_known'    => ['required','regex:/^\d{1,2}(\.\d)?$/'],

            // Address components
            'house_no'       => ['required','string','max:50'],
            'street'         => ['required','string','max:150'],
            'postal_code'    => ['required','string','max:10', 'regex:/^[A-Za-z]\d[A-Za-z]\s?\d[A-Za-z]\d$/'],
            'country'        => ['required','string','max:255'],
            'province'       => ['required','string','max:255'],
            'city'           => ['required','string','max:255'],

            // Store as before
            'reference_file' => ['nullable','file','mimes:pdf,jpg,jpeg,png,webp','max:5120'],
        ];
    }

    public function messages(): array
    {
        return [
            'years_known.regex' => 'Use a number up to 2 digits, optionally with one decimal (e.g., 2 or 2.5).',
            'postal_code.regex' => 'Please enter a valid Canadian postal code (e.g., L1N 0J5)',
            // add/update by tanmay das 09-10-26
            'relation_id.required' => 'Please choose how you know this reference.',
            'relation_id.exists'   => 'Please choose a relation from the list.',
            'relation_id.integer'  => 'Please choose a relation from the list.',
        ];
    }
}