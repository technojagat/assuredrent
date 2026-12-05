<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use App\Models\User;
use App\Models\Role;
use App\Support\AdminAccess;

class UserController extends Controller
{
    public function index(Request $request)
    {
        // add/update by tanmay das 19-10-26: two tabs -- "Tenants & Landlords" (default) and "System Users" (admin and
        // any other role). Admins used to be excluded from this page entirely. The keyword / status filters apply to
        // both tabs and to their counts; the role filter only accepts roles that belong to the open tab.
        $platformRoles = ['tenant', 'landlord'];
        $tab = $request->input('tab') === 'system' ? 'system' : 'platform';
        $systemRoles = User::withTrashed()->whereNotIn('role', $platformRoles)->distinct()->orderBy('role')->pluck('role')
            ->merge(Role::pluck('name'))->unique()->sort()->values()->all(); // add/update by tanmay das 19-10-26: roles with no users yet too
        $roleLabels = Role::pluck('display_name', 'name')->all();
        $tabRoles = $tab === 'system' ? $systemRoles : $platformRoles;
        $role = in_array($request->input('role'), $tabRoles, true) ? $request->input('role') : null;

        $filtered = function () use ($request) {
            $q = User::withTrashed();
            if ($request->filled('status')) {
                if ($request->status === 'deleted') {
                    $q->onlyTrashed()->where('status', 'deleted');
                } else {
                    $q->where('status', $request->status); // was applied twice
                }
            }
            if ($request->filled('keyword')) {
                $q->where(function ($w) use ($request) {
                    $w->where('name', 'like', "%{$request->keyword}%")
                      ->orWhere('email', 'like', "%{$request->keyword}%");
                });
            }
            return $q;
        };

        $tabCounts = [
            'platform' => $filtered()->whereIn('role', $platformRoles)->count(),
            'system'   => $filtered()->whereNotIn('role', $platformRoles)->count(),
        ];

        $query = $filtered()
            ->when($tab === 'system', fn ($q) => $q->whereNotIn('role', $platformRoles), fn ($q) => $q->whereIn('role', $platformRoles))
            ->when($role, fn ($q) => $q->where('role', $role))
            ->orderBy('created_at', 'desc');

        $users = $query->paginate(10)->withQueryString();

        $tenantIds   = $users->where('role','tenant')->pluck('id');
        $landlordIds = $users->where('role','landlord')->pluck('id');

        // Pull aggregates
        $tenantAgg = DB::table('tenant_ratings')
            ->select('tenant_id', DB::raw('AVG(rating) as avg_rating'), DB::raw('COUNT(*) as ratings_count'))
            ->whereIn('tenant_id', $tenantIds)
            ->groupBy('tenant_id')
            ->get()->keyBy('tenant_id');

        $landlordAgg = DB::table('landlord_ratings')
            ->select('landlord_id', DB::raw('AVG(rating) as avg_rating'), DB::raw('COUNT(*) as ratings_count'))
            ->whereIn('landlord_id', $landlordIds)
            ->groupBy('landlord_id')
            ->get()->keyBy('landlord_id');

        // add/update by tanmay das 28-10-26: users with an agreement number on any application (as tenant, or as the
        // landlord of the property) can't be deleted -- one query each for the page
        $lockedIds = self::agreementLockedIds($users->getCollection()->pluck('id')->all());

        // Attach synthetic attributes for blade
        $users->getCollection()->transform(function ($u) use ($tenantAgg, $landlordAgg, $lockedIds) {
            $u->has_agreement = in_array($u->id, $lockedIds, true); // add/update by tanmay das 28-10-26
            if ($u->role === 'tenant' && isset($tenantAgg[$u->id])) {
                $u->avg_rating = (float) $tenantAgg[$u->id]->avg_rating;
                $u->ratings_count = (int) $tenantAgg[$u->id]->ratings_count;
            } elseif ($u->role === 'landlord' && isset($landlordAgg[$u->id])) {
                $u->avg_rating = (float) $landlordAgg[$u->id]->avg_rating;
                $u->ratings_count = (int) $landlordAgg[$u->id]->ratings_count;
            } else {
                $u->avg_rating = null;
                $u->ratings_count = 0;
            }
            return $u;
        });


        return view('admin.users.index', compact('users', 'tab', 'tabCounts', 'tabRoles', 'role', 'roleLabels'));
    }

