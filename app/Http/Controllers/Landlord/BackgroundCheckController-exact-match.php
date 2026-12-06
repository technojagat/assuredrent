<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\TenantApplication;
use App\Services\CanLiiClient;
use Illuminate\Http\Request;
use Illuminate\Support\Str;
use Illuminate\Pagination\LengthAwarePaginator;
use App\Models\BackgroundCheckPayment;

class BackgroundCheckController extends Controller
{
    private const DB_ID     = 'onltb'; // Only ON Landlord and Tenant Board
    private const JUR       = 'on';
    private const PER_PAGE  = 100;     // UI pagination size
    private const BATCH     = 10000;   // API can return up to 10k per call
    private const MAX_PAGES = 3;       // Safety cap (5 * 10k = 50k newest cases scanned)

    public function index(TenantApplication $application)
    {
        return $this->searchForm($application);
    }

     private function hasSucceededPayment(TenantApplication $application): bool
    {
        return BackgroundCheckPayment::where([
            'application_id' => $application->id,
            'landlord_id'    => auth()->id(),
            'status'         => 'succeeded',
        ])->exists();
    }

    private function latestPayment(TenantApplication $application): ?BackgroundCheckPayment
    {
        return BackgroundCheckPayment::where([
            'application_id' => $application->id,
            'landlord_id'    => auth()->id(),
        ])->latest()->first();
    }


    private function normalizeNameForSearch(string $value): string
    {
        $str = Str::of($value)->lower()->ascii();
        $str = preg_replace('/[^\p{L}\p{N}\s]/u', ' ', (string) $str);
        $str = preg_replace('/\s+/', ' ', trim((string) $str));

        return $str ?? '';
    }


    private function titleContainsFullName(string $title, string $normalizedName): bool
    {
        if ($normalizedName === '') {
            return false;
        }

        $normalizedTitle = $this->normalizeNameForSearch($title);

        return Str::contains($normalizedTitle, $normalizedName);
    }


    public function searchForm(TenantApplication $application)
    {
        abort_unless(optional($application->property)->user_id === auth()->id(), 403);

        $hasPaid = $this->hasSucceededPayment($application);

        return view('landlord.background.index', [
            'application' => $application,
            'today'       => now()->toDateString(),
            'hasPaid'     => $hasPaid,
            'latestPayment' => $this->latestPayment($application),
        ]);
    }


public function search(Request $request, TenantApplication $application, CanLiiClient $api)
{
    abort_unless(optional($application->property)->user_id === auth()->id(), 403);

    $request->validate([
        'q'    => ['required','string','max:200'],
        'page' => ['nullable','integer','min:1'],
    ]);

    $canShow = $this->hasSucceededPayment($application);

    if (! $canShow) {
        return redirect()
            ->route('landlord.applications.background.index', $application)
            ->with('bc_payment_flash', 'Please complete payment to unlock the search.');
    }

    $fullName         = trim($request->input('q'));
    $normalizedName   = $this->normalizeNameForSearch($fullName);

    $errors   = [];
    $apiError = null;
    $allCases = [];

    try {
        // Pull multiple 10k batches (newest first), until we hit end or MAX_PAGES.
        $offset = 0;
        for ($i = 0; $i < self::MAX_PAGES; $i++) {
            $pageJson = $api->listCases(self::DB_ID, $offset, self::BATCH, []);
            $cases    = $pageJson['cases'] ?? [];
            if (empty($cases)) break;

            $allCases = array_merge($allCases, $cases);

            if (count($cases) < self::BATCH) break;

            $offset += self::BATCH;
        }
    } catch (\Throwable $e) {
        $apiError = $e->getMessage();
    }

    // Filter by FULL NAME phrase inside the title (not just any single token)
    $items = [];
    foreach ($allCases as $c) {
        $title = (string)($c['title'] ?? '');
        if (! $this->titleContainsFullName($title, $normalizedName)) {
            continue;
        }

        $caseId = is_array($c['caseId'] ?? null) ? ($c['caseId']['en'] ?? null) : ($c['caseId'] ?? null);

        $items[] = [
            'databaseId' => self::DB_ID,
            'caseId'     => $caseId,
            'title'      => $title,
            'citation'   => $this->cleanCitation($c['citation'] ?? null),
            'siteUrl'    => $this->buildDocUrl(self::DB_ID, $caseId),
        ];
    }

    usort($items, fn($a,$b) => strcmp($a['caseId'] ?? '', $b['caseId'] ?? '') * -1);

    $page      = max(1, (int)$request->input('page', 1));
    $total     = count($items);
    $slice     = array_slice($items, ($page - 1) * self::PER_PAGE, self::PER_PAGE);
    $paginator = new LengthAwarePaginator(
        $slice,
        $total,
        self::PER_PAGE,
        $page,
        [
            'path'  => route('landlord.background.search', $application),
            'query' => $request->except('page'),
        ]
    );

    return view('landlord.background.index', [
        'application'   => $application,
        'input'         => $request->all(),
        'paginator'     => $paginator,
        'canShow'       => $canShow,
        'error'         => $apiError,
        'errors'        => $errors,
        'hasPaid'       => $canShow,
        'latestPayment' => $this->latestPayment($application),
    ]);
}


    /** Normalize name into tokens (>=3 chars) */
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
        
        // Remove "(CanLII)" and any surrounding whitespace
        return trim(preg_replace('/\s*\(CanLII\)\s*/', '', $citation));
    }

    /** Match if ANY token appears in the title (loose match). */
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

    /** Canonical ON LTB document URL */
    private function buildDocUrl(string $databaseId, ?string $caseId): ?string
    {
        if (!$caseId) return null;
        if (!preg_match('/^(\d{4})/', $caseId, $m)) return null;
        $year = $m[1];
        return sprintf(
            'https://www.canlii.org/en/%s/%s/doc/%s/%s/%s.pdf',
            self::JUR, $databaseId, $year, $caseId, $caseId
        );
    }





}
