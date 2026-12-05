<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class UserRatingController extends Controller
{

	public function index(User $user, Request $request)
	{
	    abort_if(!in_array($user->role, ['tenant', 'landlord'], true), 404); // add/update by tanmay das 19-10-26: system users have no ratings

	    $perPage = 20;

	    if ($user->role === 'tenant') {
	        // Ratings given to this tenant by landlords
	        $ratings = DB::table('tenant_ratings as tr')
	            ->leftJoin('users as l', 'l.id', '=', 'tr.landlord_id')
	            ->select(
	                'tr.id',
	                'tr.rating',
	                DB::raw('tr.comment as remark'),   // 👈 alias comment → remark
	                'tr.created_at',
	                'l.name as rater_name',
	                'l.email as rater_email'
	            )
	            ->where('tr.tenant_id', $user->id)
	            ->orderByDesc('tr.created_at')
	            ->paginate($perPage);

	        $avg   = DB::table('tenant_ratings')->where('tenant_id', $user->id)->avg('rating');
	        $count = DB::table('tenant_ratings')->where('tenant_id', $user->id)->count();
	        $context = 'Tenant';
	    } else {
	        // Ratings given to this landlord by tenants
	        $ratings = DB::table('landlord_ratings as lr')
	            ->leftJoin('users as t', 't.id', '=', 'lr.tenant_id')
	            ->select(
	                'lr.id',
	                'lr.rating',
	                DB::raw('lr.comment as remark'),   // 👈 alias comment → remark
	                'lr.created_at',
	                't.name as rater_name',
	                't.email as rater_email'
	            )
	            ->where('lr.landlord_id', $user->id)
	            ->orderByDesc('lr.created_at')
	            ->paginate($perPage);

	        $avg   = DB::table('landlord_ratings')->where('landlord_id', $user->id)->avg('rating');
	        $count = DB::table('landlord_ratings')->where('landlord_id', $user->id)->count();
	        $context = 'Landlord';
	    }

	    return view('admin.users.ratings.index', [
	        'user'   => $user,
	        'context'=> $context,
	        'ratings'=> $ratings,
	        'avg'    => (float) ($avg ?? 0),
	        'count'  => (int) $count,
	    ]);
	}

}
