<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\TenantApplication;
use App\Services\CanLiiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\BackgroundCheckPayment;
use Illuminate\Support\Facades\DB;
use App\Models\LegalcaseJurisdiction;
use App\Models\TenantComplaint;

class BackgroundCheckController extends Controller
{

    private const DEFAULT_DB_ID     = 'onltb'; 
    private const DEFAULT_JUR       = 'on';
    private const PER_PAGE  = 100;     // UI pagination size
    private const BATCH     = 10000;   // API can return up to 10k per call
    private const MAX_PAGES = 5;       // Safety cap (5 * 10k = 50k newest cases scanned)

    public function _rem_030726_index(TenantApplication $application)
    {
        return $this->searchForm($application);
    }
    
    // add/update by tanmay das 01-07-26
    public function index(TenantApplication $application)
    {
        $isAdmin = auth()->user()->role === 'admin';

        if ($application->landlord_background_check_status == 'pending' && !$isAdmin) {
            return $this->backGroundCheckStatusUpdate($application);
        } elseif ($application->landlord_background_check_status == 'checked' && !$isAdmin) {
            return $this->checkedStatus($application);
        } else {
            return $this->searchForm($application);
        }
    }
    
    // add/update by tanmay das 01-07-26
    private function landlordIdFor(TenantApplication $application): ?int
    {
        return optional($application->property)->user_id;
    }

    // add/update by tanmay das 01-07-26
    private function authorizeAccess(TenantApplication $application): void
    {
        $isOwner = $this->landlordIdFor($application) === auth()->id();
        $isAdmin = auth()->user()->role === 'admin';

        abort_unless($isOwner || $isAdmin, 403);
    }

    // add/update by tanmay das 01-07-26
    private function indexRouteName(): string
    {
        return auth()->user()->role === 'admin' ? 'admin.background.index' : 'landlord.applications.background.index';
    }

    // add/update by tanmay das 01-07-26
    private function searchRouteName(): string
    {
        return auth()->user()->role === 'admin' ? 'admin.background.search' : 'landlord.background.search';
    }
    
    // add/update by tanmay das 01-07-26
    private function hasSucceededPayment(TenantApplication $application): bool
    {
        return BackgroundCheckPayment::where([
            'application_id' => $application->id,
            'landlord_id' => $this->landlordIdFor($application),
            'status' => 'succeeded',
        ])->exists();
    }
    
    // add/update by tanmay das 01-07-26
    public function backGroundCheckStatusUpdate(TenantApplication $application)
    {
        $this->authorizeAccess($application);

        if (empty($application->landlord_background_check_status)) {
            $application->landlord_background_check_status = 'pending';
            $application->save();
        }

        return view('landlord.background.status_confirmation', [
            'application' => $application,
            'latestPayment' => $this->latestPayment($application),
        ]);
    }

    // add/update by tanmay das 01-07-26
    public function checkedStatus(TenantApplication $application)
    {
        $this->authorizeAccess($application);

        return view('landlord.background.checked', [
            'application' => $application,
            'latestPayment' => $this->latestPayment($application),
        ]);
    }
    
    // add/update by tanmay das 01-07-26
    public function searchForm(TenantApplication $application)
    {
        $this->authorizeAccess($application);

        $hasPaid = $this->hasSucceededPayment($application);

        $jurisdictions = DB::table('legalcase_jurisdiction')
            ->select('id', 'databaseId', 'jurisdictionId', 'jurisdiction_name', 'order_by')
            ->orderBy('order_by', 'asc')
            ->orderBy('jurisdiction_name', 'asc')
            ->get();

        $selectedJurisdictionId = request()->input('jurisdiction', self::DEFAULT_JUR);
        $activeTab = request()->input('tab', 'search');

        return view('landlord.background.index', [
            'application' => $application,
            'today' => now()->toDateString(),
            'hasPaid' => $hasPaid,
            'latestPayment' => $this->latestPayment($application),
            'jurisdictions' => $jurisdictions,
            'selectedJurisdiction' => $selectedJurisdictionId,
            'activeTab' => $activeTab,
        ]);
    }


