<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Mail\BackgroundCheckCompletedMail;
use App\Models\BackgroundCheckPayment;
use App\Models\TenantApplication;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class BackgroundCheckController extends Controller
{
    public function pendingList(Request $request)
    {
        $applications = TenantApplication::with(['tenant', 'property.user'])
            ->where('landlord_background_check_status', 'pending')
            ->when($request->filled('q'), function ($q) use ($request) {
                $search = $request->input('q');
                $q->where(function ($q2) use ($search) {
                    $q2->where('application_id', 'like', "%{$search}%")
                        ->orWhereHas('tenant', fn ($t) => $t->where('name', 'like', "%{$search}%"))
                        ->orWhereHas('property.user', fn ($l) => $l->where('name', 'like', "%{$search}%"));
                });
            })
            ->latest('id')
            ->paginate(20)
            ->withQueryString();

        $paymentsByApplication = BackgroundCheckPayment::whereIn(
                'application_id',
                $applications->pluck('id')
            )
            ->latest('id')
            ->get()
            ->unique('application_id')
            ->keyBy('application_id');

        return view('admin.applications.background_pending', compact('applications', 'paymentsByApplication'));
    }

    public function updateStatus(Request $request, TenantApplication $application)
    {
        $request->validate([
            'status' => ['required', 'in:pending,checked'],
            'note'   => ['nullable', 'string', 'max:2000'],
        ]);

        $wasChecked = $application->landlord_background_check_status === 'checked';

        // landlord_background_check_status / background_check_note aren't in
        // TenantApplication::$fillable, so they must be set directly rather than
        // via mass assignment (matches Landlord\BackgroundCheckController::backGroundCheckStatusUpdate()).
        $application->landlord_background_check_status = $request->input('status');
        $application->background_check_note = $request->input('note');
        $application->save();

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
}
