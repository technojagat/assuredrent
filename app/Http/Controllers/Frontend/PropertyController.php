<?php

namespace App\Http\Controllers\Frontend;

use App\Http\Controllers\Admin\HomepagePropertyController;
use App\Http\Controllers\Controller;
use App\Support\StoredFile;

// add/update by tanmay das 01-11-26: public (no login) details page for a property shown on the homepage.
// Basic listing information only -- no documents (lease agreement) and no landlord details.
class PropertyController extends Controller
{
    public function show(int $id)
    {
        // Only what admin put on the homepage, and still approved + not rented. Anything else is a 404,
        // so a guest can't browse other listings by changing the id.
        $property = HomepagePropertyController::eligible()
            ->where('show_on_home', true)
            ->with('images')
            ->findOrFail($id);

        // Photos whose file is actually on disk (cover first -- images() is ordered cover-first).
        $photos = $property->images
            ->filter(fn ($img) => StoredFile::exists($img->image_path))
            ->map(fn ($img) => asset('public/' . $img->image_path))
            ->values();

        $user = auth()->user();
        $isTenant = $user && $user->role === 'tenant';

        return view('frontend.property-show', compact('property', 'photos', 'isTenant', 'user'));
    }
}
