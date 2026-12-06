<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Mail\NewComplaintSubmittedMail;
use App\Models\LandlordComplaint;
use App\Models\TenantApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class LandlordComplaintController extends Controller
{
    private function ensureEligible(TenantApplication $app): void
    {
        abort_if($app->tenant_id !== auth()->id(), 403);
        abort_if(strtolower((string) $app->status) !== 'approved', 403);

        abort_if(empty($app->final_move_on_date), 403);
        abort_unless(\App\Support\Settings::feedbackOpen($app->final_move_on_date), 403,
            'Allowed only ' . \App\Support\Settings::feedbackWaitMonths() . ' month(s) after the final move-in date.');
        // add/update by tanmay das 19-10-26: waiting period from admin/settings
    }

    private function ensurePublicDir(string $relative): string
    {
        $dir = public_path(trim($relative, '/'));
        if (!is_dir($dir)) mkdir($dir, 0755, true);
        return $dir;
    }

    private function buildPublicUploadName(\Illuminate\Http\UploadedFile $file): array
    {
        $original = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $ext      = strtolower($file->getClientOriginalExtension());
        $base     = Str::limit(Str::slug($original, '-'), 80, '');
        $stamp    = now()->format('YmdHis');
        $rand     = Str::random(6);
        $filename = "tenant_landlord_complaint_{$stamp}_{$base}_{$rand}.{$ext}";
        return [$filename, $ext];
    }

    /** Parse ADMIN_EMAILS from .env into a clean array of emails. */
    private function adminEmails(): array
    {
        // add/update by tanmay das 19-10-26: admin/settings -> Admins & Notifications first, .env as the fallback.
        // env() alone returns null once the server has run config:cache.
        $raw = \App\Support\Settings::get('ADMIN_EMAILS') ?: env('ADMIN_EMAILS', '');
        if (!$raw) return [];
        $parts = preg_split('/[,\s;]+/', $raw, -1, PREG_SPLIT_NO_EMPTY);
        return collect($parts)
            ->map(fn($e) => trim($e))
            ->filter(fn($e) => filter_var($e, FILTER_VALIDATE_EMAIL))
            ->unique()
            ->values()
            ->all();
    }

    public function create(TenantApplication $app)
    {
        $this->ensureEligible($app);

        $existing = LandlordComplaint::where('tenant_id', auth()->id())
            ->where('tenant_application_id', $app->id)->first();

        if ($existing) {
            return redirect()->route('tenant.complaints.show', $existing->id)
                ->with('info','You have already submitted a complaint for this application.');
        }

        $tenant        = $app->tenant;
        $landlord      = optional($app->property)->user;
        $property      = $app->property;
        $complaintDate = now()->toDateString();

        // Optional docs map (kept as in your original)
        $files = [
            'Agreement'         => $app->legal_agreement_file,
            'ID Proof 1'        => $app->id_proof_1,
            'ID Proof 2'        => $app->id_proof_2,
            'Pay Slip 1'        => $app->pay_slip_1,
            'Pay Slip 2'        => $app->pay_slip_2,
            'Pay Slip 3'        => $app->pay_slip_3,
            'Credit Report'     => $app->credit_report,
            'Bank Statement 1'  => $app->bank_statement_1,
            'Bank Statement 2'  => $app->bank_statement_2,
            'Bank Statement 3'  => $app->bank_statement_3,
        ];

        return view('tenant.landlords.complaints.create',
            compact('app','tenant','landlord','property','complaintDate','files'));
    }

    public function store(Request $request, TenantApplication $app)
    {
        $this->ensureEligible($app);

        // add/update by tanmay das 19-10-26: posted from the "File Complaint" popup on the property page's Landlord
        // tab -- every outcome returns there; errors come back in the "complaintLandlord" bag and reopen the popup
        $fromPopup = $request->input('from') === 'property';
        $backToProperty = fn () => redirect()->to(route('tenant.properties.show', $app->property_id) . '#landlord');

        $rules = [
            'document' => 'required|file|max:10240|mimes:pdf',
            'remark'   => 'nullable|string|max:2000',
        ];
        $messages = [
            'document.required' => 'Please attach the supporting document (PDF).',
            'document.mimes'    => 'The supporting document must be a PDF.',
            'document.max'      => 'The supporting document must be 10 MB or smaller.',
        ];

        $exists = LandlordComplaint::where('tenant_id', auth()->id())
            ->where('tenant_application_id', $app->id)->exists();
        if ($exists && $fromPopup) {
            return $backToProperty()->with('error', 'You have already filed a complaint for this rental.');
        }

        if ($fromPopup) {
            $validator = \Illuminate\Support\Facades\Validator::make($request->all(), $rules, $messages);
            if ($validator->fails()) {
                return $backToProperty()->withErrors($validator, 'complaintLandlord')->withInput($request->except('document'));
            }
            $data = $validator->validated();
        } else {
            $data = $request->validate($rules, $messages);
        }

        if ($exists) {
            $comp = LandlordComplaint::where('tenant_id', auth()->id())
                ->where('tenant_application_id', $app->id)->first();
            return redirect()->route('tenant.complaints.show', $comp->id)
                ->with('info','You have already submitted a complaint.');
        }

        $file = $request->file('document');
        if (!$file->isValid()) {
            return back()->withErrors(['document' => 'Upload failed: '.$file->getErrorMessage()])->withInput();
        }

        $relativeDir = 'upload/tenant_landlord_complaints';
        $this->ensurePublicDir($relativeDir);
        [$filename] = $this->buildPublicUploadName($file);
        $file->move(public_path($relativeDir), $filename);
        $relativePath = $relativeDir.'/'.$filename;

        $complaint = LandlordComplaint::create([
            'tenant_id'             => auth()->id(),
            'landlord_id'           => optional($app->property)->user_id,
            'property_id'           => $app->property_id,
            'tenant_application_id' => $app->id,
            'document_path'         => $relativePath,
            'remark'                => $data['remark'] ?? null,
            'complaint_date'        => now()->toDateString(),
            'status'                => 'pending',
        ]);

        // Notify all admins (synchronously)
        $admins = $this->adminEmails();
        if (!empty($admins)) {
            // add/update by tanmay das 19-10-26: a mail failure no longer 500s after the complaint is saved
            try {
                Mail::to($admins)->send(new NewComplaintSubmittedMail('Against Landlord/Property', $complaint));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Landlord complaint admin email failed', ['complaint_id' => $complaint->id, 'error' => $e->getMessage()]);
            }
        }

        if ($fromPopup) {
            return $backToProperty()->with('success', 'Complaint submitted. It stays Pending until an admin reviews it.');
        }

        return redirect()->route('tenant.property_applications.index')
            ->with('success','Complaint submitted.');
    }

    public function show(LandlordComplaint $complaint)
    {
        abort_if($complaint->tenant_id !== auth()->id(), 403);

        $app      = $complaint->application;
        $tenant   = $complaint->tenant;
        $landlord = $complaint->landlord;
        $property = $complaint->property;

        return view('tenant.landlords.complaints.show',
            compact('complaint','app','tenant','landlord','property'));
    }
}
