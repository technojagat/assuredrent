<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\PropertyEngagement;
use App\Models\Property;

class PropertyEngagementController extends Controller
{
    // POST /tenant/properties/{property}/clicked
    public function clicked(Property $property)
    {
        $row = PropertyEngagement::firstOrCreate(
            ['property_id' => $property->id, 'user_id' => auth()->id()],
            ['num_of_clicks' => 0, 'unique_clicks' => 0]
        );
        $row->num_of_clicks += 1;
        if ($row->unique_clicks === 0) $row->unique_clicks = 1;
        $row->save();

        return response()->json(['ok'=>true]);
    }
}
