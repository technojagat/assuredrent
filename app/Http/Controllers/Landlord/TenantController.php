<?php

namespace App\Http\Controllers\Landlord;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Models\TenantApplication;
use Illuminate\Http\Request;

class TenantController extends Controller
{
    public function index(Request $request)
	{
	    $query = User::where('role', 'tenant')
	                ->where('status', 'active');

	    if ($request->filled('name')) {
	        $query->where('name', 'like', '%' . $request->name . '%');
	    }

	    if ($request->filled('email')) {
	        $query->where('email', 'like', '%' . $request->email . '%');
	    }

	    // Add more filters if needed

	    $tenants = $query->paginate(10);

	    return view('landlord.tenants.index', compact('tenants'));
	}


    public function show(User $tenant)
    {
        return view('landlord.tenants.show', compact('tenant'));
    }

    public function application(User $tenant)
	{
	    $application = $tenant->tenantApplication()->with('references')->first();

	    return view('landlord.tenants.application', compact('tenant', 'application'));
	}
}

