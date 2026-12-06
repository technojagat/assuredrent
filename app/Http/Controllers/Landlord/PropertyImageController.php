<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\PropertyImage;
use Illuminate\Http\Request;

class PropertyImageController extends Controller
{
    public function update(Request $request, PropertyImage $image)
    {
        // Ensure the current user owns the parent property
        if ($image->property?->user_id !== auth()->id()) {
            abort(403, 'Unauthorized');
        }

        $request->validate([
            'description' => ['nullable', 'string', 'max:1000'],
        ]);

        $image->update(['description' => $request->input('description')]);

        return response()->json(['status' => 'ok', 'message' => 'Description updated']);
    }

    public function destroy(PropertyImage $image)
    {
        // Ensure the current user owns the parent property
        if ($image->property?->user_id !== auth()->id()) {
            abort(403, 'Unauthorized');
        }

        // Delete physical file from public/
        if ($image->image_path) {
            $fullPath = public_path(ltrim($image->image_path, '/'));
            if (is_file($fullPath)) {
                @unlink($fullPath); // suppress warning if already missing
            }
        }

        // Delete DB record
        $property = $image->property;
        $image->delete();

        // add/update by tanmay das 07-10-26: deleting the cover promotes the next image
        $property?->ensureCoverImage();

        return response()->json(['status' => 'ok', 'message' => 'Image deleted']);
    }
}
