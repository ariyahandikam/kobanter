<?php

namespace Database\Seeders;

use App\Models\User;
use App\Modules\Attendance\Models\AttendanceSchedule;
use App\Modules\Attendance\Models\AttendanceScheduleRule;
use App\Modules\Attendance\Models\AttendanceUserSchedule;
use App\Modules\Core\Models\UserCategory;
use App\Modules\Core\Models\UserProfile;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        $catKaryawan = UserCategory::where('code', 'karyawan_kantor')->firstOrFail();
        $catPengurus = UserCategory::where('code', 'pengurus_koperasi')->firstOrFail();
        $catSopir = UserCategory::where('code', 'sopir_angkot')->firstOrFail();

        $superAdmin = User::updateOrCreate(
            ['username' => 'superadmin'],
            [
                'identity_number' => 'DEMO-SA-001',
                'name' => '[DEMO] Super Admin KOBANTER',
                'email' => 'superadmin.demo@kobanter.local',
                'phone' => '080000000001',
                'password' => Hash::make('SuperAdmin#2026'),
                'user_category_id' => $catKaryawan->id,
                'status' => 'active',
                'must_change_password' => false,
            ]
        );
        $superAdmin->syncRoles(['Super Admin']);
        UserProfile::firstOrCreate(['user_id' => $superAdmin->id], ['joined_at' => now()->toDateString()]);

        $admin = User::updateOrCreate(
            ['username' => 'admin'],
            [
                'identity_number' => 'DEMO-ADM-001',
                'name' => '[DEMO] Admin Operasional',
                'email' => 'admin.demo@kobanter.local',
                'phone' => '080000000002',
                'password' => Hash::make('Admin#2026'),
                'user_category_id' => $catKaryawan->id,
                'status' => 'active',
                'must_change_password' => false,
            ]
        );
        $admin->syncRoles(['Admin']);
        UserProfile::firstOrCreate(['user_id' => $admin->id], ['joined_at' => now()->toDateString()]);

        $pimpinan = User::updateOrCreate(
            ['username' => 'pimpinan'],
            [
                'identity_number' => 'DEMO-PMP-001',
                'name' => '[DEMO] Pimpinan KOBANTER',
                'email' => 'pimpinan.demo@kobanter.local',
                'phone' => '080000000003',
                'password' => Hash::make('Pimpinan#2026'),
                'user_category_id' => $catPengurus->id,
                'status' => 'active',
                'must_change_password' => false,
            ]
        );
        $pimpinan->syncRoles(['Pimpinan']);
        UserProfile::firstOrCreate(['user_id' => $pimpinan->id], ['joined_at' => now()->toDateString()]);

        // Jadwal kerja DEMO (fleksibel per penugasan sopir)
        $schedPagi = AttendanceSchedule::updateOrCreate(
            ['name' => '[DEMO] Jadwal Pagi Sopir'],
            [
                'type' => 'fixed',
                'late_tolerance_minutes' => 15,
                'checkin_open_before_minutes' => 60,
                'max_sessions_per_day' => 1,
                'min_work_minutes' => 480,
                'is_active' => true,
                'description' => 'Jadwal contoh shift pagi Senin–Sabtu (dapat diubah Admin)',
            ]
        );

        foreach (range(1, 7) as $day) {
            AttendanceScheduleRule::updateOrCreate(
                [
                    'attendance_schedule_id' => $schedPagi->id,
                    'day_of_week' => $day,
                    'sequence' => 1,
                ],
                [
                    'is_working_day' => $day <= 6,
                    'start_time' => $day <= 6 ? '06:00:00' : null,
                    'end_time' => $day <= 6 ? '15:00:00' : null,
                    'crosses_midnight' => false,
                ]
            );
        }

        $schedSiang = AttendanceSchedule::updateOrCreate(
            ['name' => '[DEMO] Jadwal Fleksibel Sopir'],
            [
                'type' => 'flexible',
                'late_tolerance_minutes' => 30,
                'checkin_open_before_minutes' => 90,
                'max_sessions_per_day' => 1,
                'min_work_minutes' => 420,
                'is_active' => true,
                'description' => 'Jadwal contoh fleksibel dengan durasi minimal 7 jam',
            ]
        );

        foreach (range(1, 7) as $day) {
            AttendanceScheduleRule::updateOrCreate(
                [
                    'attendance_schedule_id' => $schedSiang->id,
                    'day_of_week' => $day,
                    'sequence' => 1,
                ],
                [
                    'is_working_day' => true,
                    'start_time' => '08:00:00',
                    'end_time' => '17:00:00',
                    'latest_check_in' => '11:00:00',
                    'crosses_midnight' => false,
                ]
            );
        }

        // Data Sopir DEMO (TIDAK menggunakan data pribadi asli dan TIDAK mengisi koordinat lokasi operasional fiktif)
        $demoDrivers = [
            [
                'username' => 'demo.sopir1',
                'identity_number' => 'DEMO-SPR-001',
                'name' => '[DEMO] Sopir Uji 01',
                'phone' => '080000000101',
                'status' => 'active',
                'sim' => 'DEMO-SIM-A-001',
                'route' => '[DEMO] Trayek Uji A',
                'schedule_id' => $schedPagi->id,
            ],
            [
                'username' => 'demo.sopir2',
                'identity_number' => 'DEMO-SPR-002',
                'name' => '[DEMO] Sopir Uji 02',
                'phone' => '080000000102',
                'status' => 'active',
                'sim' => 'DEMO-SIM-A-002',
                'route' => '[DEMO] Trayek Uji B',
                'schedule_id' => $schedSiang->id,
            ],
            [
                'username' => 'demo.sopir3',
                'identity_number' => 'DEMO-SPR-003',
                'name' => '[DEMO] Sopir Uji 03 (Nonaktif)',
                'phone' => '080000000103',
                'status' => 'inactive',
                'sim' => 'DEMO-SIM-A-003',
                'route' => '[DEMO] Trayek Uji C',
                'schedule_id' => null,
            ],
        ];

        foreach ($demoDrivers as $drv) {
            $user = User::updateOrCreate(
                ['username' => $drv['username']],
                [
                    'identity_number' => $drv['identity_number'],
                    'name' => $drv['name'],
                    'phone' => $drv['phone'],
                    'password' => Hash::make('SopirDemo#2026'),
                    'user_category_id' => $catSopir->id,
                    'status' => $drv['status'],
                    'must_change_password' => false,
                    'deactivated_at' => $drv['status'] === 'inactive' ? now() : null,
                    'deactivated_by' => $drv['status'] === 'inactive' ? $admin->id : null,
                ]
            );
            $user->syncRoles(['Pengguna']);

            UserProfile::updateOrCreate(
                ['user_id' => $user->id],
                [
                    'gender' => 'L',
                    'joined_at' => now()->subMonths(2)->toDateString(),
                    'driver_license_number' => $drv['sim'],
                    'route_info' => $drv['route'],
                    'notes' => 'Akun data DEMO untuk pengujian lokal.',
                ]
            );

            if ($drv['schedule_id']) {
                AttendanceUserSchedule::firstOrCreate(
                    [
                        'user_id' => $user->id,
                        'effective_from' => now()->startOfMonth()->toDateString(),
                    ],
                    [
                        'attendance_schedule_id' => $drv['schedule_id'],
                        'effective_until' => null,
                        'assigned_by' => $admin->id,
                        'notes' => 'Penugasan jadwal DEMO awal',
                    ]
                );
            }
        }
    }
}
