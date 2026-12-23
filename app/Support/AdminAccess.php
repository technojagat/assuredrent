<?php

namespace App\Support;

use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Str;

/**
 * add/update by tanmay das 19-10-26: who may open which admin page.
 *
 *  - "admin" (Super Admin) may open everything.
 *  - Any other role stored in `roles` is a system role: it may open an admin route only when that route's permission is
 *    ticked for the role (permission_role). tenant / landlord never get into the admin panel.
 *  - Every named route behind the `admin.panel` middleware is a permission. sync() writes them to `permissions`, grouped
 *    by the sidebar menu they belong to, so a newly added admin URL shows up on the role editor automatically.
 *  - Managing roles and system users is Super Admin only (SUPER_ONLY): otherwise a role that could edit roles could
 *    grant itself everything.
 */
class AdminAccess
{
    public const SUPER_ROLE = 'admin';
    public const PLATFORM_ROLES = ['tenant', 'landlord'];

    /** Routes every panel user may open (logging out, the "no access" page). */
    public const ALWAYS_ALLOWED = ['admin.logout', 'admin.no-access'];

    /** Route-name prefixes only the Super Admin may open; never listed as permissions. */
    // add/update by tanmay das 11-12-26: admin.system. (database migration runner) is Super Admin only too
    public const SUPER_ONLY = ['admin.roles.', 'admin.system-users.', 'admin.system.'];

    /**
     * Route-name prefix => sidebar menu, in sidebar order. Longest matching prefix wins, so more specific prefixes
     * (e.g. admin.properties.applicants) can sit beside broader ones (admin.properties.).
     */
    public const MENUS = [
        'admin.dashboard'               => 'Dashboard',
        'admin.notifications.'          => 'Notifications',
        'admin.sponsors.'               => 'Sponsors & Ads',
        'admin.ads.'                    => 'Sponsors & Ads',
        'admin.users.'                  => 'Users',
        'admin.properties.applicants'   => 'Property Applications',
        'admin.properties.applications' => 'Landlord Properties',
        'admin.properties.'             => 'Landlord Properties',
        'admin.homepage-properties.'    => 'Landlord Properties', // add/update by tanmay das 01-11-26
        'admin.applications.background.' => 'Background Check',
        'admin.applications.'           => 'Property Applications',
        'admin.tenant.applications.'    => 'Tenant Profiles',
        'admin.landlord.profiles.'      => 'Landlord Profiles', // add/update by tanmay das 30-11-26
        'admin.kyc_reviews.'            => 'Tenant KYC',
        'admin.background.'             => 'Background Check',
        'admin.jurisdiction.'           => 'Background Check',
        'admin.income_verifications.'   => 'Income Verification',
        'admin.financial.'              => 'Income Verification',
        'admin.inverite-diagnostics'    => 'Income Verification',
        'admin.criminal_record_checks.' => 'Criminal Record Check', // add/update by tanmay das 11-12-26
        'admin.rent_payment_reports.'   => 'Rent Payment Reporting', // add/update by tanmay das 22-12-26
        'admin.complaints.landlord.'    => 'Complaints',
        'admin.complaints.tenant.'      => 'Complaints',
        'admin.banners.'                => 'Banners',
        'admin.tickets.'                => 'Support Tickets',
        'admin.payments.'               => 'Billing & Payments',
        'admin.sample-forms.'           => 'Helpful',
        'admin.required-documents.'     => 'Acknowledgement Details',
        'admin.lease-forms.'            => 'Acknowledgement Details',
        'admin.relationships.'          => 'Reference Relations',
        'admin.legal-pages.'            => 'Legal Pages', // add/update by tanmay das 06-11-26
        'admin.settings.credibled'      => 'Credibled API', // add/update by tanmay das 12-12-26
        'admin.settings.'               => 'Settings',
        'admin.backup.'                 => 'Settings',
    ];

    /** Menus in sidebar order (the role editor lists them this way). */
    public const MENU_ORDER = [
        'Dashboard', 'Banners', 'Notifications', 'Sponsors & Ads', 'Users', 'Landlord Properties', 'Property Applications', 'Tenant Profiles', 'Landlord Profiles',
        'Tenant KYC', 'Background Check', 'Income Verification', 'Criminal Record Check', 'Rent Payment Reporting', 'Complaints', 'Support Tickets', // add/update by tanmay das 22-12-26: Rent Payment Reporting
        'Billing & Payments', 'Helpful', 'Acknowledgement Details', 'Reference Relations', 'Legal Pages', 'Credibled API', 'Settings', // add/update by tanmay das 12-12-26: Credibled API
    ];

    /** @var array<string, array<string, true>> role name => allowed route names, per request */
    private static array $memo = [];

    public static function isSuperAdmin(?User $user): bool
    {
        return $user && $user->role === self::SUPER_ROLE;
    }

    /** Super Admin, or a user whose role is one of the system roles in `roles`. */
    public static function isPanelUser(?User $user): bool
    {
        if (!$user || in_array($user->role, self::PLATFORM_ROLES, true)) {
            return false;
        }
        return self::isSuperAdmin($user) || in_array($user->role, self::systemRoleNames(), true);
    }

    /** @var string[]|null role names in `roles`, per request */
    private static ?array $roleNames = null;

