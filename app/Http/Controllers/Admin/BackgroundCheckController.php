<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\BackgroundCheckCompletedMail;
use App\Models\BackgroundCheckDocument;
use App\Models\BackgroundCheckPayment;
use App\Models\TenantApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Str;

class BackgroundCheckController extends Controller
{
    // add/update by tanmay das 07-07-26
    public function pendingList(Request $request)
    {
        $search = $request->input('q');

        $statusQuery = function (string $status) use ($search) {
            return TenantApplication::with(['tenant', 'property.user'])
                ->where('landlord_background_check_status', $status)
                ->when($search, function ($q) use ($search) {
                    $q->where(function ($q2) use ($search) {
                        $q2->where('application_id', 'like', "%{$search}%")
                            ->orWhereHas('tenant', fn ($t) => $t->where('name', 'like', "%{$search}%"))
                            // add/update by tanmay das 29-08-26: the property is a column on this
                            // list now, so it should be searchable alongside the other columns
                            ->orWhereHas('property', fn ($p) => $p->where('property_title', 'like', "%{$search}%"))
                            ->orWhereHas('property.user', fn ($l) => $l->where('name', 'like', "%{$search}%"));
                    });
                })
                ->latest('id');
        };

        $applications = $statusQuery('pending')
            ->paginate(20, ['*'], 'pending_page')
            ->withQueryString();

        $checkedApplications = $statusQuery('checked')
            ->paginate(20, ['*'], 'checked_page')
            ->withQueryString();

        // add/update by tanmay das 07-07-26
        // Prefer an explicit ?tab= (sent by the search form / tab clicks) over the
        // checked_page heuristic, so filtering from the Checked tab doesn't bounce back to Pending.
        $activeTab = $request->input('tab', $request->filled('checked_page') ? 'checked' : 'pending');
        $activeTab = $activeTab === 'checked' ? 'checked' : 'pending';

        $paymentsByApplication = BackgroundCheckPayment::whereIn(
                'application_id',
                $applications->pluck('id')->merge($checkedApplications->pluck('id'))
            )
            ->latest('id')
            ->get()
            ->unique('application_id')
            ->keyBy('application_id');

        return view('admin.applications.background_pending', compact(
            'applications',
            'checkedApplications',
            'paymentsByApplication',
            'activeTab'
        ));
    }

    // add/update by tanmay das 23-07-26 - polled by the shared header notification popup so it can update without a page reload
    public function latestPendingNotification()
    {
        $latest = TenantApplication::with(['tenant', 'property.user'])
            ->where('landlord_background_check_status', 'pending')
            ->latest('updated_at')
            ->first();

        $count = $latest ? TenantApplication::where('landlord_background_check_status', 'pending')->count() : 0;
        $message = null;

        if ($latest) {
            $message = '<strong>' . e($latest->tenant->name ?? 'Unknown Applicant') . '</strong> — '
                . e($latest->property->property_title ?? 'Unknown Property')
                . ' <span class="text-muted">(landlord: ' . e($latest->property->user->name ?? 'Unknown') . ')</span>';
            if ($count > 1) {
                $message .= ' <span class="text-muted">(+' . ($count - 1) . ' more pending)</span>';
            }
        }

        return response()->json([
            'id'      => $latest->id ?? 0,
            'count'   => $count,
            'message' => $message,
            'time'    => $latest?->updated_at?->diffForHumans(),
        ]);
    }

    public function updateStatus(Request $request, TenantApplication $application)
    {
        // add/update by tanmay das 07-07-26
        $request->validate([
            'status'        => ['required', 'in:pending,checked'],
            'note'          => ['nullable', 'string', 'max:2000'],
            'url'           => ['nullable', 'url', 'max:512'],
            'documents'     => ['nullable', 'array'],
            'documents.*'   => ['file', 'mimes:jpg,jpeg,png,gif,webp,pdf', 'max:10240'], // image/pdf only, 10MB each
        ]);

        $wasChecked = $application->landlord_background_check_status === 'checked';

        // landlord_background_check_status / background_check_note aren't in
        // TenantApplication::$fillable, so they must be set directly rather than
        // via mass assignment (matches Landlord\BackgroundCheckController::backGroundCheckStatusUpdate()).
        $application->landlord_background_check_status = $request->input('status');
        $application->background_check_note = $request->input('note');
        $application->background_check_url = $request->input('url'); // add/update by tanmay das 07-07-26
        $application->save();

        // add/update by tanmay das 07-07-26
        if ($request->hasFile('documents')) {
            $this->storeBackgroundCheckDocuments($request, $application);
        }

        if ($request->input('status') === 'checked' && !$wasChecked) {
            $application->loadMissing(['tenant', 'property.user']);
            $landlord = $application->property?->user;

            if ($landlord?->email) {
                try {
                    Mail::to($landlord->email)->send(
                        new BackgroundCheckCompletedMail(
                            $application,
                            $landlord->name ?? 'Landlord',
                            $application->tenant?->name ?? 'Tenant',
                            $request->input('note')
                        )
                    );
                } catch (\Throwable $e) {
                    Log::error('Background check completed mail failed', [
                        'application_id' => $application->id,
                        'error'          => $e->getMessage(),
                    ]);
                }
            }
        }

        return response()->json(['message' => 'Background check status updated to '.$request->input('status').'.']);
    }

    /**
     * Admin-only view of the "Background Check Completed" summary page (note, reference
     * URL, uploaded documents). Renders the same view as
     * Landlord\BackgroundCheckController::checkedStatus(), but resolves payment by the
     * application's actual landlord rather than auth()->id(), so it works correctly for
     * an admin session. New function/route — does not touch the landlord controller/route.
     */
    // add/update by tanmay das 07-07-26
    public function checkedStatus(TenantApplication $application)
    {
        $application->loadMissing('property');
        $landlordId = optional($application->property)->user_id;

        $latestPayment = BackgroundCheckPayment::where([
            'application_id' => $application->id,
            'landlord_id' => $landlordId,
        ])->latest()->first();

        return view('landlord.background.checked', [
            'application' => $application,
            'latestPayment' => $latestPayment,
            'documents' => $application->backgroundCheckDocuments()->latest()->get(),
        ]);
    }

    // add/update by tanmay das 07-07-26
    private function storeBackgroundCheckDocuments(Request $request, TenantApplication $application): void
    {
        $application->loadMissing('property');

        $landlordId = optional($application->property)->user_id;
        $propertyId = $application->property_id;

        $relativeDir = "upload/background_checks/{$application->id}";
        $dir = public_path($relativeDir);
        if (!is_dir($dir)) {
            mkdir($dir, 0755, true);
        }

        foreach ($request->file('documents') as $file) {
            if (!$file->isValid()) {
                continue;
            }

            $ext = strtolower($file->getClientOriginalExtension());
            $fileType = in_array($ext, ['jpg', 'jpeg', 'png', 'gif', 'webp'], true) ? 'image' : 'pdf';

            $original = pathinfo($file->getClientOriginalName(), PATHINFO_FILENAME);
            $base     = Str::limit(Str::slug($original, '-'), 80, '');
            $filename = now()->format('YmdHis').'_'.Str::random(6).'_'.$base.'.'.$ext;

            $file->move($dir, $filename);

            BackgroundCheckDocument::create([
                'application_id' => $application->id,
                'tenant_id'      => $application->tenant_id,
                'landlord_id'    => $landlordId,
                'property_id'    => $propertyId,
                'file_path'      => $relativeDir.'/'.$filename,
                'original_name'  => $file->getClientOriginalName(),
                'file_type'      => $fileType,
            ]);
        }
    }
}
