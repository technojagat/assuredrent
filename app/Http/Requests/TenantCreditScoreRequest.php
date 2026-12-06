<?php

namespace App\Http\Requests;

use App\Models\TenantDocument;
use App\Models\TenantProfile;
use App\Support\Settings;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * add/update by tanmay das 25-09-26: tenant wizard step 4 -- Credit Score.
 * The score out of the admin-set maximum (admin/settings -> Credit Score), the company it was checked with, and the
 * credit report. credit_score_max is only echoed back by the form; the controller stores the setting, not this.
 */
class TenantCreditScoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    public function rules(): array
    {
        $user = $this->user();

        // The report is required only until one is on file; re-saving step 4 may keep the existing report.
        $hasReport = TenantDocument::where('user_id', $user->id)->where('category', 'CREDIT_REPORT')->exists();

        return [
            'credit_score'          => ['required', 'integer', 'min:0', 'max:' . Settings::creditScoreMax()],
            // the admin's list, plus a company this tenant saved before the admin removed it
            'credit_score_provider' => ['required', 'string', Rule::in(TenantProfile::creditScoreProviderOptions($user->tenantProfile))],
            'credit_score_max'      => ['nullable', 'integer'],
            'credit_report'         => [$hasReport ? 'nullable' : 'required', 'file', 'mimes:pdf', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'credit_score.required'          => 'Please enter your credit score.',
            'credit_score.integer'           => 'Your credit score must be a whole number.',
            'credit_score.min'               => 'Your credit score can\'t be below 0.',
            'credit_score.max'               => 'Your credit score can\'t be more than ' . Settings::creditScoreMax() . '.',
            'credit_score_provider.required' => 'Please select the company that checked your credit score.',
            'credit_score_provider.in'       => 'Please select a company from the list.',
            'credit_report.required'         => 'Please upload your credit report.',
            'credit_report.mimes'            => 'The credit report must be a PDF.',
            'credit_report.max'              => 'The credit report must not be larger than 2MB.',
        ];
    }
}
