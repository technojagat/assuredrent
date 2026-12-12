<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\CriminalRecordCheck;
use App\Services\Credibled\CredibledException;
use App\Services\CriminalRecordCheckService;
use Illuminate\Http\Request;

/**
 * add/update by tanmay das 11-12-26: admin view of Canadian Criminal Record Checks (Credibled): paid checks list,
 * detail (also used as the "All Transactions" detail page), status refresh and retry when Credibled failed.
 */
class CriminalRecordCheckController extends Controller
{
    public function __construct(private CriminalRecordCheckService $service)
    {
    }

    public function index(Request $request)
    {
        $request->validate([
            'q'      => ['nullable', 'string', 'max:100'],
            'filter' => ['nullable', 'in:all,pending,open,complete,failed'],
            // add/update by tanmay das 11-12-26: level filter (dashboard Basic / Enhanced cards link here)
            'level'  => ['nullable', 'in:' . implode(',', CriminalRecordCheck::LEVELS)],
        ]);
        $q = trim((string) $request->input('q', ''));
        $filter = $request->input('filter', 'all');
        $level = $request->input('level');

        $checks = CriminalRecordCheck::paid()
            ->with(['application:id,application_id,property_id', 'landlord:id,name,landlord_id', 'tenant:id,name,tenant_id', 'property:id,property_title,property_identifier'])
            ->when($filter === 'pending', fn ($x) => $x->pendingForAdmin())
            ->when($level, fn ($x) => $x->where('level', $level))
            ->when($filter === 'open', fn ($x) => $x->whereNotNull('credibled_check_uuid')->where(fn ($y) => $y->whereNull('credibled_status')->orWhereNotIn('credibled_status', ['Complete', 'Cancelled'])))
            ->when($filter === 'complete', fn ($x) => $x->where('credibled_status', 'Complete'))
            ->when($filter === 'failed', fn ($x) => $x->whereNull('credibled_check_uuid'))
            ->when($q !== '', function ($x) use ($q) {
                $x->where(function ($y) use ($q) {
                    $y->where('invoice_no', 'like', "%{$q}%")
                      ->orWhere('txn_no', 'like', "%{$q}%")
                      ->orWhere('credibled_check_uuid', 'like', "%{$q}%");
                });
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.criminal_record_checks.index', compact('checks', 'q', 'filter', 'level'));
    }

    public function show(CriminalRecordCheck $check)
    {
        return $this->detail($check);
    }

    /** Same page, reached from Billing & Payments -> All Transactions. */
    public function paymentShow(CriminalRecordCheck $check)
    {
        return $this->detail($check);
    }

    public function refresh(CriminalRecordCheck $check)
    {
        return $this->service->refreshStatus($check)
            ? back()->with('success', 'Status refreshed from Credibled.')
            : back()->with('error', 'Could not refresh the status (no Credibled check yet, or the API call failed -- see the log).');
    }

    /** add/update by tanmay das 12-12-26: download the finished Credibled report (same proxy as the landlord's). */
    public function pdf(CriminalRecordCheck $check)
    {
        abort_unless($check->credibled_check_uuid && $check->isComplete(), 404);

        try {
            $body = $this->service->reportPdf($check);
        } catch (CredibledException $e) {
            return back()->with('error', 'Could not download the report from Credibled: ' . $e->getMessage());
        }
        if ($body === null) {
            return back()->with('error', 'Credibled did not return a PDF report for this check yet.');
        }

        $check->loadMissing('application:id,application_id');
        $ref = $check->application?->application_id ?: $check->invoice_no ?: $check->id;

        return CriminalRecordCheckService::pdfDownload($body, 'criminal-record-check-' . $ref . '.pdf');
    }

    public function retry(CriminalRecordCheck $check)
    {
        if (!$check->isPaid() || $check->credibled_check_uuid) {
            return back()->with('error', 'Only a paid check that has not reached Credibled can be retried.');
        }

        return $this->service->retrySubmission($check)
            ? back()->with('success', 'The check was created at Credibled and the tenant has been emailed.')
            : back()->with('error', 'Credibled still refused the request: ' . $check->fresh()->credibled_error);
    }

    private function detail(CriminalRecordCheck $check)
    {
        $check->loadMissing(['application.property.user', 'application.tenant', 'landlord', 'tenant']);

        return view('admin.criminal_record_checks.show', [
            'check' => $check,
            'badge' => CriminalRecordCheck::badgeFor($check),
            'data'  => $check->invoiceData(),
        ]);
    }
}
