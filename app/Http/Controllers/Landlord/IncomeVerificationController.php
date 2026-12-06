<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Mail\IncomeVerificationMail;
use App\Mail\LandlordIncomeVerificationRequestedMail; // add/update by tanmay das 28-10-26
use App\Models\IncomeVerification;
use App\Models\RequiredDocument;
use App\Models\TenantApplication;
use App\Services\InveriteService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

use App\Services\CanLiiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\IncomeVerificationPayment;
use App\Models\TenantComplaint;

use Throwable;

class IncomeVerificationController extends Controller
{

	private const DEFAULT_DB_ID     = 'onltb';
	private const DEFAULT_JUR       = 'on';
	private const PER_PAGE  = 100;     // UI pagination size
	private const BATCH     = 10000;   // API can return up to 10k per call
	private const MAX_PAGES = 5;       // Safety cap (5 * 10k = 50k newest cases scanned)

	private function getNestedValue($array, $keys, $default = 'N/A')
	{
		$current = $array;
		foreach ((array) $keys as $key) {
			if (!isset($current[$key])) {
				return $default;
			}
			$current = $current[$key];
		}
		return $current;
	}


	public function index(TenantApplication $application)
	{
		return $this->searchForm($application);
	}

	private function hasSucceededPayment(TenantApplication $application): bool
	{
		return IncomeVerificationPayment::where([
			'application_id' => $application->id,
			'landlord_id' => auth()->id(),
			'status' => 'succeeded',
		])->exists();
	}

	private function latestPayment(TenantApplication $application): ?IncomeVerificationPayment
	{
		return IncomeVerificationPayment::where([
			'application_id' => $application->id,
			'landlord_id' => auth()->id(),
		])->latest()->first();
	}

	public function searchForm(TenantApplication $application)
	{
		abort_unless(optional($application->property)->user_id === auth()->id(), 403);

		// Query to get verified income verification with successful payments
		$financialData = IncomeVerificationPayment::where('status', IncomeVerificationPayment::STATUS_SUCCEEDED)
			->where('application_id', $application->id)
			->whereHas('incomeVerification', function ($query) {
				$query->where('status', IncomeVerification::STATUS_VERIFIED);
			})
			->with(['incomeVerification', 'application', 'tenant', 'property'])
			->get();

		// Parse the webhook data for each payment
		$parsedData = [];
		foreach ($financialData as $payment) {
			if ($payment->incomeVerification && $payment->incomeVerification->webhook_payload) {
				$webhookPayload = $payment->incomeVerification->webhook_payload;

				// Since it's already cast to array, use it directly
				if (isset($webhookPayload['accounts']) && count($webhookPayload['accounts']) > 0) {
					$parsedData[] = [
						'payment' => $payment,
						'webhook_data' => $webhookPayload,
						'account' => $webhookPayload['accounts'][0],
					];
				}
			}
		}

		$hasPaid = $this->hasSucceededPayment($application);

		$jurisdictions = DB::table('legalcase_jurisdiction')
			->select('id', 'databaseId', 'jurisdictionId', 'jurisdiction_name', 'order_by')
			->orderBy('order_by', 'asc')
			->orderBy('jurisdiction_name', 'asc')
			->get();

		$selectedJurisdictionId = request()->input('jurisdiction', self::DEFAULT_JUR);
		$activeTab = request()->input('tab', 'search');

		return view('landlord.financial_check.bank-verification-report', [
			'application' => $application,
			'today' => now()->toDateString(),
			'hasPaid' => $hasPaid,
			'latestPayment' => $this->latestPayment($application),
			'jurisdictions' => $jurisdictions,
			'selectedJurisdiction' => $selectedJurisdictionId,
			'activeTab' => $activeTab,
			'parsedFinancialData' => $parsedData,
		]);
	}