    /** @return string[] */
    public static function systemRoleNames(): array
    {
        return self::$roleNames ??= Role::pluck('name')->all();
    }

    public static function isSuperOnly(string $routeName): bool
    {
        foreach (self::SUPER_ONLY as $prefix) {
            if (str_starts_with($routeName, $prefix)) {
                return true;
            }
        }
        return false;
    }

    /** May this user open the admin route with this name? */
    public static function allows(?User $user, ?string $routeName): bool
    {
        if (!self::isPanelUser($user)) {
            return false;
        }
        if (self::isSuperAdmin($user)) {
            return true;
        }
        if (!$routeName) {
            return false; // unnamed admin routes are Super Admin only
        }
        if (in_array($routeName, self::ALWAYS_ALLOWED, true)) {
            return true;
        }
        if (self::isSuperOnly($routeName)) {
            return false;
        }
        return isset(self::allowedRoutes($user->role)[$routeName]);
    }

    /** Shorthand for views: may the logged-in user open this route? */
    public static function can(string $routeName): bool
    {
        return self::allows(auth()->user(), $routeName);
    }

    /** True when the user may open at least one of these routes (for sidebar groups). */
    public static function canAny(array $routeNames): bool
    {
        foreach ($routeNames as $name) {
            if (self::can($name)) {
                return true;
            }
        }
        return false;
    }

    /** Where to send a panel user after login: the dashboard if allowed, else their first permitted list page. */
    public static function homeUrl(User $user): string
    {
        if (self::allows($user, 'admin.dashboard')) {
            return route('admin.dashboard');
        }
        $first = Permission::whereIn('route_name', array_keys(self::allowedRoutes($user->role)))
            ->where('route_name', 'like', '%.index')
            ->orderBy('sort')->value('route_name');
        if ($first && Route::has($first)) {
            try {
                return route($first);
            } catch (\Throwable $e) {
                // a route that needs parameters can't be a landing page
            }
        }
        return route('admin.no-access');
    }

    /** @return array<string, true> */
    private static function allowedRoutes(string $role): array
    {
        if (!array_key_exists($role, self::$memo)) {
            self::$memo[$role] = DB::table('permission_role')
                ->join('roles', 'roles.id', '=', 'permission_role.role_id')
                ->join('permissions', 'permissions.id', '=', 'permission_role.permission_id')
                ->where('roles.name', $role)
                ->pluck('permissions.route_name')
                ->flip()->map(fn () => true)->all();
        }
        return self::$memo[$role];
    }

    /** Forget the per-request cache (after a role's permissions are saved). */
    public static function flush(): void
    {
        self::$memo = [];
        self::$roleNames = null;
    }

    public static function menuFor(string $routeName): string
    {
        $best = null;
        foreach (self::MENUS as $prefix => $menu) {
            if (str_starts_with($routeName, $prefix) && ($best === null || strlen($prefix) > strlen($best))) {
                $best = $prefix;
            }
        }
        return $best ? self::MENUS[$best] : 'Other';
    }

    /** "admin.complaints.landlord.reject" -> "Landlord · Reject" (readable label for the role editor) */
    public static function labelFor(string $routeName): string
    {
        $parts = explode('.', $routeName);
        array_shift($parts); // "admin"
        $action = array_pop($parts) ?? '';
        $verbs = [
            'index' => 'View list', 'show' => 'View details', 'create' => 'Open add form', 'store' => 'Add',
            'edit' => 'Open edit form', 'update' => 'Save changes', 'destroy' => 'Delete', 'approve' => 'Approve',
            'reject' => 'Reject', 'download' => 'Download',
        ];
        $verb = $verbs[$action] ?? Str::headline(str_replace(['-', '_'], ' ', $action));
        $context = collect($parts)->map(fn ($p) => Str::headline(str_replace(['-', '_'], ' ', $p)))->implode(' › ');
        return $context !== '' ? "$context · $verb" : $verb;
    }

    /**
     * Write every named admin route (behind the `admin.panel` middleware) to `permissions`, and drop permissions whose
     * route no longer exists. Super-Admin-only and always-allowed routes are skipped. Returns [added, removed].
     */
    public static function sync(): array
    {
        $menuOrder = self::MENU_ORDER;
        $seen = [];
        $added = 0;

        foreach (Route::getRoutes() as $route) {
            $name = $route->getName();
            if (!$name || !in_array('admin.panel', $route->gatherMiddleware(), true)) {
                continue;
            }
            if (in_array($name, self::ALWAYS_ALLOWED, true) || self::isSuperOnly($name)) {
                continue;
            }
            $menu = self::menuFor($name);
            $menuIndex = array_search($menu, $menuOrder, true);
            $sort = ($menuIndex === false ? 99 : $menuIndex) * 100 + (str_ends_with($name, '.index') ? 0 : 1);

            $perm = Permission::firstOrNew(['route_name' => $name]);
            $added += $perm->exists ? 0 : 1;
            $perm->fill(['menu' => $menu, 'label' => self::labelFor($name), 'sort' => $sort])->save();
            $seen[] = $name;
        }

        $removed = $seen ? Permission::whereNotIn('route_name', $seen)->delete() : 0;
        self::flush();

        return [$added, $removed];
    }
}
