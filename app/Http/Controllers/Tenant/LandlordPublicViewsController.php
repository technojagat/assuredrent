<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\Property;
use App\Models\LandlordRating;
use App\Models\LandlordComplaint;

class LandlordPublicViewsController extends Controller
{
    public function ratingsForProperty(Property $property)
    {
        $landlord = $property->user;

        $ratings = LandlordRating::with(['tenant','application'])
            ->where('property_id', $property->id)
            ->where('landlord_id', optional($landlord)->id)
            ->latest()
            ->paginate(10);

        $avg   = (float) LandlordRating::where('property_id', $property->id)
                    ->where('landlord_id', optional($landlord)->id)
                    ->avg('rating') ?? 0;
        $count = (int) LandlordRating::where('property_id', $property->id)
                    ->where('landlord_id', optional($landlord)->id)
                    ->count();

        return view('tenant.landlords.ratings.property-index', compact('property','landlord','ratings','avg','count'));
    }

    public function complaintsForProperty(Property $property)
    {
        $landlord = $property->user;

        $complaints = LandlordComplaint::with(['tenant','application'])
            ->where('property_id', $property->id)
            ->where('landlord_id', optional($landlord)->id)
            ->where('status','approved')
            ->latest()
            ->paginate(10);

        return view('tenant.landlords.complaints.property-index', compact('property','landlord','complaints'));
    }
}
