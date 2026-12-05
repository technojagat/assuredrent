<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TenantDocumentsRequest extends FormRequest
{
    public function authorize(): bool { return auth()->check(); }

    public function rules(): array
    {
        $file = ['file','mimes:pdf','max:2048'];

        // add/update by tanmay das 01-09-26: the two ID proofs also take a photo of the document
        // (JPG/PNG) capped at 1MB, since tenants photograph a licence/passport rather than scan
        // it. Mirrors the same rule on the property-apply form. Every other document on this
        // wizard step stays PDF-only at 2MB. The 1MB image cap is enforced by the closure below
        // rather than a plain max:1024, so a PDF ID proof keeps the same 2MB allowance as the
        // rest of the form.
        $idProof = ['nullable', 'file', 'mimes:pdf,jpg,jpeg,png', 'max:2048', $this->imageSizeRule()];

        return [
            // ID Proofs (new)
            'id_proof_1' => $idProof,
            'id_proof_2' => $idProof,

            // Pay Slips (latest 3)
            'pay_slip_1' => ['nullable', ...$file],
            'pay_slip_2' => ['nullable', ...$file],
            'pay_slip_3' => ['nullable', ...$file],

            // Credit Report: moved to step 4 (TenantCreditScoreRequest) -- add/update by tanmay das 25-09-26

            // Bank Statements (latest 3 months)
            'bank_statement_1' => ['nullable', ...$file],
            'bank_statement_2' => ['nullable', ...$file],
            'bank_statement_3' => ['nullable', ...$file],

            // Dates (optional)
            'id_proof_1_date' => ['nullable','date'],
            'id_proof_2_date' => ['nullable','date'],

            'pay_slip_1_date' => ['nullable','date'],
            'pay_slip_2_date' => ['nullable','date'],
            'pay_slip_3_date' => ['nullable','date'],


            'bank_statement_1_date' => ['nullable','date'],
            'bank_statement_2_date' => ['nullable','date'],
            'bank_statement_3_date' => ['nullable','date'],
        ];
    }

    /**
     * add/update by tanmay das 01-09-26
     * Caps an ID proof at 1MB when it is an image, leaving a PDF on the form-wide 2MB rule.
     */
    private function imageSizeRule(): \Closure
    {
        $imageMaxKb = 1024;

        return function (string $attribute, $value, $fail) use ($imageMaxKb) {
            if (!$value instanceof \Illuminate\Http\UploadedFile || !$value->isValid()) {
                return;
            }

            // getMimeType() reads the file's real content, not the client-supplied type.
            if (!str_starts_with((string) $value->getMimeType(), 'image/')) {
                return;
            }

            if ($value->getSize() > $imageMaxKb * 1024) {
                $fail('The image must not be larger than 1MB. Upload a smaller image, or a PDF of up to 2MB.');
            }
        };
    }

    /**
     * add/update by tanmay das 01-09-26
     * The default wording lists the extensions but not the differing size caps, which is the
     * part tenants get wrong; and an image over 2MB trips max:2048 before the closure runs, so
     * "2048 kilobytes" would misstate the 1MB cap that actually applies to it.
     */
    public function messages(): array
    {
        return [
            'id_proof_1.mimes' => 'ID Proof 1 must be a PDF (max 2MB) or a JPG/PNG image (max 1MB).',
            'id_proof_2.mimes' => 'ID Proof 2 must be a PDF (max 2MB) or a JPG/PNG image (max 1MB).',
            'id_proof_1.max'   => 'ID Proof 1 is too large. An image must be 1MB or less; a PDF may be up to 2MB.',
            'id_proof_2.max'   => 'ID Proof 2 is too large. An image must be 1MB or less; a PDF may be up to 2MB.',        ];
    }
}
