<?php

namespace App\Http\Controllers\Tenant;

use App\Http\Controllers\Controller;
use App\Models\TenantReference;

class TenantReferenceController extends Controller
{
    public function destroy(TenantReference $reference)
    {
        // Ensure the reference belongs to the logged-in user
        if ($reference->user_id !== auth()->id()) {
            abort(403, 'Unauthorized');
        }

        // If there’s an uploaded reference file, delete it from public/
        if ($reference->reference_file) {
            $fullPath = public_path(ltrim($reference->reference_file, '/'));
            if (is_file($fullPath)) {
                @unlink($fullPath); // suppress warning if file missing
            }
        }

        $reference->delete();

        return back()->with('success', 'Reference deleted.');
    }
}
