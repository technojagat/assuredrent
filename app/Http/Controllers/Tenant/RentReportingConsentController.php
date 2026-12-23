<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\RentReportingConsent;
use App\Services\RentPaymentReportingService;
use Illuminate\Http\Request;

/**
 * add/update by tanmay das 22-12-26: tenant answers the Rent Payment Reporting consent request. Reached from the
 * tokenised email link; the logged-in tenant must own the application, and the agreement number must exist.
 */
class RentReportingConsentController extends Controller
{
    public function __construct(private RentPaymentReportingService $service)
    {
    }

    public function show(Request $request, string $token)
    {
        $consent = $this->findForTenant($token);
        $consent->loadMissing(['application.property.user', 'application.tenant']);

        // add/update by tanmay das 22-12-26: page view logged while pending (at most once per 10 minutes)
        if ($consent->isPending() && !\App\Models\RentReportingEvent::where('consent_id', $consent->id)
                ->where('action', 'consent_viewed')->where('occurred_at', '>=', now()->subMinutes(10))->exists()) {
            \App\Models\RentReportingEvent::log('consent_viewed', [
                'application_id' => $consent->application_id, 'consent_id' => $consent->id,
            ], \App\Models\RentReportingEvent::ACTOR_TENANT, (int) auth()->id(), $request,
                \App\Services\RentPaymentScheduleService::timezoneFor($consent->application));
        }

        return view('tenant.rent_reporting.consent', [
            'consent'     => $consent,
            'application' => $consent->application,
            'landlord'    => $consent->application?->property?->user ?? $consent->landlord,
            'token'       => $token,
        ]);
    }

    public function respond(Request $request, string $token)
    {
        $consent = $this->findForTenant($token);

        $data = $request->validate([
            'decision' => ['required', 'in:approve,decline'],
            // the authorization box is needed only to approve
            'confirm'  => ['accepted_if:decision,approve'],
        ], [
            'confirm.accepted_if' => 'Please tick the authorization box to approve.',
        ]);

        if (!$consent->isPending()) {
            return redirect()->route('tenant.rent-reporting.consent.show', $token)
                ->with('error', 'You have already responded to this request.');
        }
        if (empty($consent->application?->agreement_id)) {
            abort(403, 'Rent payment reporting is available only after the agreement number is generated.');
        }

        $approve = $data['decision'] === 'approve';
        $this->service->respondConsent($consent, $approve, $request); // add/update by tanmay das 22-12-26: IP, user agent, time zone

        return redirect()->route('tenant.rent-reporting.consent.show', $token)
            ->with('success', $approve
                ? 'Thank you. You have approved rent payment reporting for this tenancy.'
                : 'You have declined rent payment reporting. Your landlord has been informed.');
    }

    private function findForTenant(string $token): RentReportingConsent
    {
        abort_unless(strlen($token) === 64 && ctype_alnum($token), 404);

        $consent = RentReportingConsent::where('token', $token)->with('application')->first();
        abort_unless($consent && $consent->application, 404);
        // the link only works for the tenant who owns the application
        abort_unless((int) $consent->tenant_id === (int) auth()->id()
            && (int) $consent->application->tenant_id === (int) auth()->id(), 403);
        abort_if(empty($consent->application->agreement_id), 403, 'Rent payment reporting is available only after the agreement number is generated.');

        return $consent;
    }
}