    public function updateStatus(Request $request, User $user)
    {
        if ($user->id === auth()->id()) {
            return response()->json(['error' => 'You cannot change your own status.'], 403);
        };
        if ($denied = $this->denySystemUser($user)) {
            return $denied;
        }
        $request->validate([
            'status' => 'required|in:active,suspended,archived'
        ]);

        $user->update(['status' => $request->status]);

        return response()->json(['success' => true]);
    }

    public function destroy(User $user)
    {
        if ($user->id === auth()->id()) {
            return response()->json(['error' => 'You cannot delete your own account.'], 403);
        };
        if ($denied = $this->denySystemUser($user)) {
            return $denied;
        }
        if ($denied = $this->denyAgreementUser($user)) { // add/update by tanmay das 28-10-26
            return $denied;
        }
        $user->status = 'deleted';  // ✅ Set status first
        $user->save();

        $user->delete(); // ✅ Then soft delete

        return response()->json(['success' => true]);
    }


    public function restore($id)
    {
        $user = User::withTrashed()->findOrFail($id);
        if ($denied = $this->denySystemUser($user)) {
            return $denied;
        }
        $user->restore();
        return response()->json(['success' => true]);
    }

    public function forceDelete($id)
    {
        // add/update by tanmay das 19-10-26: load the user first -- $user was read before it existed, so this always failed
        $user = User::withTrashed()->findOrFail($id);
        if ($user->id === auth()->id()) {
            return response()->json(['error' => 'You cannot force delete your own account.'], 403);
        }
        if ($denied = $this->denySystemUser($user)) {
            return $denied;
        }
        if ($denied = $this->denyAgreementUser($user)) { // add/update by tanmay das 28-10-26
            return $denied;
        }
        $user->forceDelete();

        return response()->json(['success' => true]);
    }

    /**
     * add/update by tanmay das 28-10-26: ids (from $ids) of users who have an agreement number on any application --
     * as the tenant, or as the landlord who owns the property. Such users can't be deleted or force-deleted.
     */
    public static function agreementLockedIds(array $ids): array
    {
        if (empty($ids)) {
            return [];
        }

        $tenants = DB::table('tenant_applications')
            ->whereIn('tenant_id', $ids)
            ->whereNotNull('agreement_id')
            ->distinct()->pluck('tenant_id');

        $landlords = DB::table('tenant_applications as ta')
            ->join('properties as p', 'p.id', '=', 'ta.property_id')
            ->whereIn('p.user_id', $ids)
            ->whereNotNull('ta.agreement_id')
            ->distinct()->pluck('p.user_id');

        return $tenants->merge($landlords)->map(fn ($id) => (int) $id)->unique()->values()->all();
    }

    /** add/update by tanmay das 28-10-26: 403 JSON when the user has an agreement number (see agreementLockedIds). */
    private function denyAgreementUser(User $user)
    {
        if (in_array((int) $user->id, self::agreementLockedIds([(int) $user->id]), true)) {
            return response()->json([
                'error' => 'This user has a rental agreement (agreement number issued), so the account cannot be deleted.',
            ], 403);
        }

        return null;
    }

    /**
     * add/update by tanmay das 19-10-26: only the Super Admin may change, delete or restore a system (admin-panel)
     * user -- otherwise a role allowed the Users pages could suspend or delete the Super Admin.
     */
    private function denySystemUser(User $user)
    {
        if (!in_array($user->role, AdminAccess::PLATFORM_ROLES, true) && !AdminAccess::isSuperAdmin(auth()->user())) {
            return response()->json(['error' => 'Only the Super Admin can change system users.'], 403);
        }
        return null;
    }

}
