<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\IncomeVerification;

/**
 * add/update by tanmay das 04-12-26: the tenant's income-verification link. Signed, so it can't be guessed, and
 * reachable without login (the tenant often opens it from the email). Marks the request "in progress" the first time
 * (nothing set that status before, so a started verification looked untouched) and forwards to Inverite. A request
 * that is verified, failed, expired or cancelled shows a short page instead of a dead Inverite link.
 */
class IncomeVerificationLinkController extends Controller
{
    public function __invoke(IncomeVerification $verification)
    {
        if (! $verification->isOpenForTenant()) {
            return response()->view('frontend.income-verification-closed', [
                'status' => $verification->status,
                'expired' => in_array($verification->status, [IncomeVerification::STATUS_EMAIL_SENT, IncomeVerification::STATUS_IN_PROGRESS], true),
            ], 410);
        }

        if ($verification->status === IncomeVerification::STATUS_EMAIL_SENT) {
            $verification->update(['status' => IncomeVerification::STATUS_IN_PROGRESS]);
        }

        return redirect()->away($verification->iframe_url);
    }
}
