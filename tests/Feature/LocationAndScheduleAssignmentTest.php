<?php

namespace Tests\Feature;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceLocation;
use App\Modules\Attendance\Models\AttendanceLocationUser;
use App\Modules\Attendance\Services\LocationAssignmentService;
use App\Modules\Core\Models\UserCategory;
use Database\Seeders\CoreMasterSeeder;
use Database\Seeders\RolePermissionSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

class LocationAndScheduleAssignmentTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        $this->seed([RolePermissionSeeder::class, CoreMasterSeeder::class]);
    }

    public function test_penugasan_lokasi_mencegah_overlap_dan_menjaga_riwayat(): void
    {
        $catSopir = UserCategory::where('code', 'sopir_angkot')->firstOrFail();
        $catKaryawan = UserCategory::where('code', 'karyawan_kantor')->firstOrFail();

        $admin = User::create([
            'username' => 'adm_loc',
            'name' => 'Admin Loc',
            'password' => Hash::make('Admin#2026'),
            'user_category_id' => $catKaryawan->id,
            'status' => 'active',
        ]);
        $admin->syncRoles(['Admin']);

        $driver = User::create([
            'username' => 'drv_loc',
            'name' => 'Sopir Loc',
            'password' => Hash::make('Sopir#2026'),
            'user_category_id' => $catSopir->id,
            'status' => 'active',
        ]);

        $loc = AttendanceLocation::create([
            'name' => 'Titik Uji A',
            'latitude' => -6.9175000,
            'longitude' => 107.6191000,
            'radius_meters' => 100,
            'is_active' => true,
        ]);

        $svc = app(LocationAssignmentService::class);

        $first = $svc->assign($driver, $loc, '2026-01-01', null, true, $admin->id);
        $this->assertNull($first->effective_until);

        // Tumpang tindih tanpa closeExistingOpen harus gagal
        $this->expectException(ValidationException::class);
        try {
            $svc->assign($driver, $loc, '2026-02-01', null, false, $admin->id, null, false);
        } finally {
            // Dengan akhiri otomatis, riwayat lama tetap tersimpan dengan effective_until = 2026-01-31
            $second = $svc->assign($driver, $loc, '2026-02-01', null, true, $admin->id, 'Perpanjangan', true);
            $first->refresh();
            $this->assertSame('2026-01-31', $first->effective_until->toDateString());
            $this->assertNull($second->effective_until);
            $this->assertSame(2, AttendanceLocationUser::where('user_id', $driver->id)->count());
        }
    }
}