	public function search(Request $request, TenantApplication $application, CanLiiClient $api)
	{
		abort_unless(optional($application->property)->user_id === auth()->id(), 403);

		$request->validate([
			'q' => ['required', 'string', 'max:200'],
			'page' => ['nullable', 'integer', 'min:1'],
			'jurisdiction' => ['required', 'string'],
			'database_id' => ['required', 'string'],
		]);

		$canShow = $this->hasSucceededPayment($application);

		if (!$canShow) {
			return redirect()
				->route('landlord.applications.financial-check.index', $application)
				->with('bc_payment_flash', 'Please complete payment to unlock the search.');
		}

		$fullName = trim($request->input('q'));
		$tokens = $this->nameTokens($fullName);

		$selectedJur = $request->input('jurisdiction', self::DEFAULT_JUR);
		$jurRow = DB::table('legalcase_jurisdiction')
			->where('jurisdictionId', $selectedJur)
			->first();

		$dbId = $request->database_id;
		$jur = $jurRow->jurisdictionId ?? self::DEFAULT_JUR;

		$errors = [];
		$apiError = null;
		$allCases = [];

		try {
			$offset = 0;
			for ($i = 0; $i < self::MAX_PAGES; $i++) {
				$pageJson = $api->listCases($dbId, $offset, self::BATCH, []);
				$cases = $pageJson['cases'] ?? [];
				if (empty($cases)) break;

				$allCases = array_merge($allCases, $cases);

				if (count($cases) < self::BATCH) break;

				$offset += self::BATCH;
			}
		} catch (\Throwable $e) {
			$apiError = $e->getMessage();
		}

		$items = [];
		foreach ($allCases as $c) {
			$title = (string)($c['title'] ?? '');
			if (!$this->titleMatches($title, $tokens)) continue;

			$caseId = is_array($c['caseId'] ?? null)
				? ($c['caseId']['en'] ?? null)
				: ($c['caseId'] ?? null);

			$items[] = [
				'databaseId' => $dbId,
				'caseId' => $caseId,
				'title' => $title,
				'citation' => $this->cleanCitation($c['citation'] ?? null),
				'siteUrl' => $this->buildDocUrl($jur, $dbId, $caseId),
			];
		}

		usort($items, fn($a, $b) => strcmp($a['caseId'] ?? '', $b['caseId'] ?? '') * -1);

		$page = max(1, (int)$request->input('page', 1));
		$total = count($items);
		$slice = array_slice($items, ($page - 1) * self::PER_PAGE, self::PER_PAGE);

		$paginator = new LengthAwarePaginator(
			$slice,
			$total,
			self::PER_PAGE,
			$page,
			[
				'path' => route('landlord.financial-check.search', $application),
				'query' => $request->except('page'),
			]
		);

		$jurisdictions = DB::table('legalcase_jurisdiction')
			->select('id', 'databaseId', 'jurisdictionId', 'jurisdiction_name', 'order_by')
			->orderBy('order_by', 'asc')
			->orderBy('jurisdiction_name', 'asc')
			->get();

		return view('landlord.financial_check.bank-verification-report', [
			'application' => $application,
			'input' => $request->all(),
			'paginator' => $paginator,
			'canShow' => $canShow,
			'error' => $apiError,
			'errors' => $errors,
			'hasPaid' => $canShow,
			'latestPayment' => $this->latestPayment($application),
			'jurisdictions' => $jurisdictions,
			'selectedJurisdiction' => $selectedJur,
			'activeTab' => 'search',
		]);
	}

	public function getComplaints(TenantApplication $application)
	{
		abort_unless(optional($application->property)->user_id === auth()->id(), 403);

		$canShow = $this->hasSucceededPayment($application);

		if (!$canShow) {
			return redirect()
				->route('landlord.applications.financial-check.index', $application)
				->with('bc_payment_flash', 'Please complete payment to view complaints.');
		}

		$complaints = TenantComplaint::with(['application.property', 'landlord'])
			->where('tenant_id', $application->tenant_id)
			->where('status', 'approved')
			->latest()
			->paginate(10);

		$jurisdictions = DB::table('legalcase_jurisdiction')
			->select('id', 'databaseId', 'jurisdictionId', 'jurisdiction_name', 'order_by')
			->orderBy('order_by', 'asc')
			->orderBy('jurisdiction_name', 'asc')
			->get();

		return view('landlord.financial_check.bank-verification-report', [
			'application' => $application,
			'hasPaid' => $canShow,
			'latestPayment' => $this->latestPayment($application),
			'jurisdictions' => $jurisdictions,
			'selectedJurisdiction' => request()->input('jurisdiction', self::DEFAULT_JUR),
			'activeTab' => 'complaints',
			'complaints' => $complaints,
		]);
	}

	public function getKycDocuments(TenantApplication $application)
	{
		abort_unless(optional($application->property)->user_id === auth()->id(), 403);

		$canShow = $this->hasSucceededPayment($application);

		if (!$canShow) {
			return redirect()
				->route('landlord.applications.financial-check.index', $application)
				->with('bc_payment_flash', 'Please complete payment to view KYC documents.');
		}

		$jurisdictions = DB::table('legalcase_jurisdiction')
			->select('id', 'databaseId', 'jurisdictionId', 'jurisdiction_name', 'order_by')
			->orderBy('order_by', 'asc')
			->orderBy('jurisdiction_name', 'asc')
			->get();

		return view('landlord.financial_check.bank-verification-report', [
			'application' => $application,
			'hasPaid' => $canShow,
			'latestPayment' => $this->latestPayment($application),
			'jurisdictions' => $jurisdictions,
			'selectedJurisdiction' => request()->input('jurisdiction', self::DEFAULT_JUR),
			'activeTab' => 'kyc',
		]);
	}

