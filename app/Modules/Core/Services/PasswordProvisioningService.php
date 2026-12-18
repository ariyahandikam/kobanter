<?php

namespace App\Modules\Core\Services;

use App\Models\User;
use App\Support\AuditLogger;
use App\Support\SettingsRepository;
use Illuminate\Support\Facades\Hash;

class PasswordProvisioningService
{
    private const SAFE_CHARS = 'ABCDEFGHJKLMNPQRSTUVWXYZabcdefghjkmnpqrstuvwxyz23456789!@#$%';

    public function generateTemporaryPassword(int $length = 12): string
    {
        $max = strlen(self::SAFE_CHARS) - 1;
        $password = '';
        for ($i = 0; $i < $length; $i++) {
            $password .= self::SAFE_CHARS[random_int(0, $max)];
        }

        return $password;
    }

    /**
     * Terbitkan password sementara, simpan hash + expiry, catat audit log, kembalikan plaintext 1x saja.
     */
    public function issueTemporaryPassword(User $user, string $auditEvent = 'user.temp_password_issued'): string
    {
        $ttlHours = (int) SettingsRepository::get('temp_password_ttl_hours', config('kobanter.attendance.temp_password_ttl_hours', 48));
        $mode = (string) SettingsRepository::get('temp_password_mode', 'fixed');
        $defaultFixed = trim((string) SettingsRepository::get('temp_password_default_value', 'Kobanter2026'));

        $plain = ($mode === 'fixed' && strlen($defaultFixed) >= 8)
            ? $defaultFixed
            : $this->generateTemporaryPassword();

        $user->forceFill([
            'password' => Hash::make($plain),
            'must_change_password' => true,
            'temp_password_expires_at' => now()->addHours(max(1, $ttlHours)),
        ])->save();

        AuditLogger::log('core', $auditEvent, $user, null, [
            'mode' => $mode,
            'must_change_password' => true,
            'temp_password_expires_at' => $user->temp_password_expires_at?->toIso8601String(),
        ]);

        return $plain;
    }

    /**
     * Data terstruktur untuk kotak serah-terima kredensial (Username, No. Identitas, Password, & tombol WA).
     *
     * @return array<string, ?string>
     */
    public static function flashPayload(User $user, string $plain): array
    {
        return [
            'name' => $user->name,
            'username' => $user->username,
            'identity_number' => $user->identity_number,
            'phone' => $user->phone,
            'password' => $plain,
            'expires_at' => $user->temp_password_expires_at?->translatedFormat('d M Y, H:i').' WIB',
        ];
    }
}
