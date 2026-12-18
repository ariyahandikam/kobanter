<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceChallenge;
use App\Modules\Attendance\Models\AttendanceFaceProfile;
use App\Modules\Attendance\Models\AttendanceLocation;
use App\Modules\Attendance\Models\AttendanceLocationUser;
use App\Modules\Attendance\Models\AttendanceSchedule;
use App\Modules\Attendance\Models\AttendanceScheduleRule;
use App\Modules\Attendance\Models\AttendanceSession;
use App\Modules\Attendance\Models\AttendanceSessionRevision;
use App\Modules\Attendance\Models\AttendanceUserSchedule;
use App\Modules\Attendance\Models\BiometricConsent;
use App\Modules\Attendance\Services\AttendanceService;
use App\Modules\Attendance\Services\GeofenceService;
use App\Modules\Core\Models\UserCategory;
use App\Support\BiometricEncrypter;
use Database\Seeders\CoreMasterSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class AttendanceGeoAndSessionTest extends TestCase
{
    use RefreshDatabase;

    private User $driver;

    private User $admin;

    private AttendanceLocation $location;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, CoreMasterSeeder::class]);
        Storage::fake('local');

        $catSopir = UserCategory::where('code', 'sopir_angkot')->firstOrFail();
        $catKaryawan = UserCategory::where('code', 'karyawan_kantor')->firstOrFail();

        $this->admin = User::create([
            'username' => 'adm_att',
            'name' => 'Admin Att',
            'password' => Hash::make('Admin#2026'),
            'user_category_id' => $catKaryawan->id,
            'status' => 'active',
        ]);
        $this->admin->syncRoles(['Admin']);

        $this->driver = User::create([
            'username' => 'drv_att',
            'name' => 'Sopir Att',
            'password' => Hash::make('Sopir#2026'),
            'user_category_id' => $catSopir->id,
            'status' => 'active',
        ]);
        $this->driver->syncRoles(['Pengguna']);

        $this->location = AttendanceLocation::create([
            'name' => 'Lokasi Uji',
            'latitude' => -6.9175000,
            'longitude' => 107.6191000,
            'radius_meters' => 100,
            'is_active' => true,
        ]);

        AttendanceLocationUser::create([
            'user_id' => $this->driver->id,
            'attendance_location_id' => $this->location->id,
            'effective_from' => now()->subDays(5)->toDateString(),
            'effective_until' => null,
            'is_primary' => true,
            'assigned_by' => $this->admin->id,
        ]);

        $schedule = AttendanceSchedule::create([
            'name' => 'Jadwal Uji',
            'type' => 'fixed',
            'late_tolerance_minutes' => 15,
            'checkin_open_before_minutes' => 60,
            'max_sessions_per_day' => 1,
        ]);

        foreach (range(1, 7) as $dow) {
            AttendanceScheduleRule::create([
                'attendance_schedule_id' => $schedule->id,
                'day_of_week' => $dow,
                'sequence' => 1,
                'is_working_day' => true,
                'start_time' => '06:00:00',
                'end_time' => '15:00:00',
            ]);
        }

        AttendanceUserSchedule::create([
            'user_id' => $this->driver->id,
            'attendance_schedule_id' => $schedule->id,
            'effective_from' => now()->subDays(5)->toDateString(),
            'assigned_by' => $this->admin->id,
        ]);

        // Siapkan consent + profil wajah disetujui untuk uji alur penuh
        $consent = BiometricConsent::create([
            'user_id' => $this->driver->id,
            'notice_version' => 'v1.0-2026',
            'consented_at' => now(),
        ]);

        AttendanceFaceProfile::create([
            'user_id' => $this->driver->id,
            'biometric_consent_id' => $consent->id,
            'template' => app(BiometricEncrypter::class)->encryptArray(array_fill(0, 128, 0.1)),
            'engine' => '@vladmandic/human',
            'model_version' => 'test-v1',
            'status' => 'approved',
            'reviewed_by' => $this->admin->id,
            'reviewed_at' => now(),
        ]);
    }

    public function test_haversine_dan_validasi_gps_tiga_zona_serta_challenge_tidak_diterbitkan_saat_gagal(): void
    {
        $geo = app(GeofenceService::class);
        $this->assertSame(0.0, $geo->haversineMeters(-6.9175, 107.6191, -6.9175, 107.6191));

        $this->actingAs($this->driver);
        $this->startSession();
        $this->withCredentials();
        $this->withCookie(config('session.cookie'), session()->getId());

        // 1. Akurasi > 50m ditolak & challenge tidak dibuat
        $this->postJson(route('attendance.clock.preflight-geo'), [
                'latitude' => -6.9175,
                'longitude' => 107.6191,
                'accuracy' => 75,
                'gps_timestamp_ms' => now()->getTimestampMs(),
                'client_timestamp_ms' => now()->getTimestampMs(),
            ])
            ->assertStatus(422)
            ->assertJsonPath('reason_code', 'GPS_ACCURACY_LOW')
            ->assertJsonPath('challenge', null);

        $this->assertSame(0, AttendanceChallenge::count());

        // 2. Luar radius (~500m) ditolak & challenge tidak dibuat
        $this->postJson(route('attendance.clock.preflight-geo'), [
                'latitude' => -6.9220,
                'longitude' => 107.6191,
                'accuracy' => 10,
                'gps_timestamp_ms' => now()->getTimestampMs(),
                'client_timestamp_ms' => now()->getTimestampMs(),
            ])
            ->assertStatus(422)
            ->assertJsonPath('reason_code', 'OUTSIDE_RADIUS')
            ->assertJsonPath('challenge', null);

        $this->assertSame(0, AttendanceChallenge::count());

        // 3. Zona batas: jarak ~80m + akurasi 30m = 110m > 100m -> retry 2x sebelum passed_boundary
        $r1 = $this->postJson(route('attendance.clock.preflight-geo'), [
                'latitude' => -6.91822,
                'longitude' => 107.6191,
                'accuracy' => 30,
                'gps_timestamp_ms' => now()->getTimestampMs(),
                'client_timestamp_ms' => now()->getTimestampMs(),
            ])
            ->assertOk()
            ->assertJsonPath('needs_retry', true)
            ->assertJsonPath('challenge', null);

        $preflightId = $r1->json('preflight_id');

        $this->postJson(route('attendance.clock.preflight-geo'), [
                'latitude' => -6.91822,
                'longitude' => 107.6191,
                'accuracy' => 30,
                'preflight_id' => $preflightId,
            ])
            ->assertOk()
            ->assertJsonPath('needs_retry', true)
            ->assertJsonPath('challenge', null);

        // Retry ke-2 habis -> lanjut dengan pending_review + challenge diterbitkan
        $this->postJson(route('attendance.clock.preflight-geo'), [
                'latitude' => -6.91822,
                'longitude' => 107.6191,
                'accuracy' => 30,
                'preflight_id' => $preflightId,
            ])
            ->assertOk()
            ->assertJsonPath('can_proceed', true)
            ->assertJsonPath('zone', 'boundary')
            ->assertJsonStructure(['challenge' => ['id', 'steps']]);
    }

    public function test_checkin_checkout_penuh_anti_replay_dan_anti_ganda(): void
    {
        Http::fake([
            '127.0.0.1:8090/verify' => Http::response([
                'ok' => true,
                'verified' => true,
                'similarity' => 0.88,
                'antispoof_score' => 0.91,
                'challenge_passed' => true,
            ], 200),
        ]);

        $this->actingAs($this->driver);
        $this->startSession();
        $this->withCredentials();
        $this->withCookie(config('session.cookie'), session()->getId());

        // Preflight GPS dalam radius
        $pf = $this->postJson(route('attendance.clock.preflight-geo'), [
                'latitude' => -6.9175,
                'longitude' => 107.6191,
                'accuracy' => 10,
                'gps_timestamp_ms' => now()->getTimestampMs(),
                'client_timestamp_ms' => now()->getTimestampMs(),
            ])
            ->assertOk()
            ->assertJsonPath('zone', 'inside');

        $challengeId = $pf->json('challenge.id');
        $fakeFrames = ['data:image/jpeg;base64,'.base64_encode(str_repeat('a', 200)), 'data:image/jpeg;base64,'.base64_encode(str_repeat('b', 200))];

        // Check-in berhasil
        $this->postJson(route('attendance.clock.submit'), [
                'challenge_id' => $challengeId,
                'frames' => $fakeFrames,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseHas('attendance_sessions', [
            'user_id' => $this->driver->id,
            'status' => 'open',
            'validation_status' => 'valid',
        ]);

        // Replay challenge yang sama harus ditolak
        $this->postJson(route('attendance.clock.submit'), [
                'challenge_id' => $challengeId,
                'frames' => $fakeFrames,
            ])
            ->assertStatus(422);

        // Preflight Check-out & submit
        $pfOut = $this->postJson(route('attendance.clock.preflight-geo'), [
                'latitude' => -6.9175,
                'longitude' => 107.6191,
                'accuracy' => 10,
            ])
            ->assertOk()
            ->assertJsonPath('action', 'check_out');

        $this->postJson(route('attendance.clock.submit'), [
                'challenge_id' => $pfOut->json('challenge.id'),
                'frames' => $fakeFrames,
            ])
            ->assertOk()
            ->assertJsonPath('ok', true);

        $this->assertDatabaseHas('attendance_sessions', [
            'user_id' => $this->driver->id,
            'status' => 'closed',
        ]);

        // Percobaan check-in kedua hari yang sama ditolak (max_sessions_per_day = 1)
        $this->postJson(route('attendance.clock.preflight-geo'), [
                'latitude' => -6.9175,
                'longitude' => 107.6191,
                'accuracy' => 10,
            ])
            ->assertStatus(422)
            ->assertJsonPath('reason_code', 'SESSION_LIMIT');
    }

    public function test_sesi_incomplete_tidak_mengunci_checkin_hari_berikutnya(): void
    {
        // Buat sesi terbuka kemarin tanpa check_out_at
        $yesterday = AttendanceSession::create([
            'user_id' => $this->driver->id,
            'work_date' => now()->subDay()->toDateString(),
            'session_no' => 1,
            'check_in_at' => now()->subDay()->setTime(7, 0),
            'check_out_at' => null,
            'status' => 'open',
            'validation_status' => 'valid',
            'source' => 'face',
        ]);

        // Tandai incomplete -> open_marker menjadi NULL walau check_out_at masih NULL
        $marked = app(AttendanceService::class)->markStaleOpenSessionsIncomplete();
        $this->assertSame(1, $marked);

        $yesterday->refresh();
        $this->assertSame('incomplete', $yesterday->status);
        $this->assertNull($yesterday->check_out_at);

        // Hari ini sopir HARUS bisa membuat sesi open baru tanpa melanggar unique open_marker
        $todaySession = AttendanceSession::create([
            'user_id' => $this->driver->id,
            'work_date' => now()->toDateString(),
            'session_no' => 1,
            'check_in_at' => now(),
            'check_out_at' => null,
            'status' => 'open',
            'validation_status' => 'valid',
            'source' => 'face',
        ]);

        $this->assertSame('open', $todaySession->status);

        // Koreksi manual Admin menyimpan revisi tanpa menghapus sesi asli
        $this->actingAs($this->admin)
            ->post(route('attendance.review.manual-correction', $yesterday), [
                'check_in_at' => $yesterday->check_in_at->format('Y-m-d H:i:s'),
                'check_out_at' => now()->subDay()->setTime(16, 0)->format('Y-m-d H:i:s'),
                'status' => 'closed',
                'validation_status' => 'valid',
                'late_minutes' => 0,
                'reason' => 'Sopir lupa check-out kemarin',
            ])
            ->assertSessionHas('success');

        $this->assertSame(1, AttendanceSessionRevision::where('attendance_session_id', $yesterday->id)->count());

        // Export CSV laporan berhasil
        $this->actingAs($this->admin)
            ->get(route('attendance.reports.export-csv', [
                'from' => now()->subDays(2)->toDateString(),
                'to' => now()->toDateString(),
            ]))
            ->assertOk()
            ->assertHeader('content-type', 'text/csv; charset=UTF-8');
    }

    public function test_countdown_jadwal_dinamis_checkin_checkout_dan_lewati_hari_libur(): void
    {
        $schedule = AttendanceSchedule::create([
            'name' => 'Jadwal Countdown Uji',
            'type' => 'fixed',
            'late_tolerance_minutes' => 15,
            'checkin_open_before_minutes' => 60,
            'max_sessions_per_day' => 1,
        ]);

        // Senin–Sabtu (1..6) 06:00–15:00, Minggu (7) Libur
        foreach (range(1, 7) as $dow) {
            AttendanceScheduleRule::create([
                'attendance_schedule_id' => $schedule->id,
                'day_of_week' => $dow,
                'sequence' => 1,
                'is_working_day' => $dow <= 6,
                'start_time' => $dow <= 6 ? '06:00:00' : null,
                'end_time' => $dow <= 6 ? '15:00:00' : null,
            ]);
        }

        $schedule->load('rules');
        $saturdayMorning = \Illuminate\Support\Carbon::parse('2026-12-19 05:30:00', config('app.timezone')); // Sabtu

        // 1. Belum check-in -> target 06:00 WIB
        $ci = $schedule->countdownPayload('check_in', null, $saturdayMorning);
        $this->assertSame('check_in', $ci['mode']);
        $this->assertSame('06:00 WIB', $ci['target_label']);
        $this->assertSame('06:15 WIB', $ci['deadline_label']);

        // 2. Sudah check-in -> target Check-out 15:00 WIB
        $co = $schedule->countdownPayload('check_out', null, $saturdayMorning->copy()->setTime(10, 0));
        $this->assertSame('check_out', $co['mode']);
        $this->assertSame('15:00 WIB', $co['target_label']);

        // 3. Sudah check-out Sabtu sore -> lewati Minggu (libur), langsung ke Senin 06:00 WIB
        $next = $schedule->countdownPayload('completed', null, $saturdayMorning->copy()->setTime(15, 30));
        $this->assertSame('next_check_in', $next['mode']);
        $this->assertStringContainsString('Senin', $next['target_label']);
        $this->assertStringContainsString('06:00 WIB', $next['target_label']);
    }
}
