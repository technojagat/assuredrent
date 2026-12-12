<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Province;
use App\Models\RequiredDocument;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

// add/update by tanmay das 01-08-26: admin CRUD for the "Required Documents" checklists
// shown to landlords before creating a property and to tenants before applying to one.
class RequiredDocumentController extends Controller
{
    public function index()
    {
        $landlordDocs = RequiredDocument::forContext(RequiredDocument::CONTEXT_LANDLORD_PROPERTY)->ordered()->get();
        $tenantDocs = RequiredDocument::forContext(RequiredDocument::CONTEXT_TENANT_APPLICATION)->ordered()->get();
        // add/update by tanmay das 01-08-26
        $tenantConsents = RequiredDocument::forContext(RequiredDocument::CONTEXT_TENANT_CONSENT)->ordered()->get();
        // add/update by tanmay das 03-08-26
        $backgroundCheckDocs = RequiredDocument::forContext(RequiredDocument::CONTEXT_LANDLORD_BACKGROUND_CHECK)->ordered()->get();
        $incomeVerificationDocs = RequiredDocument::forContext(RequiredDocument::CONTEXT_LANDLORD_INCOME_VERIFICATION)->ordered()->get();
        $kycDocs = RequiredDocument::forContext(RequiredDocument::CONTEXT_TENANT_KYC_VERIFICATION)->ordered()->get();
        $landlordKycDocs = RequiredDocument::forContext(RequiredDocument::CONTEXT_LANDLORD_KYC_VERIFICATION)->ordered()->get(); // add/update by tanmay das 30-11-26
        $criminalCheckDocs = RequiredDocument::forContext(RequiredDocument::CONTEXT_LANDLORD_CRIMINAL_RECORD_CHECK)->ordered()->get(); // add/update by tanmay das 11-12-26
        // add/update by tanmay das 29-09-26
        $contactRequestDocs = RequiredDocument::forContext(RequiredDocument::CONTEXT_LANDLORD_CONTACT_REQUEST)->ordered()->get();
        $inspectionConsentDocs = RequiredDocument::forContext(RequiredDocument::CONTEXT_TENANT_INSPECTION_REPORT)->ordered()->get(); // add/update by tanmay das 06-10-26

        // add/update by tanmay das 17-08-26: "Leasing Forms" tab -- one blank form template per
        // province, uploaded via Admin\ProvinceLeaseFormController.
        $provinces = Province::orderBy('name')->get();

        return view('admin.required_documents.index', compact('landlordDocs', 'tenantDocs', 'tenantConsents', 'backgroundCheckDocs', 'incomeVerificationDocs', 'kycDocs', 'landlordKycDocs', 'provinces', 'contactRequestDocs', 'inspectionConsentDocs', 'criminalCheckDocs'));
    }

    public function create()
    {
        return view('admin.required_documents.create');
    }

    public function store(Request $request)
    {
        $data = $request->validate([
            'context' => ['required', 'in:'.implode(',', $this->contexts())],
            'label' => ['required', 'string', 'max:500'], // add/update by tanmay das 06-10-26: column widened to 500
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $nextOrder = (int) RequiredDocument::forContext($data['context'])->max('sort_order') + 1;

        RequiredDocument::create([
            'context' => $data['context'],
            'label' => $data['label'],
            'description' => $data['description'] ?? null,
            'sort_order' => $nextOrder,
            'is_active' => $request->boolean('is_active', true),
        ]);

        return redirect()->route('admin.required-documents.index')->with('success', 'Checklist item added.');
    }

    public function edit(RequiredDocument $requiredDocument)
    {
        return view('admin.required_documents.edit', ['requiredDocument' => $requiredDocument]);
    }

    public function update(Request $request, RequiredDocument $requiredDocument)
    {
        $data = $request->validate([
            'label' => ['required', 'string', 'max:500'], // add/update by tanmay das 06-10-26: column widened to 500
            'description' => ['nullable', 'string', 'max:1000'],
            'is_active' => ['nullable', 'boolean'],
        ]);

        $requiredDocument->update([
            'label' => $data['label'],
            'description' => $data['description'] ?? null,
            'is_active' => $request->boolean('is_active'),
        ]);

        return redirect()->route('admin.required-documents.index')->with('success', 'Checklist item updated.');
    }

    private function contexts(): array
    {
        return [
            RequiredDocument::CONTEXT_LANDLORD_PROPERTY,
            RequiredDocument::CONTEXT_TENANT_APPLICATION,
            RequiredDocument::CONTEXT_TENANT_CONSENT,
            RequiredDocument::CONTEXT_LANDLORD_BACKGROUND_CHECK,
            RequiredDocument::CONTEXT_LANDLORD_INCOME_VERIFICATION,
            RequiredDocument::CONTEXT_TENANT_KYC_VERIFICATION,
            RequiredDocument::CONTEXT_LANDLORD_KYC_VERIFICATION, // add/update by tanmay das 30-11-26
            RequiredDocument::CONTEXT_LANDLORD_CONTACT_REQUEST, // add/update by tanmay das 29-09-26
            RequiredDocument::CONTEXT_TENANT_INSPECTION_REPORT, // add/update by tanmay das 06-10-26
            RequiredDocument::CONTEXT_LANDLORD_CRIMINAL_RECORD_CHECK, // add/update by tanmay das 11-12-26
        ];
    }

    public function destroy(RequiredDocument $requiredDocument)
    {
        $requiredDocument->delete();

        return response()->json(['success' => true, 'message' => 'Checklist item deleted.']);
    }

    /**
     * Drag-sort within a single context tab. Existing acknowledgment rows are
     * unaffected -- they hold a copied label, not a live reference to sort order.
     */
    public function reorder(Request $request)
    {
        $ids = $request->input('order', []);
        if (! is_array($ids) || empty($ids)) {
            return response()->json(['ok' => false, 'message' => 'Invalid order payload.'], 422);
        }

        DB::transaction(function () use ($ids) {
            foreach ($ids as $index => $id) {
                RequiredDocument::where('id', $id)->update(['sort_order' => $index + 1]);
            }
        });

        return response()->json(['ok' => true]);
    }
}