	private function nameTokens(string $name): array
	{
		$name = Str::of($name)->lower()->ascii();
		$name = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', (string)$name);
		$parts = preg_split('/\s+/', trim($name)) ?: [];
		return array_values(array_filter($parts, fn($p) => mb_strlen($p) >= 3));
	}

	private function cleanCitation(?string $citation): ?string
	{
		if (!$citation) {
			return null;
		}

		return trim(preg_replace('/\s*\(CanLII\)\s*/', '', $citation));
	}

	private function titleMatches(string $title, array $tokens): bool
	{
		if (empty($tokens)) return false;

		$t = Str::of($title)->lower()->ascii();
		$t = preg_replace('/\s+/', ' ', preg_replace('/[^\p{L}\p{N}\s]/u', ' ', (string)$t));

		foreach ($tokens as $tok) {
			if (Str::contains($t, $tok)) return true;
		}

		return false;
	}

	private function buildDocUrl(string $jur, string $databaseId, ?string $caseId): ?string
	{
		if (!$caseId) return null;
		if (!preg_match('/^(\d{4})/', $caseId, $m)) return null;

		$year = $m[1];

		return sprintf(
			'https://www.canlii.org/en/%s/%s/doc/%s/%s/%s.pdf',
			$jur,
			$databaseId,
			$year,
			$caseId,
			$caseId
		);
	}

	// add/update by tanmay das 03-08-26: which of this application's income-verification
	// checklists still needs accepting -- only while no verification is pending/in progress
	// yet (i.e. status is null or the 'pending' row default; once a real request has gone out
	// or completed, the landlord has already been through this once).
	private function needsIncomeVerificationAcknowledgment(TenantApplication $application): bool
	{
		$latestStatus = IncomeVerification::where('application_id', $application->id)->latest()->value('status');

		if (! is_null($latestStatus) && $latestStatus !== 'pending') {
			return false;
		}

		return RequiredDocument::needsAcknowledgment($application, RequiredDocument::CONTEXT_LANDLORD_INCOME_VERIFICATION);
	}

	// add/update by tanmay das 04-12-26: a request still open with the tenant (link sent, not expired)
	private function activeVerification(TenantApplication $application): ?IncomeVerification
	{
		return IncomeVerification::where('application_id', $application->id)
			->active()
			->where(fn ($q) => $q->whereNull('expires_at')->orWhere('expires_at', '>', now()))
			->latest('id')
			->first();
	}

	private function alreadySentMessage(IncomeVerification $active): string
	{
		return 'An income verification request was already sent to the tenant'
			. ($active->email_sent_at ? ' on ' . $active->email_sent_at->format('d M Y') : '')
			. ($active->expires_at ? ' and is valid until ' . $active->expires_at->format('d M Y') : '')
			. '. No new request was sent.';
	}

