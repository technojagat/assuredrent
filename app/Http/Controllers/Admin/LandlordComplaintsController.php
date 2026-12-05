<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\LandlordComplaint;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;
use App\Mail\ComplaintStatusUpdatedMail;

class LandlordComplaintsController extends Controller
{
    public function index(Request $request)
    {
        // add/update by tanmay das 19-10-26: Pending / Approved / Rejected tabs (was a dropdown with "All") -- same as
        // Admin\TenantComplaintsController. The param stays "status" (dashboard card links ?status=pending);
        // anything else -> Pending. Stored 'pending' vs 'Approved'/'Rejected': MySQL compares case-insensitively.
        $tabs = ['pending', 'approved', 'rejected'];
        $tab = in_array(strtolower((string) $request->input('status')), $tabs, true) ? strtolower($request->input('status')) : 'pending';

        $counts = LandlordComplaint::query()
            ->selectRaw('LOWER(status) as s, COUNT(*) as c')->groupBy('s')->pluck('c', 's');
        $counts = collect($tabs)->mapWithKeys(fn ($t) => [$t => (int) ($counts[$t] ?? 0)])->all();

        $complaints = LandlordComplaint::with(['tenant','landlord','property','application'])
            ->where('status', $tab)
            ->latest('complaint_date')
            ->paginate(20)
            ->withQueryString();

        // add/update by tanmay das 19-10-26: ?open=<id> opens that complaint's popup (old detail URLs redirect here).
        // It is loaded separately when it isn't on this page of the tab, so the popup always exists.
        $openComplaint = null;
        if (ctype_digit((string) $request->input('open')) && !$complaints->getCollection()->contains('id', (int) $request->input('open'))) {
            $openComplaint = LandlordComplaint::with(['tenant','landlord','property','application'])->find((int) $request->input('open'));
        }

        return view('admin.complaints.landlord.index', compact('complaints', 'tab', 'counts', 'openComplaint'));
    }

    public function show(LandlordComplaint $complaint)
    {
        // add/update by tanmay das 19-10-26: details are a popup on the list now. Old links (e.g. the admin's
        // "new complaint" email) land on the complaint's own tab with its popup open.
        return redirect()->route('admin.complaints.landlord.index', [
            'status' => strtolower((string) ($complaint->status ?: 'pending')),
            'open'   => $complaint->id,
        ]);
    }

    public function approve(Request $request, LandlordComplaint $complaint)
    {
        $complaint->update([
            'status' => 'Approved',
            'reject_reason' => null,
        ]);

        // ✅ Complainant is the TENANT (they filed against landlord/property)
        if ($complaint->tenant && $complaint->tenant->email) {
            // add/update by tanmay das 19-10-26: a mail failure no longer 500s after the decision is saved
            try {
                Mail::to($complaint->tenant->email)
                    ->send(new ComplaintStatusUpdatedMail('tenant', 'Approved', $complaint));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Complaint status email failed', ['complaint_id' => $complaint->id, 'error' => $e->getMessage()]);
            }
        }

        return $this->backToList($request)->with('success','Complaint approved successfully.');
    }

    public function reject(Request $request, LandlordComplaint $complaint)
    {
        $data = $request->validate([
            'reject_reason' => ['nullable','string','max:2000'],
        ]);

        $complaint->update([
            'status' => 'Rejected',
            'reject_reason' => $data['reject_reason'] ?? null,
        ]);

        // ✅ Complainant is the TENANT (they filed against landlord/property)
        if ($complaint->tenant && $complaint->tenant->email) {
            // add/update by tanmay das 19-10-26: a mail failure no longer 500s after the decision is saved
            try {
                Mail::to($complaint->tenant->email)
                    ->send(new ComplaintStatusUpdatedMail('tenant', 'Rejected', $complaint, $data['reject_reason'] ?? ''));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Complaint status email failed', ['complaint_id' => $complaint->id, 'error' => $e->getMessage()]);
            }
        }

        return $this->backToList($request)->with('success','Complaint rejected and complainant notified.');
    }

    /**
     * add/update by tanmay das 19-10-26: after Approve / Reject (sent from the popup), back to the list tab the admin
     * was on -- never back() to a URL carrying ?open=, which would reopen the popup just decided.
     */
    private function backToList(Request $request)
    {
        $tab = strtolower((string) $request->input('return_tab'));

        return redirect()->route('admin.complaints.landlord.index',
            in_array($tab, ['approved', 'rejected'], true) ? ['status' => $tab] : []);
    }
}
