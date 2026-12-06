<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Property;
use Illuminate\Http\Request;
use App\Models\PropertyEngagement;

class PropertyController extends Controller
{
    public function index(Request $request)
    {
        $tenantId = auth()->id();

        // add/update by tanmay das 07-10-26: two tabs -- "available" (every approved, not-rented property,
        // newest first, as cards) and "rented" (properties THIS tenant has rented). A property counts as
        // rented once an application on it is Approved with an agreement number -- the same rule the
        // landlord dashboard uses -- so it drops out of "available" even if property_status lags behind.
        $tab = $request->query('tab') === 'rented' ? 'rented' : 'available';

        $isRented = function ($q) {
            $q->where('status', 'Approved')->whereNotNull('agreement_id');
        };

        $query = Property::query()
            ->with([
                'images',
                'tenantApplications' => function ($q) use ($tenantId) {
                    $q->where('tenant_id', $tenantId)->latest('submitted_at');
                },
            ]);

        if ($tab === 'rented') {
            $query->whereHas('tenantApplications', function ($q) use ($tenantId, $isRented) {
                $q->where('tenant_id', $tenantId);
                $isRented($q);
            });
        } else {
            // Only APPROVED properties nobody has rented yet
            $query->where('property_status', 'approved')
                ->whereDoesntHave('tenantApplications', $isRented);
        }

        // Filters
        if ($request->filled('postal_code')) {
            $query->where('property_pin', $request->postal_code);
        }
        if ($request->filled('bhk')) {
            $query->where('no_of_bedrooms', $request->bhk);
        }
        if ($request->filled('price_min')) {
            $query->where('property_price', '>=', $request->price_min);
        }
        if ($request->filled('price_max')) {
            $query->where('property_price', '<=', $request->price_max);
        }

        // "My Applications" filter -> show only properties this tenant applied to
        if ($request->boolean('my_applications')) {
            $query->whereHas('tenantApplications', function ($q) use ($tenantId) {
                $q->where('tenant_id', $tenantId);
            });
        }

        // Newest first; id breaks ties between rows created in the same second
        $properties = $query->latest()->latest('id')->paginate(12)->withQueryString();

        // Tab badges (unfiltered)
        $availableCount = Property::where('property_status', 'approved')
            ->whereDoesntHave('tenantApplications', $isRented)->count();
        $rentedCount = Property::whereHas('tenantApplications', function ($q) use ($tenantId, $isRented) {
            $q->where('tenant_id', $tenantId);
            $isRented($q);
        })->count();

        return view('tenant.properties.index', compact('properties', 'tab', 'availableCount', 'rentedCount'));
    }

    public function show($id)
    {
        $tenantId = auth()->id();

        $property = Property::query()
            ->whereIn('property_status', ['approved', 'rented-out'])
            ->with([
                'tenantApplications' => function ($q) use ($tenantId) {
                    $q->where('tenant_id', $tenantId)->latest('submitted_at');
                },
                'images', 
                'user', // Load landlord info
            ])
            ->findOrFail($id);

        if ($property->property_status === 'rented-out' && $property->tenantApplications->isEmpty()) {
            abort(404);
        }

        if (auth()->check() && auth()->user()->role === 'tenant') {
            $row = \App\Models\PropertyEngagement::firstOrCreate(
                ['property_id' => $property->id, 'user_id' => $tenantId],
                ['num_of_clicks' => 0, 'unique_clicks' => 0]
            );
            $row->num_of_clicks = (int) $row->num_of_clicks + 1;
            if ((int) $row->unique_clicks === 0) {
                $row->unique_clicks = 1;
            }
            $row->save();
        }

        // -------- SAFETY: landlord visibility + masking --------
        $app = $property->tenantApplications->first();
        $canViewLandlord = $app && strcasecmp($app->status, 'approved') === 0;

        $landlord = $property->user;

        // Masking helpers
        $maskPhone = function (?string $mobile): string {
            if (!$mobile) return 'N/A';
            $digits = preg_replace('/\D+/', '', $mobile ?? '');
            if ($digits === '') return 'N/A';
            $last2 = substr($digits, -2);
            return '****' . $last2;
        };

        $maskEmail = function (?string $email): string {
            if (!$email || strpos($email, '@') === false) return '***';
            [$local, $domain] = explode('@', $email, 2);
            $keep = max(1, min(2, strlen($local)));
            $maskedLocal = substr($local, 0, $keep) . str_repeat('*', max(3, strlen($local) - $keep));
            return $maskedLocal . '@' . $domain;
        };

        $maskName = function (?string $name): string {
            if (!$name) return 'N/A';
            $first = mb_substr($name, 0, 1);
            return $first . str_repeat('*', 3);
        };

        $landlordSafe = [
            'name'   => $canViewLandlord ? ($landlord->name   ?? 'N/A') : $maskName($landlord->name ?? null),
            'email'  => $canViewLandlord ? ($landlord->email  ?? 'N/A') : $maskEmail($landlord->email ?? null),
            'mobile' => $canViewLandlord ? ($landlord->mobile ?? 'N/A') : $maskPhone($landlord->mobile ?? null),
            // add/update by tanmay das 19-10-26: profile picture follows the same rule as the name -- only once the
            // tenant's application is approved. avatar_url is null when there is none or the file is gone.
            'avatar' => $canViewLandlord ? optional($landlord)->avatar_url : null,
        ];

        // add/update by tanmay das 19-10-26: "Rate Landlord" / "File Complaint" popups on the Landlord tab. Only for
        // the tenant whose application for this property is Approved; same rules as Tenant\LandlordRatingController
        // and Tenant\LandlordComplaintController (final move-in date + the admin waiting period, one each).
        $feedbackApp = $canViewLandlord ? $app : null;
        $feedbackOpensAt = $feedbackApp ? \App\Support\Settings::feedbackOpensAt($feedbackApp->final_move_on_date) : null;
        $feedbackOpen = $feedbackApp && \App\Support\Settings::feedbackOpen($feedbackApp->final_move_on_date);
        $myLandlordRating = $feedbackApp
            ? \App\Models\LandlordRating::where('tenant_id', $tenantId)->where('tenant_application_id', $feedbackApp->id)->first()
            : null;
        $myLandlordComplaint = $feedbackApp
            ? \App\Models\LandlordComplaint::where('tenant_id', $tenantId)->where('tenant_application_id', $feedbackApp->id)->first()
            : null;

        return view('tenant.properties.show', [
            'property'            => $property,
            'canViewLandlord'     => $canViewLandlord,
            'landlordSafe'        => $landlordSafe,
            'feedbackApp'         => $feedbackApp,
            'feedbackOpen'        => $feedbackOpen,
            'feedbackOpensAt'     => $feedbackOpensAt,
            'myLandlordRating'    => $myLandlordRating,
            'myLandlordComplaint' => $myLandlordComplaint,
        ]);
    }
}