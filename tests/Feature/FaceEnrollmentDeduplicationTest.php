<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceFaceProfile;
use App\Modules\Attendance\Models\BiometricConsent;
use App\Modules\Core\Models\AuditLog;
use App\Modules\Core\Models\UserCategory;
use App\Support\BiometricEncrypter;
use Database\Seeders\CoreMasterSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class FaceEnrollmentDeduplicationTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $sopir1;

    private User $sopir2;

    private AttendanceFaceProfile $sopir1Profile;

    /** @var array<int, float> */
    private array $embeddingA;

    /** @var array<int, float> */
    private array $embeddingB;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, CoreMasterSeeder::class]);
        Storage::fake('local');

        $catSopir = UserCategory::where('code', 'sopir_angkot')->firstOrFail();
        $catKaryawan = UserCategory::where('code', 'karyawan_kantor')->firstOrFail();

        $this->admin = User::create([
            'username' => 'adm_face',
            'name' => 'Admin Face',
            'password' => Hash::make('Admin#2026'),
            'user_category_id' => $catKaryawan->id,
            'status' => 'active',
        ]);
        $this->admin->syncRoles(['Admin']);

        $this->sopir1 = User::create([
            'username' => 'sopir_satu',
            'identity_number' => 'KBT-TEST-001',
            'name' => 'Sopir Satu Uji',
            'password' => Hash::make('Sopir#2026'),
            'user_category_id' => $catSopir->id,
            'status' => 'active',
        ]);
        $this->sopir1->syncRoles(['Pengguna']);

        $this->sopir2 = User::create([
            'username' => 'sopir_dua',
            'identity_number' => 'KBT-TEST-002',
            'name' => 'Sopir Dua Uji',
            'password' => Hash::make('Sopir#2026'),
            'user_category_id' => $catSopir->id,
            'status' => 'active',
        ]);
        $this->sopir2->syncRoles(['Pengguna']);

        // Dua vektor ortogonal berdimensi 128
        $this->embeddingA = array_merge(array_fill(0, 64, 0.125), array_fill(0, 64, 0.0));
        $this->embeddingB = array_merge(array_fill(0, 64, 0.0), array_fill(0, 64, 0.125));

        $consent1 = BiometricConsent::create([
            'user_id' => $this->sopir1->id,
            'notice_version' => 'v1.0-2026',
            'consented_at' => now(),
        ]);

        $this->sopir1Profile = AttendanceFaceProfile::create([
            'user_id' => $this->sopir1->id,
            'biometric_consent_id' => $consent1->id,
            'template' => app(BiometricEncrypter::class)->encryptArray($this->embeddingA),
            'engine' => '@vladmandic/human',
            'model_version' => 'test-v1',
            'status' => 'approved',
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now(),
        ]);

        BiometricConsent::create([
            'user_id' => $this->sopir2->id,
            'notice_version' => 'v1.0-2026',
            'consented_at' => now(),
        ]);
    }

    public function test_enroll_wajah_mirip_akun_lain_memicu_duplicate_suspect_soft_flag_dan_audit_log(): void
    {
        // Embedding sangat mirip dengan embeddingA (sopir1)
        $nearEmbeddingA = $this->embeddingA;
        $nearEmbeddingA[0] = 0.120;

        Http::fake([
            '127.0.0.1:8090/enroll' => Http::response([
                'ok' => true,
                'engine' => '@vladmandic/human',
                'model_version' => '3.3.6-wasm',
                'embedding' => $nearEmbeddingA,
                'antispoof_score' => 0.88,
                'best_frontal_index' => 1,
                'quality_metrics' => [
                    'total_frames' => 4,
                    'frontal_frames_used' => 3,
                    'avg_confidence' => 0.94,
                    'avg_face_width_ratio' => 0.31,
                    'min_internal_similarity' => 0.89,
                ],
            ], 200),
            '127.0.0.1:8090/health' => Http::response(['ok' => true, 'ready' => true], 200),
        ]);

        $this->actingAs($this->sopir2);
        $this->startSession();
        $this->withCredentials();
        $this->withCookie(config('session.cookie'), session()->getId());

        $challengeResp = $this->postJson(route('attendance.face.enroll-challenge'))
            ->assertOk()
            ->assertJsonPath('ok', true);

        $frames = [
            'data:image/jpeg;base64,'.base64_encode(str_repeat('1', 200)),
            'data:image/jpeg;base64,'.base64_encode(str_repeat('2', 200)),
            'data:image/jpeg;base64,'.base64_encode(str_repeat('3', 200)),
            'data:image/jpeg;base64,'.base64_encode(str_repeat('4', 200)),
        ];

        $enrollResp = $this->postJson(route('attendance.face.enroll.store'), [
            'challenge_id' => $challengeResp->json('challenge.id'),
            'frames' => $frames,
        ]);

        $enrollResp->assertOk()
            ->assertJsonPath('ok', true)
            ->assertJsonPath('duplicate_review_required', true);

        $profile = AttendanceFaceProfile::findOrFail($enrollResp->json('profile_id'));
        $this->assertTrue($profile->duplicate_suspect);
        $this->assertSame($this->sopir1->id, $profile->duplicate_matched_user_id);
        $this->assertSame($this->sopir1Profile->id, $profile->duplicate_matched_profile_id);
        $this->assertGreaterThan(0.95, (float) $profile->duplicate_similarity);
        $this->assertSame(3, $profile->quality_metrics['frontal_frames_used'] ?? null);
        $this->assertSame('pending', $profile->status);

        $this->assertTrue(
            AuditLog::where('event', 'biometric.face_duplicate_suspect_detected')
                ->where('auditable_id', $profile->id)
                ->exists()
        );

        // Admin membuka halaman approval tab indikasi duplikat
        $this->actingAs($this->admin)
            ->get(route('attendance.face.index', ['status' => 'duplicate_suspect']))
            ->assertOk()
            ->assertSee('Indikasi Duplikat')
            ->assertSee('Sopir Satu Uji')
            ->assertSee('Sopir Dua Uji');
    }

    public function test_enroll_wajah_berbeda_tidak_memicu_duplicate_suspect(): void
    {
        Http::fake([
            '127.0.0.1:8090/enroll' => Http::response([
                'ok' => true,
                'engine' => '@vladmandic/human',
                'model_version' => '3.3.6-wasm',
                'embedding' => $this->embeddingB,
                'antispoof_score' => 0.90,
                'best_frontal_index' => 0,
                'quality_metrics' => [
                    'total_frames' => 4,
                    'frontal_frames_used' => 4,
                    'avg_confidence' => 0.96,
                    'avg_face_width_ratio' => 0.34,
                    'min_internal_similarity' => 0.92,
                ],
            ], 200),
        ]);

        $this->actingAs($this->sopir2);
        $this->startSession();
        $this->withCredentials();
        $this->withCookie(config('session.cookie'), session()->getId());

        $challengeResp = $this->postJson(route('attendance.face.enroll-challenge'))->assertOk();
        $frames = [
            'data:image/jpeg;base64,'.base64_encode(str_repeat('a', 200)),
            'data:image/jpeg;base64,'.base64_encode(str_repeat('b', 200)),
            'data:image/jpeg;base64,'.base64_encode(str_repeat('c', 200)),
        ];

        $enrollResp = $this->postJson(route('attendance.face.enroll.store'), [
            'challenge_id' => $challengeResp->json('challenge.id'),
            'frames' => $frames,
        ])->assertOk()
            ->assertJsonPath('duplicate_review_required', false);

        $profile = AttendanceFaceProfile::findOrFail($enrollResp->json('profile_id'));
        $this->assertFalse($profile->duplicate_suspect);
        $this->assertNull($profile->duplicate_matched_user_id);
        $this->assertNull($profile->duplicate_similarity);
    }

    public function test_admin_override_wajib_konfirmasi_dan_alasan_saat_menyetujui_duplicate_suspect(): void
    {
        $consent2 = BiometricConsent::where('user_id', $this->sopir2->id)->firstOrFail();

        $suspectProfile = AttendanceFaceProfile::create([
            'user_id' => $this->sopir2->id,
            'biometric_consent_id' => $consent2->id,
            'template' => app(BiometricEncrypter::class)->encryptArray($this->embeddingA),
            'engine' => '@vladmandic/human',
            'model_version' => '3.3.6-wasm',
            'status' => 'pending',
            'duplicate_suspect' => true,
            'duplicate_matched_user_id' => $this->sopir1->id,
            'duplicate_matched_profile_id' => $this->sopir1Profile->id,
            'duplicate_similarity' => 0.8912,
        ]);

        // 1. Gagal jika tidak centang confirm_duplicate_override dan tanpa alasan
        $this->actingAs($this->admin)
            ->post(route('attendance.face.decide', $suspectProfile), [
                'decision' => 'approved',
                'review_note' => 'ok',
            ])
            ->assertSessionHasErrors(['confirm_duplicate_override', 'review_note']);

        $suspectProfile->refresh();
        $this->assertSame('pending', $suspectProfile->status);

        // 2. Berhasil jika konfirmasi dicentang dan alasan valid (misal kasus kembar)
        $reason = 'Terverifikasi kembar identik berdasarkan KTP dan SIM asli di kantor KOBANTER.';
        $this->actingAs($this->admin)
            ->post(route('attendance.face.decide', $suspectProfile), [
                'decision' => 'approved',
                'confirm_duplicate_override' => '1',
                'review_note' => $reason,
            ])
            ->assertSessionHas('success');

        $suspectProfile->refresh();
        $this->assertSame('approved', $suspectProfile->status);
        $this->assertSame($reason, $suspectProfile->duplicate_override_reason);

        $this->assertTrue(
            AuditLog::where('event', 'biometric.face_duplicate_override_approved')
                ->where('auditable_id', $suspectProfile->id)
                ->exists()
        );
    }

    public function test_admin_dapat_menolak_duplicate_suspect_tanpa_centang_override(): void
    {
        $consent2 = BiometricConsent::where('user_id', $this->sopir2->id)->firstOrFail();

        $suspectProfile = AttendanceFaceProfile::create([
            'user_id' => $this->sopir2->id,
            'biometric_consent_id' => $consent2->id,
            'template' => app(BiometricEncrypter::class)->encryptArray($this->embeddingA),
            'engine' => '@vladmandic/human',
            'model_version' => '3.3.6-wasm',
            'status' => 'pending',
            'duplicate_suspect' => true,
            'duplicate_matched_user_id' => $this->sopir1->id,
            'duplicate_matched_profile_id' => $this->sopir1Profile->id,
            'duplicate_similarity' => 0.9100,
        ]);

        $this->actingAs($this->admin)
            ->post(route('attendance.face.decide', $suspectProfile), [
                'decision' => 'rejected',
                'review_note' => 'Wajah sama dengan Sopir Satu Uji, ditolak.',
            ])
            ->assertSessionHas('success');

        $suspectProfile->refresh();
        $this->assertSame('rejected', $suspectProfile->status);
        $this->assertNull($suspectProfile->duplicate_override_reason);

        $this->assertTrue(
            AuditLog::where('event', 'biometric.face_rejected')
                ->where('auditable_id', $suspectProfile->id)
                ->exists()
        );
    }
}
