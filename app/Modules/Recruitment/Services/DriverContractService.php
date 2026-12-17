<?php

namespace App\Modules\Recruitment\Services;

use App\Models\User;
use App\Modules\Core\Models\UserCategory;
use App\Modules\Core\Models\UserProfile;
use App\Modules\Core\Services\PasswordProvisioningService;
use App\Modules\Core\Services\PrivateFileService;
use App\Modules\Recruitment\Models\DriverApplication;
use App\Modules\Recruitment\Models\DriverApplicationDocument;
use App\Modules\Recruitment\Models\DriverCertificate;
use App\Modules\Recruitment\Models\DriverContract;
use App\Support\AuditLogger;
use App\Support\SettingsRepository;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

class DriverContractService
{
    public function __construct(
        private readonly PrivateFileService $files,
        private readonly PasswordProvisioningService $passwords
    ) {}

    public function generateApplicationCode(): string
    {
        $year = now()->format('Y');
        $prefix = "REK-{$year}-";
        $count = DriverApplication::where('application_code', 'like', $prefix.'%')->count() + 1;

        do {
            $code = $prefix.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
            $count++;
        } while (DriverApplication::where('application_code', $code)->exists());

        return $code;
    }

    public function generateContractNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "KBT/KMD/{$year}/";
        $count = DriverContract::where('contract_number', 'like', $prefix.'%')->count() + 1;

        do {
            $number = $prefix.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
            $count++;
        } while (DriverContract::where('contract_number', $number)->exists());

