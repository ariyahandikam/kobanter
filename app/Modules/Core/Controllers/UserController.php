<?php

namespace App\Modules\Core\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Models\UserCategory;
use App\Modules\Core\Models\UserProfile;
use App\Modules\Core\Services\PasswordProvisioningService;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Spatie\Permission\Models\Role;

class UserController extends Controller
{
    public function index(Request $request): View
    {
        $query = User::query()->with(['category', 'roles']);

        if ($search = trim((string) $request->input('q'))) {
            $query->where(function ($q) use ($search) {
                $q->where('name', 'like', "%{$search}%")
                    ->orWhere('username', 'like', "%{$search}%")
                    ->orWhere('identity_number', 'like', "%{$search}%")
                    ->orWhere('phone', 'like', "%{$search}%");
            });
        }

        if ($categoryId = $request->input('category_id')) {
            $query->where('user_category_id', $categoryId);
        }

        if ($status = $request->input('status')) {
            $query->where('status', $status);
        }

        $users = $query->orderBy('name')->paginate(15)->withQueryString();
        $categories = UserCategory::orderBy('name')->get();
        $pendingRegCount = \App\Modules\Core\Models\RegistrationRequest::where('status', 'pending')->count();

        return view('core.users.index', compact('users', 'categories', 'pendingRegCount'));
    }

    public function create(): View
    {
        $categories = UserCategory::where('is_active', true)->orderBy('name')->get();
        $roles = Role::orderBy('name')->get();

        return view('core.users.create', compact('categories', 'roles'));
    }

    public function store(Request $request, PasswordProvisioningService $passwords): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:60', 'alpha_dash', Rule::unique('users', 'username')],
            'identity_number' => ['nullable', 'string', 'max:50', Rule::unique('users', 'identity_number')],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')],
            'user_category_id' => ['required', 'exists:user_categories,id'],
            'role' => ['required', 'exists:roles,name'],
            'password_mode' => ['required', Rule::in(['temp', 'manual'])],
            'password' => ['nullable', 'required_if:password_mode,manual', 'string', Password::min(8), 'confirmed'],
        ]);

        if ($validated['role'] === 'Super Admin' && ! $request->user()->hasRole('Super Admin')) {
            abort(403, 'Hanya Super Admin yang dapat menetapkan role Super Admin.');
        }

        $tempPlain = null;

        $user = DB::transaction(function () use ($validated, $passwords, &$tempPlain) {
            $user = User::create([
                'username' => Str::lower($validated['username']),
                'identity_number' => ($validated['identity_number'] ?? null) ?: null,
                'name' => $validated['name'],
                'phone' => ($validated['phone'] ?? null) ?: null,
                'email' => ($validated['email'] ?? null) ?: null,
                'password' => $validated['password_mode'] === 'manual'
                    ? Hash::make($validated['password'])
                    : Hash::make(Str::random(32)),
                'user_category_id' => $validated['user_category_id'],
                'status' => 'active',
                'must_change_password' => $validated['password_mode'] === 'temp',
            ]);

            $user->syncRoles([$validated['role']]);
            UserProfile::create(['user_id' => $user->id, 'joined_at' => now()->toDateString()]);

            AuditLogger::log('core', 'user.created', $user, null, [
                'username' => $user->username,
                'role' => $validated['role'],
                'user_category_id' => $user->user_category_id,
            ]);

            if ($validated['password_mode'] === 'temp') {
                $tempPlain = $passwords->issueTemporaryPassword($user, 'user.created_temp_password');
            }

            return $user;
        });

        $redirect = redirect()
            ->route('users.show', $user)
            ->with('success', "Pengguna {$user->name} berhasil dibuat.");

        if ($tempPlain !== null) {
            $redirect->with('temp_password_once', $tempPlain)
                ->with('temp_password_user', "{$user->name} ({$user->username})")
                ->with('temp_password_info', PasswordProvisioningService::flashPayload($user, $tempPlain));
        }

        return $redirect;
    }

    public function show(User $user): View
    {
        $user->load(['category', 'profile', 'roles', 'deactivatedByUser']);

        return view('core.users.show', compact('user'));
    }

    public function edit(User $user): View
    {
        $user->load(['profile', 'roles']);
        $categories = UserCategory::orderBy('name')->get();
        $roles = Role::orderBy('name')->get();

        return view('core.users.edit', compact('user', 'categories', 'roles'));
    }

    public function update(Request $request, User $user): RedirectResponse
    {
        $validated = $request->validate([
            'username' => ['required', 'string', 'min:3', 'max:60', 'alpha_dash', Rule::unique('users', 'username')->ignore($user->id)],
            'identity_number' => ['nullable', 'string', 'max:50', Rule::unique('users', 'identity_number')->ignore($user->id)],
            'name' => ['required', 'string', 'max:150'],
            'phone' => ['nullable', 'string', 'max:30'],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('users', 'email')->ignore($user->id)],
            'user_category_id' => ['required', 'exists:user_categories,id'],
            'role' => ['required', 'exists:roles,name'],
        ]);

        if ($validated['role'] === 'Super Admin' && ! $request->user()->hasRole('Super Admin')) {
            abort(403, 'Hanya Super Admin yang dapat menetapkan role Super Admin.');
        }

        $old = [
            'username' => $user->username,
            'identity_number' => $user->identity_number,
            'name' => $user->name,
            'user_category_id' => $user->user_category_id,
            'roles' => $user->getRoleNames()->all(),
        ];

        $user->update([
            'username' => Str::lower($validated['username']),
            'identity_number' => $validated['identity_number'] ?: null,
            'name' => $validated['name'],
            'phone' => $validated['phone'] ?: null,
            'email' => $validated['email'] ?: null,
            'user_category_id' => $validated['user_category_id'],
        ]);

        $user->syncRoles([$validated['role']]);

        AuditLogger::log('core', 'user.updated', $user, $old, [
            'username' => $user->username,
            'identity_number' => $user->identity_number,
            'name' => $user->name,
            'user_category_id' => $user->user_category_id,
            'roles' => [$validated['role']],
        ]);

        return redirect()
            ->route('users.show', $user)
            ->with('success', 'Data pengguna berhasil diperbarui.');
    }

    public function toggleStatus(Request $request, User $user): RedirectResponse
    {
        if ($user->id === $request->user()->id) {
            return back()->with('error', 'Anda tidak dapat menonaktifkan akun Anda sendiri.');
        }

        $oldStatus = $user->status;
        $newStatus = $oldStatus === 'active' ? 'inactive' : 'active';

        $user->forceFill([
            'status' => $newStatus,
            'deactivated_at' => $newStatus === 'inactive' ? now() : null,
            'deactivated_by' => $newStatus === 'inactive' ? $request->user()->id : null,
        ])->save();

        AuditLogger::log('core', 'user.status_changed', $user, ['status' => $oldStatus], ['status' => $newStatus]);

        $label = $newStatus === 'active' ? 'diaktifkan kembali' : 'dinonaktifkan';

        return back()->with('success', "Akun {$user->name} berhasil {$label}.");
    }

    public function resetPassword(Request $request, User $user, PasswordProvisioningService $passwords): RedirectResponse
    {
        $plain = $passwords->issueTemporaryPassword($user, 'user.password_reset_by_admin');

        return back()
            ->with('success', "Password sementara baru untuk {$user->name} telah diterbitkan.")
            ->with('temp_password_once', $plain)
            ->with('temp_password_user', "{$user->name} ({$user->username})")
            ->with('temp_password_info', PasswordProvisioningService::flashPayload($user, $plain));
    }
}
