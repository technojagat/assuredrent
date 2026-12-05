<?php 
namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Mail\TenantRatedMail;
use App\Models\TenantApplication;
use App\Models\TenantRating;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Mail;
use Illuminate\Validation\Rule;

class TenantRatingController extends Controller
{
    private function ensureOwnership(TenantApplication $app): void
    {
        // add/update by tanmay das 19-10-26: int compare -- the calls below were commented out, which let any
        // landlord rate (and read the rating of) any tenant application, including ones on other landlords' properties
        if ((int) $app->property?->user_id !== (int) auth()->id()) {
            abort(403, 'Unauthorized access to this application.');
        }
    }

    private function ensureEligible(TenantApplication $app): void
    {
        $ok = $app->status === 'Approved'
            && $app->final_move_on_date
            && \App\Support\Settings::feedbackOpen($app->final_move_on_date); // add/update by tanmay das 19-10-26: waiting period from admin/settings

        abort_unless($ok, 403, 'Action allowed only ' . \App\Support\Settings::feedbackWaitMonths() . ' month(s) after the final move-in date.');
    }

    public function indexForTenant(\App\Models\User $tenant)
    {
        $ratings = \App\Models\TenantRating::with(['landlord','property','application'])
            ->where('tenant_id', $tenant->id)
            ->latest('rated_at')
            ->paginate(10);

        $stats = \App\Models\TenantRating::where('tenant_id', $tenant->id)
            ->selectRaw('AVG(rating) as avg_rating, COUNT(*) as total')
            ->first();

        $avg   = $stats->avg_rating ? round((float)$stats->avg_rating, 2) : 0;
        $count = (int)($stats->total ?? 0);

        return view('landlord.tenants.ratings.index', [
            'tenant'  => $tenant,
            'ratings' => $ratings,
            'avg'     => $avg,
            'count'   => $count,
        ]);
    }

    public function create(TenantApplication $app)
    {
        $this->ensureOwnership($app); // add/update by tanmay das 19-10-26: re-enabled
        $this->ensureEligible($app);

        if ($app->tenantRating) {
            return redirect()->route('landlord.tenants.rate.show', $app);
        }

        $tenant   = $app->tenant;
        $property = $app->property;
        return view('landlord.tenants.rate', compact('app','tenant','property'));
    }

    public function store(Request $request, TenantApplication $app)
    {
        $this->ensureOwnership($app); // add/update by tanmay das 19-10-26: re-enabled
        $this->ensureEligible($app);

        // add/update by tanmay das 19-10-26: posted from the "Rate Tenant" popup on landlord/applications/{id} --
        // every outcome returns to that page's Tenant Profile tab instead of the old pages
        $fromPopup = $request->input('from') === 'application';
        $backToApp = fn () => redirect()->route('landlord.applications.show', [$app, 'tab' => 'tenant-profile']);

        if ($app->tenantRating) {
            return $fromPopup
                ? $backToApp()->with('error', 'You have already rated this tenant.')
                : redirect()->route('landlord.tenants.rate.show', $app)->with('info', 'You already rated this tenant.');
        }

        $rules = [
            'rating'  => ['required','integer', Rule::in([1,2,3,4,5])],
            'comment' => ['nullable','string','max:2000'],
        ];
        if ($fromPopup) {
            // named bag so the popup (not the page's other forms) shows the errors and reopens
            $validator = \Illuminate\Support\Facades\Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                return $backToApp()->withErrors($validator, 'rateTenant')->withInput();
            }
            $data = $validator->validated();
        } else {
            $data = $request->validate($rules);
        }

        $rating = TenantRating::create([
            'tenant_id'             => $app->tenant_id,
            'landlord_id'           => $app->property->user_id,
            'property_id'           => $app->property_id,
            'tenant_application_id' => $app->id,
            'rating'                => (int) $data['rating'],
            'comment'               => $data['comment'] ?? null,
            'rated_at'              => now(),
        ]);

        // ✅ Notify the TENANT (they were rated by landlord)
        if ($app->tenant && $app->tenant->email) {
            Mail::to($app->tenant->email)->send(new TenantRatedMail($rating));
        }

        if ($fromPopup) {
            return $backToApp()->with('success', 'Thanks! Your rating has been saved.');
        }

        return redirect()
            ->route('landlord.properties.applications.index', $app->property_id)
            ->with('success', 'Thanks! Your rating has been saved.');
    }

    public function show(TenantApplication $app)
    {
        $this->ensureOwnership($app); // add/update by tanmay das 19-10-26: re-enabled

        $rating = $app->tenantRating;
        abort_if(!$rating, 404);

        $tenant   = $app->tenant;
        $property = $app->property;
        return view('landlord.tenants.rate-show', compact('app','tenant','property','rating'));
    }
}
