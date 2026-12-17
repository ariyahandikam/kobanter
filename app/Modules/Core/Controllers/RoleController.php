<?php

namespace App\Modules\Core\Controllers;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::with('permissions')->withCount('users')->orderBy('name')->get();
        $permissions = Permission::orderBy('name')->get()->groupBy(fn ($p) => explode('.', $p->name)[0]);

        return view('core.roles.index', compact('roles', 'permissions'));
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        if ($role->name === 'Super Admin') {
            return back()->with('warning', 'Super Admin selalu memiliki seluruh hak akses sistem.');
        }

        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $old = $role->permissions->pluck('name')->all();
        $new = $validated['permissions'] ?? [];

        $role->syncPermissions($new);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        AuditLogger::log('core', 'role.permissions_updated', $role, ['permissions' => $old], ['permissions' => $new]);

        return back()->with('success', "Hak akses untuk role {$role->name} berhasil diperbarui.");
    }
}
