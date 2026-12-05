<?php

namespace App\Http\Controllers;

use App\Models\Province;
use App\Models\City;
use Illuminate\Http\Request;

class LocationController extends Controller
{
    public function getProvinces($country)
    {
        $provinces = Province::where('country_id', $country)
            ->orderBy('name')
            ->get(['id', 'name', 'code']); // Make sure to include 'code'
        
        return response()->json($provinces);
    }

    public function getCities($province)
    {
        $cities = City::where('province_id', $province)->get();
        return response()->json($cities);
    }
}