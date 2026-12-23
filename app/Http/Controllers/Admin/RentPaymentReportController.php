<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\RentPaymentReport;
use App\Services\RentPaymentReportingService;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/**
 * add/update by tanmay das 22-12-26: admin view of Rent Payment Reports (FrontLobby): list with status filters and
 * overdue highlight, details page, and the admin update (reported / rejected + message) emailed to the landlord.
 */
class RentPaymentReportController extends Controller
{
    public function __construct(private RentPaymentReportingService $service)
    {
    }

    public function index(Request $request)
    {
        $request->validate([
            'q'      => ['nullable', 'string', 'max:100'],
            'filter' => ['nullable', 'in:all,payment_pending,awaiting_admin,overdue,reported,rejected'],
        ]);
        $q = trim((string) $request->input('q', ''));
        $filter = $request->input('filter', 'all');

        $reports = RentPaymentReport::query()
            ->with([
                'application:id,application_id,agreement_id,property_id',
                'landlord:id,name,landlord_id',
                'tenant:id,name,tenant_id',
                'property:id,property_title,property_identifier',
            ])
            ->when($filter === 'overdue', fn ($x) => $x->overdue())
            ->when(in_array($filter, RentPaymentReport::REPORT_STATUSES, true), fn ($x) => $x->where('report_status', $filter))
            ->when($q !== '', function ($x) use ($q) {
                $x->where(function ($y) use ($q) {
                    $y->where('invoice_no', 'like', "%{$q}%")
                      ->orWhere('txn_no', 'like', "%{$q}%")
                      ->orWhere('agreement_id', 'like', "%{$q}%")
                      ->orWhereHas('landlord', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('landlord_id', 'like', "%{$q}%"))
                      ->orWhereHas('tenant', fn ($u) => $u->where('name', 'like', "%{$q}%")->orWhere('tenant_id', 'like', "%{$q}%"));
                });
            })
            ->latest('id')
            ->paginate(25)
            ->withQueryString();

        return view('admin.rent_payment_reports.index', compact('reports', 'q', 'filter'));
    }

    public function show(RentPaymentReport $report)
    {
        $report->loadMissing(['application.property.user', 'application.tenant', 'landlord', 'tenant', 'consent', 'adminUpdater:id,name']);

        // add/update by tanmay das 22-12-26: record months whose grace period ended, then the month history + audit trail
        if ($report->consent && $report->application) {
            \App\Services\RentPaymentScheduleService::autoMarkPaid($report->consent, $report->application);
        }
        $records = \App\Models\RentPaymentRecord::where('application_id', $report->application_id)->orderBy('period')->get();
        $events = \App\Models\RentReportingEvent::where(function ($q) use ($report) {
                $q->where('report_id', $report->id)
                  ->orWhere(fn ($x) => $x->whereNull('report_id')->where('consent_id', $report->consent_id));
            })
            ->orderBy('occurred_at')->orderBy('id')->get();
        $actorIds = $events->pluck('actor_id')->filter()->unique();
        $actors = $actorIds->isEmpty() ? collect() : \App\Models\User::whereIn('id', $actorIds)->pluck('name', 'id');

        return view('admin.rent_payment_reports.show', [
            'report' => $report,
            'badge'  => RentPaymentReport::badgeFor($report),
            'data'   => $report->invoiceData(),
            'records' => $records, // add/update by tanmay das 22-12-26
            'events'  => $events,
            'actors'  => $actors,
        ]);
    }

    public function update(Request $request, RentPaymentReport $report)
    {
        if (!$report->isPaid()) {
            return back()->with('error', 'This report has not been paid yet, so it cannot be updated.');
        }

        $data = $request->validate([
            'report_status' => ['required', Rule::in(RentPaymentReport::ADMIN_UPDATE_STATUSES)],
            'message'       => ['required', 'string', 'max:3000'],
        ]);

        $this->service->adminUpdate($report, $data['report_status'], $data['message'], (int) auth()->id(), $request); // add/update by tanmay das 22-12-26

        return back()->with('success', 'Update saved and emailed to the landlord.');
    }
}