        return $number;
    }

    public function generateCertificateNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "CERT/KBT/MD/{$year}/";
        $count = DriverCertificate::where('certificate_number', 'like', $prefix.'%')->count() + 1;

        do {
            $number = $prefix.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
            $count++;
        } while (DriverCertificate::where('certificate_number', $number)->exists());

        return $number;
    }

    public function generateIdentityNumber(): string
    {
        $year = now()->format('Y');
        $prefix = "KBT-MD-{$year}-";
        $count = User::where('identity_number', 'like', $prefix.'%')->count() + 1;

        do {
            $idNo = $prefix.str_pad((string) $count, 4, '0', STR_PAD_LEFT);
            $count++;
        } while (User::where('identity_number', $idNo)->exists());

        return $idNo;
    }

    public function defaultTermsSnapshot(): string
    {
        return (string) SettingsRepository::get(
            'contract_template_clauses',
            "PASAL 1 — RUANG LINGKUP KEMITRAAN\nPihak Kedua bertindak sebagai Mitra Driver resmi di bawah naungan Koperasi Bandung Tertib Baru (KOBANTER)."
        );
    }

    /**
     * Buat kontrak kerja dari pelamar yang sudah LULUS seleksi rekrutmen.
     *
     * @param  array<string, mixed>  $data
     */
    public function createContractFromApplication(DriverApplication $application, array $data, User $actor): DriverContract
    {
        if ($application->status !== 'passed') {
            throw ValidationException::withMessages([
                'application' => ['Kontrak hanya dapat dibuat untuk pelamar yang berstatus Lulus Seleksi.'],
            ]);
        }

        return DB::transaction(function () use ($application, $data, $actor) {
            $user = $application->user;

            if (! $user) {
                $catSopir = UserCategory::where('code', 'sopir_angkot')->firstOrFail();

                $username = Str::lower($application->username);
                if (User::where('username', $username)->exists()) {
                    throw ValidationException::withMessages([
                        'username' => ["Username '{$username}' sudah terpakai di sistem."],
                    ]);
                }

                $identityNo = $application->identity_number ?: $this->generateIdentityNumber();
                if (User::where('identity_number', $identityNo)->exists()) {
                    $identityNo = $this->generateIdentityNumber();
                }

                $user = User::create([
                    'username' => $username,
                    'identity_number' => $identityNo,
                    'name' => $application->name,
                    'phone' => $application->phone,
                    'email' => $application->email ?: null,
                    'password' => Hash::make(Str::random(32)),
                    'user_category_id' => $catSopir->id,
                    'status' => 'inactive', // Aktif otomatis saat kontrak ditandatangani & diaktifkan
                    'must_change_password' => true,
                ]);
                $user->syncRoles(['Pengguna']);

                // Salin pas foto jika pelamar mengunggah pas_foto
                $pasFoto = $application->documents()->where('document_type', 'pas_foto')->latest()->first();

                UserProfile::create([
                    'user_id' => $user->id,
                    'gender' => $application->gender,
                    'birth_date' => $application->birth_date,
                    'address' => $application->address,
                    'joined_at' => now()->toDateString(),
                    'photo_path' => $pasFoto?->path,
                    'driver_license_number' => $application->driver_license_number,
                    'route_info' => $data['route_info'] ?? $application->route_preference,
                    'notes' => 'Dibuat melalui modul Rekrutmen ('.$application->application_code.')',
                ]);
            }

            $contract = DriverContract::create([
                'contract_number' => $this->generateContractNumber(),
                'user_id' => $user->id,
                'driver_application_id' => $application->id,
                'onboarding_channel' => 'new_hire',
                'contract_type' => $data['contract_type'] ?? 'Perjanjian Kemitraan Mitra Driver',
                'route_info' => $data['route_info'] ?? $application->route_preference,
                'effective_from' => $data['effective_from'],
                'effective_until' => $data['effective_until'],
                'status' => 'pending_signature',
                'terms_snapshot' => ($data['terms_snapshot'] ?? null) ?: $this->defaultTermsSnapshot(),
                'created_by' => $actor->id,
                'notes' => $data['notes'] ?? null,
            ]);

            $application->update([
                'user_id' => $user->id,
                'status' => 'contracted',
            ]);

            AuditLogger::log('recruitment', 'recruitment.contract_created', $contract, null, [
                'contract_number' => $contract->contract_number,
                'application_code' => $application->application_code,
                'user_id' => $user->id,
                'channel' => 'new_hire',
            ], $actor->id);

            return $contract;
        });
    }

    /**
     * Jalur fast-track sopir eksisting (melewati tes rekrutmen awal, namun tetap wajib kontrak & sertifikat).
     *
     * @param  array<string, mixed>  $data
     * @return array{contract:DriverContract,certificate:?DriverCertificate,temp_password:?string}
     */
    public function createContractForExistingDriver(
        User $driver,
        array $data,
        User $actor,
        ?UploadedFile $signedFile = null,
        ?UploadedFile $ktpFile = null,
        ?UploadedFile $simFile = null,
        bool $activateNow = false
    ): array {
        return DB::transaction(function () use ($driver, $data, $actor, $signedFile, $ktpFile, $simFile, $activateNow) {
            // Simpan jejak migrasi sopir lama & berkas KTP/SIM (jika diunggah) agar pemantauan SIM tetap terpadu
            $application = DriverApplication::create([
                'application_code' => $this->generateApplicationCode(),
                'source' => 'existing_migration',
                'user_id' => $driver->id,
                'username' => $driver->username,
                'identity_number' => $driver->identity_number,
                'name' => $driver->name,
                'phone' => $driver->phone ?? '-',
                'email' => $driver->email,
                'gender' => $driver->profile?->gender,
                'birth_date' => $driver->profile?->birth_date,
                'address' => $driver->profile?->address,
                'driver_license_number' => $data['driver_license_number'] ?? $driver->profile?->driver_license_number,
                'driver_license_type' => $data['driver_license_type'] ?? null,
                'driver_license_expires_at' => $data['driver_license_expires_at'] ?? null,
                'route_preference' => $data['route_info'] ?? $driver->profile?->route_info,
                'status' => 'contracted',
                'check_physical_id_verified' => true,
                'check_driving_test' => 'waived',
                'check_orientation_completed' => true,
                'assessment_notes' => 'Jalur cepat (fast-track) migrasi sopir eksisting KOBANTER.',
                'reviewed_by' => $actor->id,
                'reviewed_at' => now(),
                'passed_at' => now(),
            ]);

            if ($ktpFile) {
                $stored = $this->files->storeUploadedFile($ktpFile, 'recruitment_docs/'.$application->id, true);
                DriverApplicationDocument::create([
                    'driver_application_id' => $application->id,
                    'document_type' => 'ktp',
                    ...$stored,
                    'verification_status' => 'verified',
                    'verified_by' => $actor->id,
                    'verified_at' => now(),
                ]);
            }

            if ($simFile) {
                $stored = $this->files->storeUploadedFile($simFile, 'recruitment_docs/'.$application->id, true);
                DriverApplicationDocument::create([
                    'driver_application_id' => $application->id,
                    'document_type' => 'sim',
                    ...$stored,
                    'expires_at' => $data['driver_license_expires_at'] ?? null,
                    'verification_status' => 'verified',
                    'verified_by' => $actor->id,
                    'verified_at' => now(),
                ]);
            }

            if (! empty($data['driver_license_number']) || ! empty($data['route_info'])) {
                $profile = $driver->profile ?? UserProfile::create(['user_id' => $driver->id]);
                $profile->update([
                    'driver_license_number' => $data['driver_license_number'] ?? $profile->driver_license_number,
                    'route_info' => $data['route_info'] ?? $profile->route_info,
                ]);
            }

            $contract = DriverContract::create([
                'contract_number' => $this->generateContractNumber(),
                'user_id' => $driver->id,
                'driver_application_id' => $application->id,
                'onboarding_channel' => 'existing_migration',
                'contract_type' => $data['contract_type'] ?? 'Perjanjian Kemitraan Mitra Driver',
                'route_info' => $data['route_info'] ?? $driver->profile?->route_info,
                'effective_from' => $data['effective_from'],
                'effective_until' => $data['effective_until'],
                'status' => 'pending_signature',
                'terms_snapshot' => ($data['terms_snapshot'] ?? null) ?: $this->defaultTermsSnapshot(),
                'created_by' => $actor->id,
                'notes' => $data['notes'] ?? 'Kontrak awal migrasi sopir eksisting.',
            ]);

            AuditLogger::log('recruitment', 'recruitment.contract_created', $contract, null, [
                'contract_number' => $contract->contract_number,
                'user_id' => $driver->id,
                'channel' => 'existing_migration',
            ], $actor->id);

            $certificate = null;
            $tempPassword = null;

            if ($signedFile && $activateNow) {
                $res = $this->activateContract($contract, $actor, $signedFile);
                $contract = $res['contract'];
                $certificate = $res['certificate'];
                $tempPassword = $res['temp_password'];
            } elseif ($signedFile) {
                $this->storeSignedDocument($contract, $signedFile);
            }

            return [
                'contract' => $contract,
                'certificate' => $certificate,
                'temp_password' => $tempPassword,
            ];
        });
    }

    /**
     * Buat kontrak perpanjangan tanpa menghapus riwayat kontrak sebelumnya.
     *
     * @param  array<string, mixed>  $data
     */
    public function renewContract(DriverContract $oldContract, array $data, User $actor): DriverContract
    {
        return DB::transaction(function () use ($oldContract, $data, $actor) {
            $contract = DriverContract::create([
                'contract_number' => $this->generateContractNumber(),
                'user_id' => $oldContract->user_id,
                'driver_application_id' => $oldContract->driver_application_id,
                'previous_contract_id' => $oldContract->id,
                'onboarding_channel' => 'renewal',
                'contract_type' => $data['contract_type'] ?? $oldContract->contract_type,
                'route_info' => $data['route_info'] ?? $oldContract->route_info,
                'effective_from' => $data['effective_from'],
                'effective_until' => $data['effective_until'],
                'status' => 'pending_signature',
                'terms_snapshot' => ($data['terms_snapshot'] ?? null) ?: $this->defaultTermsSnapshot(),
                'created_by' => $actor->id,
                'notes' => $data['notes'] ?? 'Perpanjangan dari kontrak '.$oldContract->contract_number,
            ]);

            AuditLogger::log('recruitment', 'recruitment.contract_renewed', $contract, null, [
                'contract_number' => $contract->contract_number,
                'previous_contract_id' => $oldContract->id,
                'user_id' => $oldContract->user_id,
            ], $actor->id);

            return $contract;
        });
    }

    /**
     * Aktifkan kontrak setelah dokumen bertanda tangan basah diunggah, aktifkan akun sopir, dan terbitkan Sertifikat otomatis.
     *
     * @return array{contract:DriverContract,certificate:DriverCertificate,temp_password:?string}
     */
    public function activateContract(DriverContract $contract, User $actor, ?UploadedFile $signedFile = null): array
    {
        if (! in_array($contract->status, ['draft', 'pending_signature'], true)) {
            throw ValidationException::withMessages([
                'contract' => ['Hanya kontrak berstatus Draft atau Menunggu TTD yang dapat diaktifkan.'],
            ]);
        }

        if (! $signedFile && ! $contract->signed_document_path) {
            throw ValidationException::withMessages([
                'signed_document' => ['Wajib mengunggah scan/foto kontrak yang telah ditandatangani basah di kantor sebelum mengaktifkan kontrak.'],
            ]);
        }

        return DB::transaction(function () use ($contract, $actor, $signedFile) {
            if ($signedFile) {
                $this->storeSignedDocument($contract, $signedFile);
                $contract->refresh();
            }

            // Tutup kontrak aktif lama menjadi expired (riwayat tetap tersimpan utuh)
            $oldActiveContracts = DriverContract::where('user_id', $contract->user_id)
                ->where('id', '!=', $contract->id)
                ->where('status', 'active')
                ->get();

            foreach ($oldActiveContracts as $old) {
                $old->update(['status' => 'expired']);
                DriverCertificate::where('driver_contract_id', $old->id)
                    ->where('status', 'active')
                    ->update(['status' => 'expired']);
            }

            $contract->update([
                'status' => 'active',
                'signed_at' => $contract->signed_at ?? now(),
                'activated_by' => $actor->id,
                'activated_at' => now(),
            ]);

            $driver = $contract->user()->lockForUpdate()->firstOrFail();

            if (! $driver->identity_number) {
                $driver->identity_number = $this->generateIdentityNumber();
            }

            $wasInactive = $driver->status !== 'active';
            $driver->status = 'active';
            $driver->deactivated_at = null;
            $driver->deactivated_by = null;
            $driver->save();

            // Terbitkan password sementara sekali tampil hanya jika akun baru dari rekrutmen belum pernah login
            $tempPassword = null;
            if ($wasInactive && $driver->must_change_password && $driver->last_login_at === null) {
                $tempPassword = $this->passwords->issueTemporaryPassword($driver, 'recruitment.driver_temp_password_issued');
            }

            // Terbitkan Sertifikat Mitra Driver secara otomatis
            $certificate = DriverCertificate::create([
                'certificate_number' => $this->generateCertificateNumber(),
                'verification_token' => (string) Str::uuid(),
                'user_id' => $driver->id,
                'driver_contract_id' => $contract->id,
                'title' => 'Sertifikat Mitra Driver Resmi',
                'holder_name' => $driver->name,
                'holder_identity_number' => $driver->identity_number,
                'route_info' => $contract->route_info ?? $driver->profile?->route_info,
                'issued_at' => now()->toDateString(),
                'valid_until' => $contract->effective_until->toDateString(),
                'signatory_name' => (string) SettingsRepository::get('certificate_signatory_name', 'Pengurus Koperasi Bandung Tertib Baru'),
                'signatory_title' => (string) SettingsRepository::get('certificate_signatory_title', 'Ketua KOBANTER'),
                'status' => 'active',
                'issued_by' => $actor->id,
                'metadata_snapshot' => [
                    'organization_name' => (string) SettingsRepository::get('organization_name', 'Koperasi Bandung Tertib Baru (KOBANTER)'),
                    'contract_number' => $contract->contract_number,
                    'onboarding_channel' => $contract->onboarding_channel,
                    'effective_from' => $contract->effective_from->toDateString(),
                    'effective_until' => $contract->effective_until->toDateString(),
                ],
            ]);

            AuditLogger::log('recruitment', 'recruitment.contract_activated', $contract, null, [
                'contract_number' => $contract->contract_number,
                'user_id' => $driver->id,
                'certificate_number' => $certificate->certificate_number,
            ], $actor->id);

            AuditLogger::log('recruitment', 'recruitment.certificate_issued', $certificate, null, [
                'certificate_number' => $certificate->certificate_number,
                'contract_id' => $contract->id,
                'user_id' => $driver->id,
                'valid_until' => $certificate->valid_until->toDateString(),
            ], $actor->id);

            return [
                'contract' => $contract->fresh(['user', 'certificate']),
                'certificate' => $certificate,
                'temp_password' => $tempPassword,
            ];
        });
    }

    /**
     * Putus kontrak kerja → sertifikat langsung dicabut & absensi langsung terblokir.
     */
    public function terminateContract(
        DriverContract $contract,
        User $actor,
        string $reason,
        bool $deactivateUser = false
    ): DriverContract {
        return DB::transaction(function () use ($contract, $actor, $reason, $deactivateUser) {
            $oldStatus = $contract->status;

            $contract->update([
                'status' => 'terminated',
                'terminated_by' => $actor->id,
                'terminated_at' => now(),
                'termination_reason' => $reason,
            ]);

            $certs = DriverCertificate::where('driver_contract_id', $contract->id)
                ->where('status', '!=', 'revoked')
                ->get();

            foreach ($certs as $cert) {
                $cert->update([
                    'status' => 'revoked',
                    'revoked_by' => $actor->id,
                    'revoked_at' => now(),
                    'revocation_reason' => 'Kontrak kerja diputus: '.$reason,
                ]);

                AuditLogger::log('recruitment', 'recruitment.certificate_revoked', $cert, null, [
                    'certificate_number' => $cert->certificate_number,
                    'reason' => $reason,
                ], $actor->id);
            }

            if ($deactivateUser) {
                $contract->user->update([
                    'status' => 'inactive',
                    'deactivated_at' => now(),
                    'deactivated_by' => $actor->id,
                ]);
            }

            AuditLogger::log('recruitment', 'recruitment.contract_terminated', $contract, ['status' => $oldStatus], [
                'status' => 'terminated',
                'reason' => $reason,
                'deactivated_user' => $deactivateUser,
            ], $actor->id);

            return $contract->fresh();
        });
    }

    public function revokeCertificate(DriverCertificate $certificate, User $actor, string $reason): DriverCertificate
    {
        $certificate->update([
            'status' => 'revoked',
            'revoked_by' => $actor->id,
            'revoked_at' => now(),
            'revocation_reason' => $reason,
        ]);

        AuditLogger::log('recruitment', 'recruitment.certificate_revoked', $certificate, null, [
            'certificate_number' => $certificate->certificate_number,
            'reason' => $reason,
        ], $actor->id);

        return $certificate->fresh();
    }

    public function storeSignedDocument(DriverContract $contract, UploadedFile $signedFile): void
    {
        $this->files->deleteIfExists($contract->signed_document_path);
        $stored = $this->files->storeUploadedFile($signedFile, 'driver_contracts/'.$contract->user_id, true);

        $contract->update([
            'signed_document_disk' => $stored['disk'],
            'signed_document_path' => $stored['path'],
            'signed_document_name' => $stored['original_name'],
            'signed_document_mime' => $stored['mime_type'],
            'signed_document_sha256' => $stored['sha256'],
            'signed_at' => now(),
        ]);
    }

    /**
     * Evaluasi kelayakan absensi sopir berdasarkan status Kontrak Kerja Mitra Driver:
     * - Diputus (terminated) → langsung diblokir.
     * - Kedaluwarsa (expired) → grace period (default 7 hari) masuk flag review; lewat grace period → blokir otomatis.
     * - Aktif H-30 → boleh absen dengan pengingat perpanjangan.
     * - Belum punya kontrak → diblokir jika setting require_contract_for_attendance = true, atau peringatan transisi.
     *
     * @return array{
     *     eligible:bool,
     *     status:string,
     *     reason_code:?string,
     *     message:?string,
     *     flag:?string,
     *     contract:?DriverContract,
     *     days_remaining:?int
     * }
     */
    public function evaluateAttendanceEligibility(User $user): array
    {
        if (! $user->isDriver()) {
            return [
                'eligible' => true,
                'status' => 'not_applicable',
                'reason_code' => null,
                'message' => null,
                'flag' => null,
                'contract' => null,
                'days_remaining' => null,
            ];
        }

        // Ambil kontrak terbaru yang pernah berlaku (active / expired / terminated)
        $contract = DriverContract::query()
            ->where('user_id', $user->id)
            ->whereIn('status', ['active', 'expired', 'terminated'])
            ->latest('effective_until')
            ->latest('id')
            ->first();

        if (! $contract) {
            $requireContract = (bool) SettingsRepository::get('require_contract_for_attendance', false);

            if ($requireContract) {
                return [
                    'eligible' => false,
                    'status' => 'none',
                    'reason_code' => 'CONTRACT_REQUIRED',
                    'message' => 'Anda belum memiliki Kontrak Kerja Mitra Driver yang aktif. Hubungi Admin KOBANTER untuk aktivasi kontrak dan sertifikat.',
                    'flag' => null,
                    'contract' => null,
                    'days_remaining' => null,
                ];
            }

            return [
                'eligible' => true,
                'status' => 'none',
                'reason_code' => null,
                'message' => 'Kontrak Kerja Mitra Driver belum diterbitkan. Segera lengkapi berkas dan kontrak di kantor KOBANTER.',
                'flag' => null,
                'contract' => null,
                'days_remaining' => null,
            ];
        }

        $effectiveStatus = $contract->effectiveStatus();
        $daysRemaining = $contract->daysRemaining();

        if ($effectiveStatus === 'terminated') {
            return [
                'eligible' => false,
                'status' => 'terminated',
                'reason_code' => 'CONTRACT_TERMINATED',
                'message' => 'Kontrak Kerja Mitra Driver Anda telah diputus/dicabut. Akses absensi dinonaktifkan.',
                'flag' => 'contract_terminated',
                'contract' => $contract,
                'days_remaining' => $daysRemaining,
            ];
        }

        if ($effectiveStatus === 'expired') {
            $graceDays = max(0, (int) SettingsRepository::get('contract_grace_period_days', 7));
            $daysOverdue = $daysRemaining !== null ? abs(min(0, $daysRemaining)) : ($graceDays + 1);

            if ($graceDays > 0 && $daysOverdue <= $graceDays) {
                $graceLeft = max(0, $graceDays - $daysOverdue);

                return [
                    'eligible' => true,
                    'status' => 'grace_period',
                    'reason_code' => null,
                    'message' => "Kontrak Mitra Driver ({$contract->contract_number}) sudah berakhir {$daysOverdue} hari lalu. Anda dalam masa tenggang ({$graceLeft} hari tersisa); absensi tetap dicatat namun ditandai untuk perhatian Admin.",
                    'flag' => 'contract_expired_grace_period',
                    'contract' => $contract,
                    'days_remaining' => $daysRemaining,
                ];
            }

            return [
                'eligible' => false,
                'status' => 'expired',
                'reason_code' => 'CONTRACT_EXPIRED',
                'message' => "Kontrak Kerja Mitra Driver ({$contract->contract_number}) telah kedaluwarsa dan melewati masa tenggang. Hubungi Admin KOBANTER untuk perpanjangan kontrak.",
                'flag' => 'contract_expired',
                'contract' => $contract,
                'days_remaining' => $daysRemaining,
            ];
        }

        $warningDays = max(1, (int) SettingsRepository::get('contract_expiry_warning_days', 30));
        if ($daysRemaining !== null && $daysRemaining <= $warningDays) {
            return [
                'eligible' => true,
                'status' => 'expiring_soon',
                'reason_code' => null,
                'message' => "Kontrak Kerja Mitra Driver ({$contract->contract_number}) akan berakhir dalam {$daysRemaining} hari ({$contract->effective_until->format('d/m/Y')}). Segera lakukan perpanjangan di kantor KOBANTER.",
                'flag' => null,
                'contract' => $contract,
                'days_remaining' => $daysRemaining,
            ];
        }

        return [
            'eligible' => true,
            'status' => 'active',
            'reason_code' => null,
            'message' => null,
            'flag' => null,
            'contract' => $contract,
            'days_remaining' => $daysRemaining,
        ];
    }
}
