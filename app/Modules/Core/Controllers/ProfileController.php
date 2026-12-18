<?php

namespace App\Modules\Core\Controllers;

use App\Http\Controllers\Controller;
use App\Models\User;
use App\Modules\Core\Services\PrivateFileService;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\Rules\Password;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\Response;

class ProfileController extends Controller
{
    public function show(Request $request): View
    {
        $user = $request->user()->load(['category', 'profile', 'roles']);

        return view('core.profile.show', compact('user'));
    }

    public function editPassword(): View
    {
        return view('auth.change-password');
    }

    public function updatePassword(Request $request): RedirectResponse
    {
        $request->validate([
            'current_password' => ['required', 'current_password'],
            'password' => ['required', 'string', Password::min(8), 'confirmed', 'different:current_password'],
        ], [
            'current_password.current_password' => 'Password saat ini tidak sesuai.',
            'password.different' => 'Password baru harus berbeda dari password saat ini.',
        ]);

        $user = $request->user();
        $wasTemp = $user->must_change_password;

        $user->forceFill([
            'password' => Hash::make($request->string('password')->toString()),
            'must_change_password' => false,
            'temp_password_expires_at' => null,
        ])->save();

        AuditLogger::log('core', $wasTemp ? 'auth.temp_password_changed' : 'auth.password_changed', $user);

        return redirect()
            ->route('dashboard')
            ->with('success', 'Password berhasil diperbarui.');
    }

    public function keepTemporaryPassword(Request $request): RedirectResponse
    {
        $user = $request->user();

        if ($user->must_change_password) {
            $user->forceFill([
                'must_change_password' => false,
                'temp_password_expires_at' => null,
            ])->save();

            AuditLogger::log('core', 'auth.temp_password_kept', $user);
        }

        return redirect()
            ->route('dashboard')
            ->with('success', 'Anda melanjutkan dengan password yang ada. Anda tetap dapat mengubah password kapan saja melalui menu Pengaturan Password.');
    }

    public function streamPhoto(Request $request, User $user, PrivateFileService $files): Response
    {
        $viewer = $request->user();
        abort_unless(
            $viewer->id === $user->id || $viewer->can('users.view') || $viewer->can('drivers.manage'),
            403
        );

        $photoPath = $user->profile?->photo_path;
        abort_if(! $photoPath, 404);

        return $files->streamInline($photoPath, 'image/jpeg', 'profil-'.$user->username.'.jpg', true);
    }
}
