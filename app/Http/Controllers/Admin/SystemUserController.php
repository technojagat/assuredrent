<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Role;
use App\Models\User;
use App\Support\AdminAccess;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;

/**
 * add/update by tanmay das 19-10-26: add / edit admin-panel users (Super Admin only -- AdminAccess::SUPER_ONLY).
 * They sign in on the admin login page with email + password and see only the menus their role allows.
 * Listing, status changes and delete stay on admin/users (System Users tab).
 */
class SystemUserController extends Controller
{
    public function create()
    {
        return view('admin.system_users.form', ['user' => new User(['status' => 'active']), 'roles' => Role::orderByDesc('is_locked')->orderBy('display_name')->get()]);
    }

    public function store(Request $request)
    {
        $data = $this->validated($request);

        $parts = preg_split('/\s+/', trim($data['name']), 2);
        $user = User::create([
            'name'        => $data['name'],
            'first_name'  => $parts[0] ?? $data['name'],
            'last_name'   => $parts[1] ?? null,
            'email'       => $data['email'],
            'mobile'      => $data['mobile'] ?? null,
            'role'        => $data['role'],
            'status'      => $data['status'],
            'password'    => Hash::make($data['password']),
            'is_verified' => 1,
            // users.country/province/city are NOT NULL with no default; a system user has no address
            'country'     => '',
            'province'    => '',
            'city'        => '',
        ]);
        $user->forceFill(['email_verified_at' => now()])->save();

        return redirect()->route('admin.users.index', ['tab' => 'system'])
            ->with('success', "System user {$user->name} added. They can sign in on the admin login page.");
    }

    public function edit(User $user)
    {
        $this->ensureSystemUser($user);

        return view('admin.system_users.form', ['user' => $user, 'roles' => Role::orderByDesc('is_locked')->orderBy('display_name')->get()]);
    }

    public function update(Request $request, User $user)
    {
        $this->ensureSystemUser($user);
        $data = $this->validated($request, $user);

        // your own role / status can't be changed here -- you could lock yourself out
        if ($user->id === auth()->id()) {
            $data['role'] = $user->role;
            $data['status'] = $user->status;
        }

        $parts = preg_split('/\s+/', trim($data['name']), 2);
        $user->fill([
            'name'       => $data['name'],
            'first_name' => $parts[0] ?? $data['name'],
            'last_name'  => $parts[1] ?? null,
            'email'      => $data['email'],
            'mobile'     => $data['mobile'] ?? null,
            'role'       => $data['role'],
            'status'     => $data['status'],
        ]);
        if (!empty($data['password'])) {
            $user->password = Hash::make($data['password']);
        }
        $user->save();

        return redirect()->route('admin.users.index', ['tab' => 'system'])->with('success', "System user {$user->name} saved.");
    }

    private function ensureSystemUser(User $user): void
    {
        abort_if(in_array($user->role, AdminAccess::PLATFORM_ROLES, true), 404);
    }

    private function validated(Request $request, ?User $user = null): array
    {
        return $request->validate([
            'name'     => ['required', 'string', 'max:191'],
            'email'    => ['required', 'email', 'max:191', Rule::unique('users', 'email')->ignore($user?->id)],
            'mobile'   => ['nullable', 'string', 'max:20'],
            'role'     => ['required', Rule::in(AdminAccess::systemRoleNames())],
            'status'   => ['required', Rule::in(['active', 'suspended'])],
            'password' => [$user ? 'nullable' : 'required', 'confirmed', Password::min(8)],
        ], [], ['role' => 'role']);
    }
}