    // add/update by tanmay das 01-07-26
    public function search(Request $request, TenantApplication $application, CanLiiClient $api)
    {
        $this->authorizeAccess($application);

        $request->validate([
            'q' => ['required', 'string', 'max:200'],
            'page' => ['nullable', 'integer', 'min:1'],
            'jurisdiction' => ['required', 'string'],
            'database_id' => ['required', 'string'],
        ]);

        $canShow = $this->hasSucceededPayment($application);

        if (!$canShow) {
            return redirect()
                ->route($this->indexRouteName(), $application)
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
                'path' => route($this->searchRouteName(), $application),
                'query' => $request->except('page'),
            ]
        );

        $jurisdictions = DB::table('legalcase_jurisdiction')
            ->select('id', 'databaseId', 'jurisdictionId', 'jurisdiction_name', 'order_by')
            ->orderBy('order_by', 'asc')
            ->orderBy('jurisdiction_name', 'asc')
            ->get();

        return view('landlord.background.index', [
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

    // add/update by tanmay das 01-07-26
    public function getComplaints(TenantApplication $application)
    {
        $this->authorizeAccess($application);

        $canShow = $this->hasSucceededPayment($application);

        if (!$canShow) {
            return redirect()
                ->route($this->indexRouteName(), $application)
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

        return view('landlord.background.index', [
            'application' => $application,
            'hasPaid' => $canShow,
            'latestPayment' => $this->latestPayment($application),
            'jurisdictions' => $jurisdictions,
            'selectedJurisdiction' => request()->input('jurisdiction', self::DEFAULT_JUR),
            'activeTab' => 'complaints',
            'complaints' => $complaints,
        ]);
    }

    // add/update by tanmay das 01-07-26
    public function getKycDocuments(TenantApplication $application)
    {
        $this->authorizeAccess($application);

        $canShow = $this->hasSucceededPayment($application);

        if (!$canShow) {
            return redirect()
                ->route($this->indexRouteName(), $application)
                ->with('bc_payment_flash', 'Please complete payment to view KYC documents.');
        }

        $jurisdictions = DB::table('legalcase_jurisdiction')
            ->select('id', 'databaseId', 'jurisdictionId', 'jurisdiction_name', 'order_by')
            ->orderBy('order_by', 'asc')
            ->orderBy('jurisdiction_name', 'asc')
            ->get();

        return view('landlord.background.index', [
            'application' => $application,
            'hasPaid' => $canShow,
            'latestPayment' => $this->latestPayment($application),
            'jurisdictions' => $jurisdictions,
            'selectedJurisdiction' => request()->input('jurisdiction', self::DEFAULT_JUR),
            'activeTab' => 'kyc',
        ]);
    }

    private function _rem_020726_hasSucceededPayment(TenantApplication $application): bool
    {
        return BackgroundCheckPayment::where([
            'application_id' => $application->id,
            'landlord_id' => auth()->id(),
            'status' => 'succeeded',
        ])->exists();
    }

    private function latestPayment(TenantApplication $application): ?BackgroundCheckPayment
    {
        return BackgroundCheckPayment::where([
            'application_id' => $application->id,
            'landlord_id' => auth()->id(),
        ])->latest()->first();
    }

    public function _rem_020726_searchForm(TenantApplication $application)
    {
        abort_unless(optional($application->property)->user_id === auth()->id(), 403);

        $hasPaid = $this->hasSucceededPayment($application);

        $jurisdictions = DB::table('legalcase_jurisdiction')
            ->select('id', 'databaseId', 'jurisdictionId', 'jurisdiction_name', 'order_by')
            ->orderBy('order_by', 'asc')
            ->orderBy('jurisdiction_name', 'asc')
            ->get();

        $selectedJurisdictionId = request()->input('jurisdiction', self::DEFAULT_JUR);
        $activeTab = request()->input('tab', 'search');

        return view('landlord.background.index', [
            'application' => $application,
            'today' => now()->toDateString(),
            'hasPaid' => $hasPaid,
            'latestPayment' => $this->latestPayment($application),
            'jurisdictions' => $jurisdictions,
            'selectedJurisdiction' => $selectedJurisdictionId,
            'activeTab' => $activeTab,
        ]);
    }

    public function _rem_020726_search(Request $request, TenantApplication $application, CanLiiClient $api)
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
                ->route('landlord.applications.background.index', $application)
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
                'path' => route('landlord.background.search', $application),
                'query' => $request->except('page'),
            ]
        );

        $jurisdictions = DB::table('legalcase_jurisdiction')
            ->select('id', 'databaseId', 'jurisdictionId', 'jurisdiction_name', 'order_by')
            ->orderBy('order_by', 'asc')
            ->orderBy('jurisdiction_name', 'asc')
            ->get();

        return view('landlord.background.index', [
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

    public function _rem_020726_getComplaints(TenantApplication $application)
    {
        abort_unless(optional($application->property)->user_id === auth()->id(), 403);
        
        $canShow = $this->hasSucceededPayment($application);
        
        if (!$canShow) {
            return redirect()
                ->route('landlord.applications.background.index', $application)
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
        
        return view('landlord.background.index', [
            'application' => $application,
            'hasPaid' => $canShow,
            'latestPayment' => $this->latestPayment($application),
            'jurisdictions' => $jurisdictions,
            'selectedJurisdiction' => request()->input('jurisdiction', self::DEFAULT_JUR),
            'activeTab' => 'complaints',
            'complaints' => $complaints,
        ]);
    }
    
    public function _rem_020726_getKycDocuments(TenantApplication $application)
    {
        abort_unless(optional($application->property)->user_id === auth()->id(), 403);
        
        $canShow = $this->hasSucceededPayment($application);
        
        if (!$canShow) {
            return redirect()
                ->route('landlord.applications.background.index', $application)
                ->with('bc_payment_flash', 'Please complete payment to view KYC documents.');
        }
        
        $jurisdictions = DB::table('legalcase_jurisdiction')
            ->select('id', 'databaseId', 'jurisdictionId', 'jurisdiction_name', 'order_by')
            ->orderBy('order_by', 'asc')
            ->orderBy('jurisdiction_name', 'asc')
            ->get();
        
        return view('landlord.background.index', [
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

    public function getDatabasesByJurisdiction(Request $request, $jurisdictionIdentifier)
    {
        // Resolve rows: either by numeric id or by jurisdictionId / jurisdiction_name
        if (is_numeric($jurisdictionIdentifier)) {
            $rows = LegalcaseJurisdiction::where('id', (int)$jurisdictionIdentifier)->get();
        } else {
            $rows = LegalcaseJurisdiction::where('jurisdictionId', $jurisdictionIdentifier)
                ->orWhere('jurisdiction_name', $jurisdictionIdentifier)
                ->get();
        }

        if ($rows->isEmpty()) {
            return response()->json(['data' => []]);
        }

        $all = [];

        foreach ($rows as $row) {
            $value = $row->databaseId ?? null;

            if (is_null($value)) {
                continue;
            }

            if (is_array($value)) {
                $arr = $value;
            } else {
                $decoded = json_decode($value, true);
                if (json_last_error() === JSON_ERROR_NONE && is_array($decoded)) {
                    $arr = $decoded;
                } else {
                    $arr = array_filter(array_map('trim', explode(',', (string) $value)));
                }
            }

            if (!empty($arr)) {
                $all = array_merge($all, $arr);
            }
        }

        $all = array_values(array_unique(array_filter(array_map('trim', $all))));

        return response()->json(['data' => $all]);
    }
}