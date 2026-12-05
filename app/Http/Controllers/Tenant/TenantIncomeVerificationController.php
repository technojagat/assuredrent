<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Mail\IncomeVerificationMail;
use App\Models\IncomeVerification;
use App\Models\RequiredDocument;
use App\Models\User;
use App\Services\InveriteService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\ValidationException;
use Throwable;

/**
 * add/update by tanmay das 04-12-26: a tenant starts their own income verification from the Income Verification tab
 * of tenant/application/show. Same steps as a landlord's request (Landlord\IncomeVerificationController::send()):
 * admin-managed consent (accepted in a popup, re-checked here) -> Inverite request -> email with the tracked link ->
 * shown on the dashboard, in the notification bell and on the tab. The row has requested_by = 'tenant' and no
 * application, landlord or property; nobody is charged for it.
 */
class TenantIncomeVerificationController extends Controller
{
    public function store(Request $request, InveriteService $inverite)
    {
        /** @var User $tenant */
        $tenant = $request->user();
        $back = redirect()->to(route('tenant.app.show') . '#income');

        if (! $tenant->email) {
            return $back->with('error', 'Please add an email address to your account first.');
        }

        // re-validates that every active consent item was ticked (throws a validation error otherwise)
        try {
            $consent = RequiredDocument::ensureAcknowledged($request, RequiredDocument::CONTEXT_TENANT_INCOME_VERIFICATION);
        } catch (ValidationException $e) {
            return $back->with('error', 'Please tick every item in the terms before starting your income verification.');
        }

        if ($open = self::openRequest($tenant->id)) {
            return $back->with('error', self::alreadyOpenMessage($open));
        }

        $mailFailed = false;

        try {
            DB::beginTransaction();

            // row lock on the tenant, so a double click can't start two requests
            User::whereKey($tenant->id)->lockForUpdate()->first();

            if ($open = self::openRequest($tenant->id)) {
                DB::rollBack();

                return $back->with('error', self::alreadyOpenMessage($open));
            }

            $reference = 'ASR-IV-' . now()->format('ymd-His') . '-' . $tenant->id; // e.g. ASR-IV-261204-085620-1126
            $result = $inverite->createVerificationFor($tenant, $reference);

            $verification = IncomeVerification::create([
                'application_id' => null,
                'landlord_id'    => null,
                'property_id'    => null,
                'tenant_id'      => $tenant->id,
                'requested_by'   => IncomeVerification::REQUESTED_BY_TENANT,
                'reference_id'   => $reference,
                'request_guid'   => $result['request_guid'] ?? null,
                'iframe_url'     => $result['iframeurl'],
                'username'       => $result['username'] ?? null,
                'password'       => $result['password'] ?? null,
                'status'         => IncomeVerification::STATUS_EMAIL_SENT,
                'email_sent_at'  => now(),
                'expires_at'     => now()->addDays(7),
                'api_request'    => $result['request_payload'] ?? null,
                'api_response'   => $result['response'] ?? null,
            ]);

            // the exact wording accepted, saved with this request
            RequiredDocument::persistAcknowledgments($verification, $consent);

            $mail = new IncomeVerificationMail(
                tenantName: $tenant->display_name ?: ($tenant->name ?: 'there'),
                landlordName: '',
                propertyLine: '',
                applicationId: $reference,
                verificationUrl: $verification->tenantStartUrl(),
                portalUrl: route('tenant.app.show') . '#income',
                expiresAt: $verification->expires_at,
                selfRequested: true,
            );

            // sendNow after commit (no queue worker on live); a mail failure is logged, the request still exists
            DB::afterCommit(function () use ($tenant, $mail, $verification, &$mailFailed) {
                try {
                    Mail::to($tenant->email)->sendNow($mail);
                } catch (Throwable $e) {
                    $mailFailed = true;
                    Log::error('Tenant self income verification email failed', [
                        'verification_id' => $verification->id,
                        'error'           => $e->getMessage(),
                    ]);
                }
            });

            DB::commit();
        } catch (Throwable $e) {
            DB::rollBack();
            report($e);

            return $back->with('error', 'We could not start your income verification right now. ' . $e->getMessage());
        }

        if ($mailFailed) {
            return $back->with('error', 'Your income verification was started, but the email could not be sent. You can open it from the Income Verification tab.');
        }

        return $back->with('success', 'Income verification started. We have emailed you the secure link; you can also open it from this tab.');
    }

    /** the tenant's own request that is still open (link sent, not expired) */
    public static function openRequest(int $tenantId): ?IncomeVerification
    {
        return IncomeVerification::where('tenant_id', $tenantId)
            ->where('requested_by', IncomeVerification::REQUESTED_BY_TENANT)
            ->active()
            ->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
            ->latest('id')
            ->first();
    }

    private static function alreadyOpenMessage(IncomeVerification $open): string
    {
        return 'You already have an income verification in progress'
            . ($open->expires_at ? ' (link valid until ' . $open->expires_at->format('d M Y') . ')' : '')
            . '. Please finish it using the link in your email or on this tab.';
    }
}
