<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\PropertyCommunication;
use App\Models\TenantApplication;
use Illuminate\Http\Request;

class PropertyCommunicationController extends Controller
{
    // POST /landlord/applications/{application}/communications
    public function store(Request $request, TenantApplication $application)
    {
        if ($application->property?->user_id !== auth()->id()) abort(403);

        $data = $request->validate(['remarks'=>['required','string','max:5000']]);

        PropertyCommunication::create([
            'property_id' => $application->property_id,
            'tenant_application_id' => $application->id,
            'remarks' => $data['remarks'],
            'created_at' => now(),
        ]);

        return back()->with('success','Message added.');
    }
}
