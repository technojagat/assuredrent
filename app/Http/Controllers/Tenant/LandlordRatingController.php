<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Mail\LandlordRatedMail;
use App\Models\TenantApplication;
use App\Models\LandlordRating;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Mail;

class LandlordRatingController extends Controller
{
    private function ensureEligible(TenantApplication $app): void
    {
        abort_if($app->tenant_id !== auth()->id(), 403);
        abort_if(strtolower((string) $app->status) !== 'approved', 403);

        abort_if(empty($app->final_move_on_date), 403);
        abort_unless(\App\Support\Settings::feedbackOpen($app->final_move_on_date), 403,
            'Allowed only ' . \App\Support\Settings::feedbackWaitMonths() . ' month(s) after the final move-in date.');
        // add/update by tanmay das 19-10-26: waiting period from admin/settings
    }

    public function create(TenantApplication $app)
    {
        $this->ensureEligible($app);

        $existing = LandlordRating::where('tenant_id', auth()->id())
            ->where('tenant_application_id', $app->id)
            ->first();

        if ($existing) {
            return redirect()->route('tenant.rate-landlord.show', $app)
                ->with('info','You have already rated this landlord.');
        }

        $tenant   = $app->tenant;
        $landlord = optional($app->property)->user;
        $property = $app->property;

        return view('tenant.landlords.rate', compact('app','tenant','landlord','property'));
    }

    public function store(Request $request, TenantApplication $app)
    {
        $this->ensureEligible($app);

        // add/update by tanmay das 19-10-26: posted from the "Rate Landlord" popup on the property page's Landlord tab --
        // every outcome returns there; errors come back in the "rateLandlord" bag and reopen the popup
        $fromPopup = $request->input('from') === 'property';
        $backToProperty = fn () => redirect()->to(route('tenant.properties.show', $app->property_id) . '#landlord');

        $exists = LandlordRating::where('tenant_id', auth()->id())
            ->where('tenant_application_id', $app->id)
            ->exists();
        if ($exists) {
            return $fromPopup
                ? $backToProperty()->with('error', 'You have already rated this landlord.')
                : redirect()->route('tenant.rate-landlord.show', $app)->with('info','You have already rated this landlord.');
        }

        $rules = [
            'rating'  => 'required|integer|min:1|max:5',
            'comment' => 'nullable|string|max:2000',
        ];
        if ($fromPopup) {
            $validator = \Illuminate\Support\Facades\Validator::make($request->all(), $rules);
            if ($validator->fails()) {
                return $backToProperty()->withErrors($validator, 'rateLandlord')->withInput();
            }
            $data = $validator->validated();
        } else {
            $data = $request->validate($rules);
        }

        $rating = LandlordRating::create([
            'tenant_id'             => auth()->id(),
            'landlord_id'           => optional($app->property)->user_id,
            'property_id'           => $app->property_id,
            'tenant_application_id' => $app->id,
            'rating'                => (int)$data['rating'],
            'comment'               => $data['comment'] ?? null,
            'rated_at'              => now(),
        ]);

        // ✅ Notify the LANDLORD (they were rated by tenant)
        $landlord = optional($app->property)->user;
        if ($landlord && $landlord->email) {
            // add/update by tanmay das 19-10-26: a mail failure no longer 500s after the rating is saved
            try {
                Mail::to($landlord->email)->send(new LandlordRatedMail($rating));
            } catch (\Throwable $e) {
                \Illuminate\Support\Facades\Log::error('Landlord rated email failed', ['rating_id' => $rating->id, 'error' => $e->getMessage()]);
            }
        }

        if ($fromPopup) {
            return $backToProperty()->with('success', 'Thanks! Your rating has been saved.');
        }

        return redirect()->route('tenant.property_applications.index',)
            ->with('success','Rating submitted.');
    }

    public function show(TenantApplication $app)
    {
        $this->ensureEligible($app);

        $rating = LandlordRating::where('tenant_id', auth()->id())
            ->where('tenant_application_id', $app->id)
            ->firstOrFail();

        $tenant   = $app->tenant;
        $landlord = optional($app->property)->user;
        $property = $app->property;

        return view('tenant.landlords.rate-show', compact('app','tenant','landlord','property','rating'));
    }
}
