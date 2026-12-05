<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

class LandlordDashboardController extends Controller
{
    // add/update by tanmay das 01-07-26
    public function index()
    {
        $landlordId = Auth::id();

        // All property IDs (for Applications/Current Tenancy filters)
        $allPropertyIds = DB::table('properties')
            ->where('user_id', $landlordId)
            ->pluck('id');

        // Latest 10 properties for the dashboard list
        $myProperties = DB::table('properties')
            ->where('user_id', $landlordId)
            ->orderByDesc('created_at')
            ->limit(10)
            ->get(['id', 'property_identifier', 'property_title', 'property_status']);

        // Total count (for badge + "View All" logic)
        $propertiesTotal = DB::table('properties')
            ->where('user_id', $landlordId)
            ->count();

        // $applications = DB::table('tenant_applications as ta')
        //     ->join('users as u', 'u.id', '=', 'ta.tenant_id')
        //     ->join('properties as p', 'p.id', '=', 'ta.property_id')
        //     ->when($allPropertyIds->isNotEmpty(), function ($q) use ($allPropertyIds) {
        //         $q->whereIn('ta.property_id', $allPropertyIds);
        //     }, function ($q) {
        //         $q->whereRaw('1=0');
        //     })
        //     ->orderByDesc('ta.created_at')
        //     ->get([
        //         'ta.application_id as application_id',
        //         'ta.id as app_id',
        //         'p.property_title',
        //         'p.id as property_id',
        //         'u.name as applicant',
        //         'u.mobile',
        //         'ta.status',
        //         'ta.landlord_background_check_status',
        //         'ta.created_at',
        //     ]);
        
        // Updated by Shahid as on 05-07-2026
        
            $applications = DB::table('tenant_applications as ta')
            ->join('users as u', 'u.id', '=', 'ta.tenant_id')
            ->join('properties as p', 'p.id', '=', 'ta.property_id')
            ->leftJoin('income_verifications as iv', function ($join) use ($landlordId) {
                $join->on('iv.application_id', '=', 'ta.id')
                    ->where('iv.landlord_id', '=', $landlordId)
                    ->where('iv.status', '=', 'verified');
            })
            ->when($allPropertyIds->isNotEmpty(), function ($q) use ($allPropertyIds) {
                $q->whereIn('ta.property_id', $allPropertyIds);
            }, function ($q) {
                $q->whereRaw('1=0');
            })
            ->orderByDesc('ta.created_at')
            ->get([
                'ta.application_id as application_id',
                'ta.id as app_id',
                'p.property_title',
                'p.id as property_id',
                'u.name as applicant',
                'u.mobile',
                'ta.status',
                'ta.landlord_background_check_status',
                'ta.created_at',
                DB::raw('CASE WHEN iv.id IS NULL THEN 0 ELSE 1 END as income_verified'),
            ]);

        $currentTenancy = DB::table('tenant_applications as ta')
            ->join('users as u', 'u.id', '=', 'ta.tenant_id')
            ->join('properties as p', 'p.id', '=', 'ta.property_id')
            ->when($allPropertyIds->isNotEmpty(), function ($q) use ($allPropertyIds) {
                $q->whereIn('ta.property_id', $allPropertyIds);
            }, function ($q) {
                $q->whereRaw('1=0');
            })
            ->where('ta.status', 'Approved')
            ->orderByDesc('ta.updated_at')
            ->first([
                'u.name as tenant_name',
                'p.property_title',
                'ta.final_move_on_date',
                'ta.agreement_date',
            ]);

        $lr = DB::table('landlord_ratings')
            ->where('landlord_id', $landlordId)
            ->selectRaw('AVG(rating) as avg_rating, COUNT(*) as cnt')
            ->first();

        $avgRating = ($lr && $lr->avg_rating) ? round($lr->avg_rating, 1) : null;
        $ratingsCount = $lr ? (int) $lr->cnt : 0;

        return view('landlord.dashboard', [
            'myProperties'     => $myProperties,
            'propertiesTotal'  => $propertiesTotal,
            'applications'     => $applications,
            'currentTenancy'   => $currentTenancy,
            'avgRating'        => $avgRating,
            'ratingsCount'     => $ratingsCount,
        ]);
    }
}