	// Inverite API
	public function send(Request $request, int $id, InveriteService $inverite)
	{
		$application = TenantApplication::with(['tenant',  'property.user',])->findOrFail($id);

		// add/update by tanmay das 24-10-26: only the property's own landlord may send this request (any logged-in
		// landlord could post here for any application id before)
		abort_unless((int) $application->property?->user_id === (int) auth()->id(), 403, 'Unauthorized access to this application.');

		$tenant = $application->tenant;

		if (! $tenant?->email) {
			return back()->with('error', 'Tenant email not found.');
		}

		// add/update by tanmay das 03-08-26: admin-managed "accept terms & conditions" gate --
		// re-validates every active item was checked (throws otherwise), so this can't be
		// bypassed by posting straight to this route without the checkboxes checked client-side.
		if ($this->needsIncomeVerificationAcknowledgment($application)) {
			$activeDocs = RequiredDocument::ensureAcknowledged($request, RequiredDocument::CONTEXT_LANDLORD_INCOME_VERIFICATION);
			$created = RequiredDocument::persistAcknowledgments($application, $activeDocs);

			if ($created->isNotEmpty()) {
				$application->forceFill(['income_verification_acknowledgment_id' => $created->last()->id])->save();
			}
		}

		$verified = IncomeVerification::where('application_id', $application->id)
			->where('status', 'verified')
			->latest()
			->first();

		if ($verified) {
			return back()->with('success', 'The tenant has already completed income verification.');
		}

		// add/update by tanmay das 04-12-26: this used to re-check 'verified' only, so a request still open with the
		// tenant could be sent again (new Inverite request + a second email). Checked again under a row lock inside the
		// transaction, so a double click can't create two either.
		if ($active = $this->activeVerification($application)) {
			return back()->with('error', $this->alreadySentMessage($active));
		}

		try {

			DB::beginTransaction();

			TenantApplication::whereKey($application->id)->lockForUpdate()->first();

			if ($active = $this->activeVerification($application)) {
				DB::rollBack();

				return back()->with('error', $this->alreadySentMessage($active));
			}

			$result = $inverite->createVerification(
				application: $application,
				tenant: $tenant
			);

			$verification = IncomeVerification::create([
				'application_id' => $application->id,
				'landlord_id'      => auth()->id(),
				'property_id'    => $application->property_id,
				'tenant_id'      => $application->tenant_id,

				'reference_id'   => $application->application_id,
				'request_guid'   => $result['request_guid'] ?? null,
				'iframe_url'     => $result['iframeurl'],

				'username'       => $result['username'] ?? null,
				'password'       => $result['password'] ?? null,

				'status'         => 'email_sent',
				'email_sent_at'  => now(),
				'expires_at'     => now()->addDays(7),

				'api_request'    => $result['request_payload'] ?? null,
				'api_response'   => $result['response'] ?? null,
			]);

			$property = $application->property;
			$landlord = $property?->user;

			$tenantName = $tenant->display_name
				?? $tenant->name
				?? trim(
					collect([
						$tenant->first_name,
						$tenant->middle_name,
						$tenant->last_name,
					])->filter()->implode(' ')
				);

			$landlordName = $landlord?->display_name
				?? $landlord?->name
				?? 'Landlord';

			$propertyLine = trim(
				implode(
					' / ',
					array_filter([
						$property?->property_title,
						$property?->property_address,
					])
				)
			);

			$mail = new IncomeVerificationMail(
				tenantName: $tenantName,
				landlordName: $landlordName,
				propertyLine: $propertyLine,

				applicationId: $application->application_id
					?: 'PA-' . str_pad(
						(string) $application->id,
						6,
						'0',
						STR_PAD_LEFT
					),

				// add/update by tanmay das 04-12-26: our own signed link -- marks the request "in progress" when the
				// tenant opens it, then forwards to Inverite (was the raw Inverite URL)
				verificationUrl: $verification->tenantStartUrl(),

				portalUrl: route(
					'tenant.applications.show',
					$application->id
				),

				expiresAt: $verification->expires_at,
			);

			// add/update by tanmay das 24-10-26: sendNow, not queue -- the live server has no queue worker, so the
			// queued email never reached the tenant. Still after commit, and a mail failure is logged instead of
			// thrown: afterCommit runs inside DB::commit() below, and a throw there would land in the catch and
			// record a 'failed' verification for a request that was actually created.
			$mailFailed = false;
			$landlordMailSent = false; // add/update by tanmay das 28-10-26
			DB::afterCommit(function () use ($tenant, $mail, $application, $landlord, $verification, &$mailFailed, &$landlordMailSent) {
				try {
					Mail::to($tenant->email)->sendNow($mail);
				} catch (Throwable $e) {
					$mailFailed = true;
					Log::error('Income verification request email failed', [
						'application_id' => $application->id,
						'error' => $e->getMessage(),
					]);
				}

				// add/update by tanmay das 28-10-26: the landlord gets a confirmation of the request too
				// (tenant, property + ID, application no., link expiry). Its failure never affects the request.
				if ($landlord?->email) {
					try {
						Mail::to($landlord->email)->sendNow(new LandlordIncomeVerificationRequestedMail($application, $verification));
						$landlordMailSent = true;
					} catch (Throwable $e) {
						Log::error('Income verification request landlord email failed', [
							'application_id' => $application->id,
							'error' => $e->getMessage(),
						]);
					}
				}
			});

			DB::commit();

			if ($mailFailed) {
				// the request exists and the tenant still sees it on their dashboard and in their notifications
				return back()->with('error', 'The income verification request was created, but the email to the tenant could not be sent. The tenant can still open it from their dashboard.');
			}

			return back()->with('success', $landlordMailSent
				? 'Income verification email sent to the tenant. A confirmation has been emailed to you.'
				: 'Income verification email sent successfully.');
		} catch (Throwable $e) {

			DB::rollBack();

			report($e);

			IncomeVerification::create([
				'application_id' => $application->id,
				'landlord_id'    => auth()->id(),
				'property_id'    => $application->property_id,
				'tenant_id'      => $application->tenant_id,

				'reference_id'   => $application->application_id,

				'status'         => 'failed',
				'failure_reason' => $e->getMessage(),
			]);

			return back()->with('error', $e->getMessage() ?? 'Unable to create income verification request.');
		}
	}
}
