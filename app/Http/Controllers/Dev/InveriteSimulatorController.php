<?php

namespace App\Http\Controllers\Dev;

use App\Http\Controllers\Controller;
use App\Models\IncomeVerification;
use App\Services\InveriteService;
use App\Support\InveriteFakePayload;
use Illuminate\Http\Request;

/**
 * add/update by tanmay das 21-08-26: local-only stand-in for Inverite's hosted bank-login
 * page AND for the webhook it would call back with the result.
 *
 * In fake mode the tenant's emailed link points here instead of at Inverite, so the second
 * half of the flow (tenant completes -> verification turns 'verified' -> landlord's report
 * renders) can be exercised with no external service.
 *
 * Every action is gated by guardFakeMode(), which requires InveriteService::isFake() --
 * i.e. the INVERITE_FAKE flag AND the 'local' environment. On any deployed server every
 * route here 404s, which is what keeps an unauthenticated "mark this verified" endpoint safe.
 */
class InveriteSimulatorController extends Controller
{
    public function __construct(protected InveriteService $inverite)
    {
    }

    protected function guardFakeMode(): void
    {
        abort_unless($this->inverite->isFake(), 404);
    }

    protected function findVerification(string $guid): IncomeVerification
    {
        return IncomeVerification::where('request_guid', $guid)->firstOrFail();
    }

    /**
     * The fake bank-login screen the tenant lands on.
     */
    public function show(string $guid)
    {
        $this->guardFakeMode();

        return view('dev.inverite_simulator', [
            'verification' => $this->findVerification($guid),
            'guid'         => $guid,
        ]);
    }

    /**
     * "Complete" -- pushes a synthetic verified payload through the SAME processVerified()
     * the real webhook calls, so the status change, the application update and the
     * IncomeVerificationCompleted event all fire exactly as they would in production.
     */
    public function complete(string $guid)
    {
        $this->guardFakeMode();

        $verification = $this->findVerification($guid);

        if ($verification->status === IncomeVerification::STATUS_VERIFIED) {
            return redirect()->route('dev.inverite.simulator', ['guid' => $guid])
                ->with('status', 'This verification was already completed.');
        }

        $this->inverite->processVerified(
            $verification,
            InveriteFakePayload::verified($verification)
        );

        return redirect()->route('dev.inverite.simulator', ['guid' => $guid])
            ->with('status', 'Verification marked as VERIFIED. The landlord report now has data.');
    }

    /**
     * "Fail" -- mirrors the webhook's failure branch, so the failed path is testable too.
     */
    public function fail(Request $request, string $guid)
    {
        $this->guardFakeMode();

        $verification = $this->findVerification($guid);

        // add/update by tanmay das 04-12-26: same handler as a real failed webhook (status + tenant/landlord emails)
        app(\App\Services\InveriteService::class)->processFailed(
            $verification,
            ['status' => 'Failed', 'fake' => InveriteFakePayload::MARKER],
            $request->input('reason', 'Simulated failure (local dev)')
        );

        return redirect()->route('dev.inverite.simulator', ['guid' => $guid])
            ->with('status', 'Verification marked as FAILED.');
    }
}
