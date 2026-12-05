<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Controller;
use App\Models\Banner;
use App\Models\Ad;
use App\Models\AdType;
use App\Support\HomepageContent;
use App\Support\StoredFile;
use Illuminate\Support\Facades\Cache;
use Carbon\Carbon;

class HomeController extends Controller
{
    // add/update by tanmay das 15-11-26: + show_on_home (keys bumped so a cached copy without the filter isn't reused);
    // admin/banners and admin/ads forget these when the "Show on homepage" switch changes
    public const ADS_CACHE_KEY = 'front.ads.v4';
    public const BANNERS_CACHE_KEY = 'front.banners.v3';

    public function index(HomepageContent $c) // add/update by tanmay das 05-11-26: page text from homepage.json
    {
        // Get active ads (valid date range) first
        $today = Carbon::today();
        
        // add/update by tanmay das 05-11-26: ads are split by type -- banners go in the slider, logos in the strip below the hero
        $activeAds = Cache::remember(self::ADS_CACHE_KEY, 60, function () use ($today) {
            return Ad::with(['sponsor:id,business_name,name', 'adType'])
                ->where('status', 'active')
                ->where('show_on_home', true)
                ->where('from_date', '<=', $today)
                ->where('to_date', '>=', $today)
                ->orderByRaw('CAST(display_order AS UNSIGNED) ASC')
                ->get(['id', 'ad_type_id', 'link_url', 'title', 'description', 'image_path', 'sponsor_id']);
        });
        $ads = $activeAds->filter(fn ($ad) => optional($ad->adType)->placement === AdType::PLACEMENT_SLIDER)->values();
        $logoAds = $activeAds->filter(fn ($ad) => optional($ad->adType)->placement === AdType::PLACEMENT_LOGO_STRIP)
            ->filter(fn ($ad) => StoredFile::exists($ad->image_path))
            ->values();

        // Get regular banners if no ads or to fill remaining spots
        // add/update by tanmay das 01-11-26: + link_url (cache key bumped so a cached copy without it isn't reused)
        $banners = Cache::remember(self::BANNERS_CACHE_KEY, 60, function () {
            return Banner::where('show_on_home', true)
                ->orderBy('display_order', 'asc')
                ->get(['id', 'title', 'description', 'link_url', 'image_path']);
        });

        // Combine ads first, then banners
        $allSlides = collect();
        
        // Add ads first
        foreach ($ads as $ad) {
            $allSlides->push([
                'type' => 'ad',
                'id' => $ad->id,
                'title' => $ad->title,
                'description' => $ad->description,
                'image_path' => $ad->image_path,
                'sponsor_id' => $ad->sponsor_id,
                'link_url' => $ad->link_url, // add/update by tanmay das 05-11-26
            ]);
        }
        
        // Then add banners
        foreach ($banners as $banner) {
            $allSlides->push([
                'type' => 'banner',
                'id' => $banner->id,
                'title' => $banner->title,
                'description' => $banner->description,
                'image_path' => $banner->image_path,
                'link_url' => $banner->link_url,
            ]);
        }

        // add/update by tanmay das 01-11-26: homepage "Latest Properties" -- the properties admin marked on
        // admin/homepage-properties, in their order number (max 6, approved + not rented).
        $featuredProperties = \App\Http\Controllers\Admin\HomepagePropertyController::forHomepage();

        $legalPages = \App\Support\LegalPages::all(); // add/update by tanmay das 06-11-26: footer legal popups

        return view('frontend.index', compact('allSlides', 'ads', 'banners', 'featuredProperties', 'logoAds', 'c', 'legalPages'));
    }
}