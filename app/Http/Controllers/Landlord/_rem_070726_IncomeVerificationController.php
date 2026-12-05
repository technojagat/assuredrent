<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Mail\IncomeVerificationMail;
use App\Models\IncomeVerification;
use App\Models\TenantApplication;
use App\Services\InveriteService;
use Illuminate\Support\Facades\DB;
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

		return view('landlord.financial_check.index', [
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

		return view('landlord.financial_check.index', [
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

		return view('landlord.financial_check.index', [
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

		return view('landlord.financial_check.index', [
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

	// Inverite API 
	public function send(int $id,  InveriteService $inverite)
	{
		$application = TenantApplication::with(['tenant',  'property.user',])->findOrFail($id);

		$tenant = $application->tenant;

		if (! $tenant?->email) {
			return back()->with('error', 'Tenant email not found.');
		}

		$verified = IncomeVerification::where('application_id', $application->id)
			->where('status', 'verified')
			->latest()
			->first();

		if ($verified) {
			return back()->with('success', 'The tenant has already completed income verification.');
		}

		$existing = IncomeVerification::where('application_id', $application->id)
			->whereIn('status', ['verified'])
			->latest()
			->first();

		if ($existing) {
			return back()->with('success', 'An income verification request already exists.');
		}

		try {

			DB::beginTransaction();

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

				verificationUrl: $verification->iframe_url,

				portalUrl: route(
					'tenant.applications.show',
					$application->id
				),

				expiresAt: $verification->expires_at,
			);

			DB::afterCommit(function () use ($tenant,  $mail) {
				Mail::to($tenant->email)->queue($mail);
			});

			DB::commit();

			return back()->with('success', 'Income verification email sent successfully.');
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
