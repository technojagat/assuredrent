<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;
use Illuminate\Validation\ValidationException;

// add/update by tanmay das 01-08-26
class RequiredDocument extends Model
{
    public const CONTEXT_LANDLORD_PROPERTY = 'landlord_property';
    public const CONTEXT_TENANT_APPLICATION = 'tenant_application';
    // add/update by tanmay das 01-08-26: inline consent checkboxes (credit/background
    // check consent, income verification consent) on the tenant apply form -- same
    // admin-editable-list mechanism as the other two contexts, just rendered inline
    // instead of inside the Required Documents modal.
    public const CONTEXT_TENANT_CONSENT = 'tenant_application_consent';
    // add/update by tanmay das 03-08-26: acknowledgement gate shown to the landlord before
    // they can open the tenant background-check flow (search/pay/etc.) for a given
    // application. Same admin-editable-list mechanism, snapshotted per TenantApplication.
    public const CONTEXT_LANDLORD_BACKGROUND_CHECK = 'landlord_background_check';
    // add/update by tanmay das 03-08-26: same acknowledgement gate, shown on the landlord
    // dashboard before requesting tenant income verification for an application.
    public const CONTEXT_LANDLORD_INCOME_VERIFICATION = 'landlord_income_verification';
    // add/update by tanmay das 03-08-26: acknowledgement gate shown to the tenant before
    // starting/retrying Didit KYC verification (per tenant profile).
    public const CONTEXT_TENANT_KYC_VERIFICATION = 'tenant_kyc_verification';
    // add/update by tanmay das 29-09-26: consent the landlord accepts before sending
    // "Request for Contact info" for an application (landlord applicants page).
    public const CONTEXT_LANDLORD_CONTACT_REQUEST = 'landlord_contact_request';
    // add/update by tanmay das 06-10-26: consent the tenant ticks before uploading the move-in
    // inspection report (tenant application -> Agreement tab).
    public const CONTEXT_TENANT_INSPECTION_REPORT = 'tenant_inspection_report';
    // add/update by tanmay das 30-11-26: acknowledgement gate shown to the landlord before
    // starting/retrying Didit KYC verification (per landlord profile).
    public const CONTEXT_LANDLORD_KYC_VERIFICATION = 'landlord_kyc_verification';
    // add/update by tanmay das 11-12-26: consent the landlord accepts before paying for a Canadian Criminal Record
    // Check (Credibled) on the applicants page; recorded once per application.
    public const CONTEXT_LANDLORD_CRIMINAL_RECORD_CHECK = 'landlord_criminal_record_check';

    protected $fillable = [
        'context',
        'label',
        'description',
        'sort_order',
        'is_active',
    ];

    protected $casts = [
        'is_active' => 'boolean',
        'sort_order' => 'integer',
    ];

    public function scopeForContext($query, string $context)
    {
        return $query->where('context', $context);
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function scopeOrdered($query)
    {
        return $query->orderBy('sort_order')->orderBy('id');
    }

    /**
     * Re-validates a checklist/consent acknowledgment server-side -- the client-side
     * gating (checkboxes in partials.required-documents-modal, or the plain inline
     * checkboxes used for tenant consent) is what a user sees, but this is what
     * actually stops a request that skipped it. Shared by Landlord\PropertyController
     * and Tenant\PropertyApplyController rather than duplicated in each. Returns the
     * active items so the caller can persist the acknowledgment snapshot after the
     * record is created.
     *
     * $inputName defaults to the modal's JSON-encoded hidden input; pass a different
     * name for plain `name="x[]"` checkboxes submitted natively as an array (as used
     * by the inline tenant consent checkboxes, which live inside the <form> itself and
     * don't need the modal's outside-the-form `form="..."` + JSON-string workaround).
     * add/update by tanmay das 01-08-26
     */
    public static function ensureAcknowledged(Request $request, string $context, string $inputName = 'acknowledged_document_ids')
    {
        $active = static::forContext($context)->active()->get();

        if ($active->isEmpty()) {
            return $active;
        }

        $raw = $request->input($inputName, []);
        if (is_string($raw)) {
            $raw = json_decode($raw, true) ?: [];
        }
        $acknowledgedIds = collect($raw)->map(fn ($id) => (int) $id);

        if ($active->pluck('id')->diff($acknowledgedIds)->isNotEmpty()) {
            throw ValidationException::withMessages([
                $inputName => 'Please check off every item before submitting.',
            ]);
        }

        return $active;
    }

    /**
     * Writes the immutable acknowledgment snapshot onto whichever record (Property,
     * TenantApplication) the checklist/consent was shown for. `context` is copied too
     * (not just `label`) so admin can still tell a "required document" acknowledgment
     * apart from a "consent" one even after the source RequiredDocument is deleted and
     * required_document_id nulls out.
     *
     * add/update by tanmay das 03-08-26: returns the created rows so callers that need a
     * direct reference (e.g. BackgroundCheckController stamping the id onto
     * tenant_applications.background_check_acknowledgment_id for admin reporting) don't
     * have to re-query.
     */
    public static function persistAcknowledgments($acknowledgable, iterable $activeDocs)
    {
        $created = collect();

        foreach ($activeDocs as $doc) {
            $created->push($acknowledgable->requiredDocumentAcknowledgments()->create([
                'required_document_id' => $doc->id,
                'context' => $doc->context,
                'label' => $doc->label,
                'description' => $doc->description,
                'acknowledged_at' => now(),
            ]));
        }

        return $created;
    }

    /**
     * True when $acknowledgable still needs to accept this context's checklist -- i.e.
     * admin has configured active items for it and no acknowledgment snapshot exists yet.
     * If admin hasn't configured anything, there's nothing to gate on (mirrors
     * ensureAcknowledged()'s "empty active list = nothing to block" behavior).
     * add/update by tanmay das 03-08-26
     */
    public static function needsAcknowledgment($acknowledgable, string $context): bool
    {
        if (! static::forContext($context)->active()->exists()) {
            return false;
        }

        return ! $acknowledgable->requiredDocumentAcknowledgments()->where('context', $context)->exists();
    }
}
