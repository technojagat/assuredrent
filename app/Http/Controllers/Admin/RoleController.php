<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Permission;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * add/update by tanmay das 19-10-26: Roles & Permissions (Super Admin only -- see AdminAccess::SUPER_ONLY).
 * A role is a set of ticked admin pages; its users see only those menus and can open only those URLs.
 */
class RoleController extends Controller
{
    public function index()
    {
        AdminAccess::sync(); // new admin routes appear on the editor without anyone running a command

        $roles = Role::withCount(['permissions', 'users'])->orderByDesc('is_locked')->orderBy('display_name')->get();
        $totalPermissions = Permission::count();

        return view('admin.roles.index', compact('roles', 'totalPermissions'));
    }

    public function create()
    {
        AdminAccess::sync();

        return view('admin.roles.form', ['role' => new Role(), 'groups' => $this->groups(), 'checked' => []]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $role = DB::transaction(function () use ($data) {
            $role = Role::create([
                'name'         => $data['name'],
                'display_name' => $data['display_name'],
                'description'  => $data['description'] ?? null,
                'is_locked'    => false,
            ]);
            $role->permissions()->sync($data['permissions'] ?? []);
            return $role;
        });
        AdminAccess::flush();

        return redirect()->route('admin.roles.index')
            ->with('success', "Role \"{$role->display_name}\" added with " . count($data['permissions'] ?? []) . ' page(s) allowed.');
    }

    public function edit(Role $role)
    {
        abort_if($role->is_locked, 403, 'The Super Admin role always has full access and cannot be edited.');
        AdminAccess::sync();

        return view('admin.roles.form', [
            'role'    => $role,
            'groups'  => $this->groups(),
            'checked' => $role->permissions()->pluck('permissions.id')->all(),
        ]);
    }

    public function update(Request $request, Role $role)
    {
        abort_if($role->is_locked, 403, 'The Super Admin role cannot be edited.');
        $data = $this->validated($request, $role);

        DB::transaction(function () use ($role, $data) {
            $old = $role->name;
            $role->update([
                'name'         => $data['name'],
                'display_name' => $data['display_name'],
                'description'  => $data['description'] ?? null,
            ]);
            if ($old !== $role->name) {
                User::withTrashed()->where('role', $old)->update(['role' => $role->name]); // keep its users on it
            }
            $role->permissions()->sync($data['permissions'] ?? []);
        });
        AdminAccess::flush();

        return redirect()->route('admin.roles.index')
            ->with('success', "Role \"{$role->display_name}\" saved with " . count($data['permissions'] ?? []) . ' page(s) allowed.');
    }

    public function destroy(Role $role)
    {
        abort_if($role->is_locked, 403, 'The Super Admin role cannot be deleted.');

        $users = User::withTrashed()->where('role', $role->name)->count();
        if ($users > 0) {
            return back()->with('error', "\"{$role->display_name}\" still has {$users} user(s). Move them to another role first.");
        }

        $role->delete(); // permission_role rows cascade
        AdminAccess::flush();

        return redirect()->route('admin.roles.index')->with('success', "Role \"{$role->display_name}\" deleted.");
    }

    public function sync()
    {
        [$added, $removed] = AdminAccess::sync();

        return redirect()->route('admin.roles.index')
            ->with('success', "Admin pages synced: {$added} new, {$removed} removed.");
    }

    /** permissions grouped by sidebar menu, in sidebar order */
    private function groups()
    {
        return Permission::orderBy('sort')->orderBy('route_name')->get()->groupBy('menu');
    }

    private function validated(Request $request, ?Role $role = null): array
    {
        // the slug is derived from the display name when left blank
        $request->merge(['name' => Str::slug($request->input('name') ?: $request->input('display_name'), '_')]);

        return $request->validate([
            'display_name'  => ['required', 'string', 'max:100'],
            'name'          => [
                'required', 'string', 'max:50', 'regex:/^[a-z0-9_]+$/',
                Rule::notIn(array_merge(AdminAccess::PLATFORM_ROLES, [AdminAccess::SUPER_ROLE])),
                Rule::unique('roles', 'name')->ignore($role?->id),
            ],
            'description'   => ['nullable', 'string', 'max:255'],
            'permissions'   => ['nullable', 'array'],
            'permissions.*' => ['integer', 'exists:permissions,id'],
        ], [
            'name.not_in' => 'That role name is reserved.',
            'name.unique' => 'A role with this name already exists.',
            'name.regex'  => 'Use letters, numbers and underscores only.',
        ], ['display_name' => 'role name', 'name' => 'role key']);
    }
}
