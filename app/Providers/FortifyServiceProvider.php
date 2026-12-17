<?php

namespace App\Providers;

use App\Models\User;
use App\Support\AuditLogger;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Illuminate\Validation\Rules\Password;
use Illuminate\Validation\ValidationException;
use Laravel\Fortify\Contracts\ResetsUserPasswords;
use Laravel\Fortify\Fortify;

class FortifyServiceProvider extends ServiceProvider
{
    public function register(): void
    {
        $this->app->singleton(ResetsUserPasswords::class, function () {
            return new class implements ResetsUserPasswords
            {
                public function reset(mixed $user, array $input): void
                {
                    Validator::make($input, [
                        'password' => ['required', 'string', Password::min(8), 'confirmed'],
                    ])->validate();

                    $user->forceFill([
                        'password' => Hash::make($input['password']),
                        'must_change_password' => false,
                        'temp_password_expires_at' => null,
                    ])->save();

                    AuditLogger::log('core', 'auth.password_reset_email', $user, null, null, $user->id);
                }
            };
        });
    }

    public function boot(): void
    {
        Fortify::loginView(fn () => view('auth.login'));
        Fortify::requestPasswordResetLinkView(fn () => view('auth.forgot-password'));
        Fortify::resetPasswordView(fn (Request $request) => view('auth.reset-password', ['request' => $request]));

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower((string) $request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        Fortify::authenticateUsing(function (Request $request) {
            $identifier = trim((string) $request->input(Fortify::username()));
            $password = (string) $request->input('password');

            $lowerIdentifier = Str::lower($identifier);

            $user = User::query()
                ->whereRaw('LOWER(username) = ?', [$lowerIdentifier])
                ->orWhereRaw('LOWER(identity_number) = ?', [$lowerIdentifier])
                ->first();

            if (! $user || ! Hash::check($password, $user->password)) {
                AuditLogger::log('core', 'auth.login_failed', $user, null, [
                    'identifier' => $identifier,
                ], $user?->id);

                return null;
            }

            if (! $user->isActive()) {
                AuditLogger::log('core', 'auth.login_blocked_inactive', $user, null, [
                    'status' => $user->status,
                ], $user->id);

                throw ValidationException::withMessages([
                    Fortify::username() => ['Akun Anda berstatus nonaktif. Hubungi Admin KOBANTER untuk aktivasi kembali.'],
                ]);
            }

            if ($user->hasExpiredTempPassword()) {
                AuditLogger::log('core', 'auth.login_blocked_temp_expired', $user, null, null, $user->id);

                throw ValidationException::withMessages([
                    Fortify::username() => ['Password sementara Anda telah kedaluwarsa. Minta Admin KOBANTER menerbitkan ulang password sementara.'],
                ]);
            }

            $user->forceFill(['last_login_at' => now()])->save();
            AuditLogger::log('core', 'auth.login_success', $user, null, null, $user->id);

            return $user;
        });
    }
}
