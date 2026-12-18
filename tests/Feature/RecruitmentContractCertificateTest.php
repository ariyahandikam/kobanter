<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceLocation;
use App\Modules\Attendance\Models\AttendanceLocationUser;
use App\Modules\Core\Models\UserCategory;
use App\Modules\Recruitment\Models\DriverApplication;
use App\Modules\Recruitment\Models\DriverCertificate;
use App\Modules\Recruitment\Models\DriverContract;
use App\Modules\Recruitment\Services\DriverContractService;
use App\Support\SettingsRepository;
use Database\Seeders\CoreMasterSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class RecruitmentContractCertificateTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $existingDriver;

    private User $otherDriver;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, CoreMasterSeeder::class]);
        SettingsRepository::clearCache();
        Storage::fake('local');

        $catKaryawan = UserCategory::where('code', 'karyawan_kantor')->firstOrFail();
        $catSopir = UserCategory::where('code', 'sopir_angkot')->firstOrFail();

        $this->admin = User::create([
            'username' => 'adm_rek',
            'name' => 'Admin Rekrutmen',
            'password' => Hash::make('Admin#2026'),
            'user_category_id' => $catKaryawan->id,
            'status' => 'active',
        ]);
        $this->admin->syncRoles(['Admin']);

        $this->existingDriver = User::create([
            'username' => 'sopir_lama',
            'identity_number' => 'KBT-LAMA-001',
            'name' => 'Sopir Eksisting Uji',
            'phone' => '08111111111',
            'password' => Hash::make('Sopir#2026'),
            'user_category_id' => $catSopir->id,
            'status' => 'active',
            'last_login_at' => now()->subDays(5),
        ]);
        $this->existingDriver->syncRoles(['Pengguna']);

        $this->otherDriver = User::create([
            'username' => 'sopir_lain',
            'name' => 'Sopir Lain Uji',
            'phone' => '08222222222',
            'password' => Hash::make('Sopir#2026'),
            'user_category_id' => $catSopir->id,
            'status' => 'active',
        ]);
        $this->otherDriver->syncRoles(['Pengguna']);
    }

    public function test_alur_penuh_rekrutmen_revisi_lulus_kontrak_aktivasi_sertifikat_dan_verifikasi_qr(): void
    {
        // 1. Calon mendaftar melalui form publik (dengan KTP & SIM)
        $ktp = UploadedFile::fake()->image('ktp.jpg', 300, 200);
        $sim = UploadedFile::fake()->image('sim.jpg', 300, 200);

        $this->post(route('recruitment.public.store'), [
            'name' => 'Calon Sopir Baru',
            'username' => 'calon_baru_01',
            'phone' => '081234567890',
            'address' => 'Jl. Rahasia Alamat Pribadi No. 99 Bandung',
            'driver_license_type' => 'SIM A Umum',
            'driver_license_number' => 'SIM-99887766',
            'driver_license_expires_at' => now()->addYears(2)->toDateString(),
            'route_preference' => 'Cicaheum - Ciroyom',
            'experience_years' => 4,
            'ktp' => $ktp,
            'sim' => $sim,
        ])->assertRedirect();

        $app = DriverApplication::where('username', 'calon_baru_01')->firstOrFail();
        $this->assertSame('submitted', $app->status);
        $this->assertCount(2, $app->documents);

        // 2. Admin meminta revisi berkas -> calon unggah berkas perbaikan -> status kembali ke document_review
        $this->actingAs($this->admin)
            ->post(route('recruitment.applications.update-stage', $app), [
                'action' => 'revision_needed',
                'revision_notes' => 'Foto SIM sedikit buram, unggah ulang.',
            ])
            ->assertSessionHas('success');

        $app->refresh();
        $this->assertSame('revision_needed', $app->status);

        $this->post(route('recruitment.public.resubmit'), [
            'application_code' => $app->application_code,
            'phone' => $app->phone,
            'sim' => UploadedFile::fake()->image('sim_jelas.jpg', 400, 250),
        ])->assertRedirect();

        $app->refresh();
        $this->assertSame('document_review', $app->status);

        // 2b. Tidak boleh lompat ke Penilaian & Orientasi sebelum berkas wajib KTP & SIM diverifikasi Valid
        $this->actingAs($this->admin)
            ->post(route('recruitment.applications.update-stage', $app), [
                'action' => 'assessment',
            ])
            ->assertSessionHasErrors(['documents']);

        // Tidak boleh lompat langsung ke Lulus Seleksi dari Verifikasi Berkas
        $this->actingAs($this->admin)
            ->post(route('recruitment.applications.update-stage', $app), [
                'action' => 'passed',
            ])
            ->assertSessionHasErrors(['action']);

        // Verifikasi berkas KTP & SIM terbaru sebagai Valid -> lalu lanjut ke Penilaian & Orientasi
        foreach (['ktp', 'sim'] as $docType) {
            $doc = $app->documents()->where('document_type', $docType)->latest('id')->firstOrFail();
            $this->actingAs($this->admin)
                ->post(route('recruitment.applications.verify-document', $doc), [
                    'verification_status' => 'verified',
                ])
                ->assertSessionHas('success');
        }

        $this->actingAs($this->admin)
            ->post(route('recruitment.applications.update-stage', $app), [
                'action' => 'assessment',
            ])
            ->assertSessionHas('success');

        $app->refresh();
        $this->assertSame('assessment', $app->status);

        // 3. Admin mencoba meluluskan tanpa checklist wajib -> ditolak validasi
        $this->actingAs($this->admin)
            ->post(route('recruitment.applications.update-stage', $app), [
                'action' => 'passed',
            ])
            ->assertSessionHasErrors(['check_physical_id_verified', 'check_orientation_completed', 'check_driving_test']);

        // 4. Admin melengkapi checklist & meluluskan
        $this->actingAs($this->admin)
            ->post(route('recruitment.applications.update-stage', $app), [
                'action' => 'passed',
                'check_physical_id_verified' => '1',
                'check_orientation_completed' => '1',
                'check_driving_test' => 'passed',
                'assessment_notes' => 'Lulus tes mengemudi & verifikasi SIM asli.',
            ])
            ->assertSessionHas('success');

        $app->refresh();
        $this->assertSame('passed', $app->status);

        // 5. Admin membuat draft kontrak -> user baru dibuat dalam status inactive menunggu TTD
        $this->actingAs($this->admin)
            ->post(route('recruitment.contracts.store-from-application', $app), [
                'contract_type' => 'Perjanjian Kemitraan Mitra Driver',
                'route_info' => 'Cicaheum - Ciroyom',
                'effective_from' => now()->toDateString(),
                'effective_until' => now()->addYear()->toDateString(),
                'terms_snapshot' => 'PASAL 1 — KETENTUAN UJI',
            ])
            ->assertRedirect();

        $contract = DriverContract::where('driver_application_id', $app->id)->firstOrFail();
        $this->assertSame('pending_signature', $contract->status);
        $this->assertSame('inactive', $contract->user->status);

        // Cetak draft kontrak A4 berjalan
        $this->actingAs($this->admin)
            ->get(route('recruitment.contracts.print-draft', $contract))
            ->assertOk()
            ->assertSee($contract->contract_number)
            ->assertSee('Calon Sopir Baru');

        // 6. Aktivasi tanpa upload scan TTD wajib gagal
        $this->actingAs($this->admin)
            ->post(route('recruitment.contracts.activate', $contract), [])
            ->assertSessionHasErrors(['signed_document']);

        // 7. Aktivasi dengan upload scan TTD -> akun aktif, password sementara terbit, sertifikat otomatis terbit
        $signedScan = UploadedFile::fake()->create('kontrak_ttd.pdf', 120, 'application/pdf');
        $this->actingAs($this->admin)
            ->post(route('recruitment.contracts.activate', $contract), [
                'signed_document' => $signedScan,
            ])
            ->assertRedirect(route('recruitment.contracts.show', $contract))
            ->assertSessionHas('temp_password_once');

        $contract->refresh();
        $newDriver = $contract->user->fresh();
        $cert = DriverCertificate::where('driver_contract_id', $contract->id)->firstOrFail();

        $this->assertSame('active', $contract->status);
        $this->assertSame('active', $newDriver->status);
        $this->assertNotNull($newDriver->identity_number);
        $this->assertSame('active', $cert->status);

        // 8. Pemilik sertifikat bisa melihat & cetak sertifikat (ada inline SVG QR), sopir lain ditolak 403
        $newDriver->update(['must_change_password' => false]);
        $this->actingAs($newDriver)
            ->get(route('recruitment.certificates.show', $cert))
            ->assertOk()
            ->assertSee($cert->certificate_number)
            ->assertSee('<svg', false);

        $this->actingAs($this->otherDriver)
            ->get(route('recruitment.certificates.show', $cert))
            ->assertForbidden();

        // 9. Verifikasi QR publik tanpa login -> VALID & AKTIF, tidak membocorkan alamat / nomor HP
        auth()->logout();
        $this->get(route('certificates.verify-public', ['token' => $cert->verification_token]))
            ->assertOk()
            ->assertSee('VALID &amp; AKTIF', false)
            ->assertSee($cert->certificate_number)
            ->assertSee('Calon Sopir Baru')
            ->assertDontSee('081234567890')
            ->assertDontSee('Jl. Rahasia Alamat Pribadi');
    }

    public function test_jalur_sopir_eksisting_perpanjangan_dan_pemutusan_kontrak_langsung_cabut_sertifikat_dan_blokir_absensi(): void
    {
        $loc = AttendanceLocation::create([
            'name' => 'Terminal Uji Kontrak',
            'latitude' => -6.9175000,
            'longitude' => 107.6191000,
            'radius_meters' => 100,
            'is_active' => true,
        ]);

        AttendanceLocationUser::create([
            'user_id' => $this->existingDriver->id,
            'attendance_location_id' => $loc->id,
            'effective_from' => now()->subDays(5)->toDateString(),
            'assigned_by' => $this->admin->id,
        ]);

        // 1. Fast-track sopir eksisting + langsung aktifkan kontrak & terbitkan sertifikat
        $this->actingAs($this->admin)
            ->post(route('recruitment.contracts.store-existing', $this->existingDriver), [
                'contract_type' => 'Perjanjian Kemitraan Mitra Driver',
                'route_info' => 'Ledeng - Margahayu',
                'effective_from' => now()->subDays(10)->toDateString(),
                'effective_until' => now()->addMonths(6)->toDateString(),
                'terms_snapshot' => 'PASAL 1 — SOPIR EKSISTING',
                'signed_document' => UploadedFile::fake()->create('ttd_lama.pdf', 100, 'application/pdf'),
                'activate_now' => '1',
            ])
            ->assertRedirect();

        $contract1 = DriverContract::where('user_id', $this->existingDriver->id)->firstOrFail();
        $this->assertSame('existing_migration', $contract1->onboarding_channel);
        $this->assertSame('active', $contract1->status);
        $this->assertNotNull($contract1->certificate);

        // 2. Perpanjangan kontrak menjaga riwayat lama
        $this->actingAs($this->admin)
            ->post(route('recruitment.contracts.renew', $contract1), [
                'effective_from' => now()->addMonths(6)->addDay()->toDateString(),
                'effective_until' => now()->addMonths(18)->toDateString(),
                'route_info' => 'Ledeng - Margahayu',
            ])
            ->assertRedirect();

        $contract2 = DriverContract::where('previous_contract_id', $contract1->id)->firstOrFail();
        $this->assertSame('renewal', $contract2->onboarding_channel);

        $this->actingAs($this->admin)
            ->post(route('recruitment.contracts.activate', $contract2), [
                'signed_document' => UploadedFile::fake()->create('ttd_renew.pdf', 100, 'application/pdf'),
            ])
            ->assertRedirect();

        $contract1->refresh();
        $contract2->refresh();
        $this->assertSame('expired', $contract1->status);
        $this->assertSame('active', $contract2->status);
        $cert2 = $contract2->certificate;
        $this->assertNotNull($cert2);

        // 3. Pemutusan kontrak -> sertifikat langsung DICABUT & absensi langsung DIBLOKIR
        $this->actingAs($this->admin)
            ->post(route('recruitment.contracts.terminate', $contract2), [
                'termination_reason' => 'Pelanggaran berat tata tertib operasional.',
            ])
            ->assertRedirect();

        $cert2->refresh();
        $this->assertSame('revoked', $cert2->status);

        $this->get(route('certificates.verify-public', ['token' => $cert2->verification_token]))
            ->assertOk()
            ->assertSee('DICABUT / TIDAK BERLAKU');

        // Sopir mencoba preflight GPS absensi -> ditolak 422 CONTRACT_TERMINATED
        $this->actingAs($this->existingDriver)
            ->postJson(route('attendance.clock.preflight-geo'), [
                'latitude' => -6.9175,
                'longitude' => 107.6191,
                'accuracy' => 10,
            ])
            ->assertStatus(422)
            ->assertJsonPath('reason_code', 'CONTRACT_TERMINATED');
    }

    public function test_grace_period_kontrak_kedaluwarsa_dan_blokir_setelah_lewat_masa_tenggang(): void
    {
        $service = app(DriverContractService::class);

        // Kontrak berakhir 3 hari lalu -> masih dalam masa tenggang default 7 hari (diizinkan + flag)
        $contract = DriverContract::create([
            'contract_number' => 'KBT/KMD/2026/9001',
            'user_id' => $this->existingDriver->id,
            'onboarding_channel' => 'existing_migration',
            'contract_type' => 'Perjanjian Kemitraan Mitra Driver',
            'effective_from' => now()->subYear()->toDateString(),
            'effective_until' => now()->subDays(3)->toDateString(),
            'status' => 'active',
        ]);

        $graceEval = $service->evaluateAttendanceEligibility($this->existingDriver);
        $this->assertTrue($graceEval['eligible']);
        $this->assertSame('grace_period', $graceEval['status']);
        $this->assertSame('contract_expired_grace_period', $graceEval['flag']);

        // Kontrak berakhir 10 hari lalu -> lewat masa tenggang 7 hari -> DIBLOKIR
        $contract->update(['effective_until' => now()->subDays(10)->toDateString()]);
        $expiredEval = $service->evaluateAttendanceEligibility($this->existingDriver);
        $this->assertFalse($expiredEval['eligible']);
        $this->assertSame('CONTRACT_EXPIRED', $expiredEval['reason_code']);

        // Jika require_contract_for_attendance = true, sopir tanpa kontrak diblokir
        SettingsRepository::set('require_contract_for_attendance', true, 'recruitment', 'boolean');
        SettingsRepository::clearCache();

        $noContractEval = $service->evaluateAttendanceEligibility($this->otherDriver);
        $this->assertFalse($noContractEval['eligible']);
        $this->assertSame('CONTRACT_REQUIRED', $noContractEval['reason_code']);
    }
}
