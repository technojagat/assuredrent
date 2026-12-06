<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Mail\NewComplaintSubmittedMail;
use App\Models\TenantApplication;
use App\Models\TenantComplaint;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class TenantComplaintController extends Controller
{
    public function index($tenantId)
    {
        $tenant = \App\Models\User::findOrFail($tenantId);

        $complaints = \App\Models\TenantComplaint::with(['application.property', 'landlord'])
            ->where('tenant_id', $tenantId)
            ->where('status', 'approved') // note: stored as lowercase to match existing code
            ->latest()
            ->paginate(10);

        return view('landlord.tenants.complaints.index', compact('tenant', 'complaints'));
    }

    private function ensureOwnership(TenantApplication $app): void
    {
        // add/update by tanmay das 19-10-26: int compare -- the calls below were commented out, which let any
        // landlord file (and read) a complaint on any tenant application, including other landlords' properties
        if ((int) $app->property?->user_id !== (int) auth()->id()) {
            abort(403, 'Unauthorized access to this application.');
        }
    }

    private function ensureEligible(TenantApplication $app): void
    {
        $ok = $app->status === 'Approved'
            && $app->final_move_on_date
            && \App\Support\Settings::feedbackOpen($app->final_move_on_date); // add/update by tanmay das 19-10-26: waiting period from admin/settings

        abort_unless($ok, 403, 'Action allowed only ' . \App\Support\Settings::feedbackWaitMonths() . ' month(s) after the final move-in date.');
    }

    private function ensurePublicDir(string $relative): string
    {
        $dir = public_path(trim($relative, '/'));
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }
        return $dir;
    }

    /** Build a safe, unique name (mirrors your PropertyController pattern). */
    private function buildPublicUploadName(\Illuminate\Http\UploadedFile $file): array
    {
        $original = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
        $ext      = strtolower($file->getClientOriginalExtension());
        $base     = Str::limit(Str::slug($original, '-'), 80, '');
        $stamp    = now()->format('YmdHis');
        $rand     = Str::random(6);
        $filename = "complaint_doc_{$stamp}_{$base}_{$rand}.{$ext}";
        return [$filename, $ext];
    }

    /** Parse ADMIN_EMAILS into a clean array of emails. */
    private function adminEmails(): array
    {
        // add/update by tanmay das 19-10-26: admin/settings -> Admins & Notifications first, .env as the fallback.
        // env() alone returns null once the server has run config:cache, so admins silently got no email.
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
        $this->ensureOwnership($app); // add/update by tanmay das 19-10-26: re-enabled
        $this->ensureEligible($app);

        // prevent duplicates
        if ($app->tenantComplaint) {
            return redirect()->route('landlord.tenants.complaints.show', $app);
        }

        $tenant        = $app->tenant;
        $property      = $app->property;
        $complaintDate = now()->toDateString();

        return view('landlord.tenants.complaints.create', compact('app','tenant','property','complaintDate'));
    }

    public function store(Request $request, TenantApplication $app)
    {
        $this->ensureOwnership($app); // add/update by tanmay das 19-10-26: re-enabled
        $this->ensureEligible($app);

        // add/update by tanmay das 19-10-26: posted from the "File Complaint" popup on landlord/applications/{id} --
        // every outcome returns to that page's Tenant Profile tab instead of the old pages
        $fromPopup = $request->input('from') === 'application';
        $backToApp = fn () => redirect()->route('landlord.applications.show', [$app, 'tab' => 'tenant-profile']);

        if ($app->tenantComplaint) {
            return $fromPopup
                ? $backToApp()->with('error', 'You have already filed a complaint for this tenant.')
                : redirect()->route('landlord.tenants.complaints.show', $app)
                    ->with('info', 'You already launched a complaint for this tenant.');
        }

        $rules = [
            'document' => ['required','file','mimes:pdf','max:10240'], // 10MB
            'remark'   => ['nullable','string', function($attr,$val,$fail){
                if ($val && str_word_count(strip_tags($val)) > 2000) {
                    $fail('Remark must be within 2000 words.');
                }
            }],
        ];
        $messages = [
            'document.required' => 'Please attach the supporting document (PDF).',
            'document.mimes'    => 'The supporting document must be a PDF.',
            'document.max'      => 'The supporting document must be 10 MB or smaller.',
        ];
        if ($fromPopup) {
            // named bag so the popup (not the page's other forms) shows the errors and reopens
            $validator = \Illuminate\Support\Facades\Validator::make($request->all(), $rules, $messages);
            if ($validator->fails()) {
                return $backToApp()->withErrors($validator, 'complaintTenant')->withInput($request->except('document'));
            }
        } else {
            $request->validate($rules, $messages);
        }

        // save to public/
        $uploadRelative = "upload/complaints/landlord_{$app->property->user_id}/tenant_{$app->tenant_id}";
        $targetDir = $this->ensurePublicDir($uploadRelative);

        $file = $request->file('document');
        if (!$file->isValid()) {
            return back()->withErrors(['document' => 'Upload failed: '.$file->getErrorMessage()])->withInput();
        }

        [$filename] = $this->buildPublicUploadName($file);
        $file->move($targetDir, $filename);
        $relativePath = trim($uploadRelative.'/'.$filename, '/');

        $complaint = TenantComplaint::create([
            'tenant_id'             => $app->tenant_id,
            'landlord_id'           => $app->property->user_id,
            'property_id'           => $app->property_id,
            'tenant_application_id' => $app->id,
            'document_path'         => $relativePath,
            'remark'                => $request->input('remark'),
            'complaint_date'        => now()->toDateString(),
            'status'                => 'pending',
        ]);

        // Notify all admins (synchronously)
        // add/update by tanmay das 19-10-26: a mail failure no longer 500s after the complaint is already saved
        $admins = $this->adminEmails();
        if (!empty($admins)) {
            try {
                Mail::to($admins)->send(new NewComplaintSubmittedMail('Against Tenant', $complaint));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Tenant complaint admin email failed', ['complaint_id' => $complaint->id, 'error' => $e->getMessage()]);
            }
        }

        if ($fromPopup) {
            return $backToApp()->with('success', 'Complaint submitted. It stays Pending until an admin reviews it.');
        }

        return redirect()
            // ->route('landlord.tenants.complaints.show', $app)
            ->route('landlord.properties.applications.index', $app->property_id)
            ->with('success', 'Complaint submitted. Status set to Pending until Admin review.');
    }

    public function show(TenantApplication $app)
    {
        $this->ensureOwnership($app); // add/update by tanmay das 19-10-26: re-enabled

        $complaint = $app->tenantComplaint;
        abort_if(!$complaint, 404);

        $tenant   = $app->tenant;
        $property = $app->property;

        return view('landlord.tenants.complaints.show', compact('app','tenant','property','complaint'));
    }
}
