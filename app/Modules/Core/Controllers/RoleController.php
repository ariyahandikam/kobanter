<?php

namespace App\Modules\Core\Controllers;

use App\Http\Controllers\Controller;
use App\Support\AuditLogger;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Spatie\Permission\PermissionRegistrar;

class RoleController extends Controller
{
    public function index(): View
    {
        $roles = Role::with('permissions')
            ->withCount('users')
            ->orderByRaw("CASE name WHEN 'Super Admin' THEN 1 WHEN 'Admin' THEN 2 WHEN 'Pimpinan' THEN 3 WHEN 'Pengguna' THEN 4 ELSE 5 END")
            ->orderBy('name')
            ->get();

        $allPermissions = Permission::orderBy('name')->get()->keyBy('name');
        $catalog = self::permissionCatalog();

        $groupedPermissions = [];
        $mappedNames = [];

        foreach ($catalog as $groupTitle => $items) {
            $groupPerms = [];
            foreach ($items as $permName => $meta) {
                if ($allPermissions->has($permName)) {
                    $groupPerms[] = [
                        'model' => $allPermissions->get($permName),
                        'label' => $meta['label'],
                        'desc' => $meta['desc'],
                    ];
                    $mappedNames[] = $permName;
                }
            }
            if (! empty($groupPerms)) {
                $groupedPermissions[$groupTitle] = $groupPerms;
            }
        }

        // Fallback aman jika kelak ada hak akses baru yang belum diberi label khusus
        $unmapped = $allPermissions->except($mappedNames);
        if ($unmapped->isNotEmpty()) {
            $groupedPermissions['Hak Akses Lainnya'] = $unmapped->map(fn ($p) => [
                'model' => $p,
                'label' => ucwords(str_replace(['.', '-', '_'], ' ', $p->name)),
                'desc' => 'Hak akses tambahan sistem',
            ])->values()->all();
        }

        $roleDescriptions = [
            'Super Admin' => 'Pemilik kendali penuh atas seluruh fitur, data, dan pengaturan keamanan sistem.',
            'Admin' => 'Pengelola operasional harian: data driver, rekrutmen, kontrak, jadwal, lokasi, dan review absensi.',
            'Pimpinan' => 'Pemantau ringkasan dashboard, laporan absensi, serta data kemitraan tanpa mengubah data.',
            'Pengguna' => 'Akun operasional Driver Angkot / anggota untuk absensi, registrasi wajah, dan melihat sertifikat.',
        ];

        return view('core.roles.index', compact('roles', 'groupedPermissions', 'roleDescriptions'));
    }

    /**
     * Kamus bahasa manusia (Bahasa Indonesia awam) untuk seluruh hak akses sistem.
     *
     * @return array<string, array<string, array{label:string,desc:string}>>
     */
    private static function permissionCatalog(): array
    {
        return [
            'Dashboard' => [
                'dashboard.admin' => [
                    'label' => 'Dashboard Operasional Admin',
                    'desc' => 'Melihat ringkasan absensi harian, antrean review, dan aktivitas driver',
                ],
                'dashboard.executive' => [
                    'label' => 'Dashboard Pimpinan',
                    'desc' => 'Melihat ringkasan eksekutif dan performa kehadiran bulanan',
                ],
            ],
            'Pengguna & Driver' => [
                'drivers.manage' => [
                    'label' => 'Kelola Data Driver',
                    'desc' => 'Menambah, mengubah, dan melihat profil driver angkot',
                ],
                'users.view' => [
                    'label' => 'Lihat Daftar Pengguna',
                    'desc' => 'Melihat daftar akun pengguna di sistem',
                ],
                'users.create' => [
                    'label' => 'Tambah Pengguna Baru',
                    'desc' => 'Membuat akun baru langsung oleh Admin',
                ],
                'users.update' => [
                    'label' => 'Ubah Data Pengguna',
                    'desc' => 'Mengedit biodata, kategori, dan role akun pengguna',
                ],
                'users.toggle-status' => [
                    'label' => 'Aktifkan / Nonaktifkan Akun',
                    'desc' => 'Menonaktifkan atau mengaktifkan kembali akses login akun',
                ],
                'users.reset-password' => [
                    'label' => 'Reset Password Pengguna',
                    'desc' => 'Menerbitkan password sementara baru bagi pengguna yang lupa',
                ],
                'categories.manage' => [
                    'label' => 'Kelola Kategori Pengguna',
                    'desc' => 'Mengatur kategori seperti Driver Angkot, Karyawan, dan Pengurus',
                ],
                'registrations.view' => [
                    'label' => 'Lihat Pendaftaran Mandiri',
                    'desc' => 'Melihat antrean pendaftaran akun mandiri kategori umum',
                ],
                'registrations.view-documents' => [
                    'label' => 'Lihat Berkas Pendaftaran',
                    'desc' => 'Membuka foto/scan dokumen lampiran pendaftar mandiri',
                ],
                'registrations.approve' => [
                    'label' => 'Setujui / Tolak Pendaftaran',
                    'desc' => 'Memutuskan persetujuan pembuatan akun pendaftar baru',
                ],
            ],
            'Recruitment & Kontrak Mitra Driver' => [
                'recruitment.view' => [
                    'label' => 'Lihat Data Recruitment Driver',
                    'desc' => 'Melihat daftar calon driver beserta berkas KTP/SIM yang diunggah',
                ],
                'recruitment.manage' => [
                    'label' => 'Proses Seleksi Recruitment',
                    'desc' => 'Verifikasi berkas, isi checklist kantor, minta revisi, dan lulus/tolak calon',
                ],
                'contracts.view' => [
                    'label' => 'Lihat & Cetak Draft Kontrak',
                    'desc' => 'Melihat daftar kontrak kerja mitra driver dan mencetak draft TTD',
                ],
                'contracts.manage' => [
                    'label' => 'Kelola Kontrak Mitra Driver',
                    'desc' => 'Membuat kontrak baru/eksisting, mengaktifkan scan TTD, perpanjang, dan putus kontrak',
                ],
                'certificates.view' => [
                    'label' => 'Lihat & Cetak Sertifikat Mitra',
                    'desc' => 'Melihat daftar sertifikat resmi driver dan mencetak format A4 ber-QR',
                ],
                'certificates.manage' => [
                    'label' => 'Cabut Sertifikat Mitra',
                    'desc' => 'Mencabut status berlaku sertifikat driver secara manual',
                ],
            ],
            'Lokasi & Jadwal Kerja' => [
                'attendance.locations.manage' => [
                    'label' => 'Kelola Lokasi & Penugasan Lokasi',
                    'desc' => 'Menambah titik GPS/radius pool dan menugaskannya ke driver',
                ],
                'attendance.schedules.manage' => [
                    'label' => 'Kelola Jadwal Kerja & Penugasan',
                    'desc' => 'Mengatur jadwal tetap/fleksibel, toleransi terlambat, dan penugasan driver',
                ],
            ],
            'Presensi & Laporan Absensi' => [
                'attendance.clock' => [
                    'label' => 'Lakukan Absensi (Check-in & Check-out)',
                    'desc' => 'Menggunakan fitur absensi GPS dan wajah melalui HP',
                ],
                'attendance.monitor' => [
                    'label' => 'Pantau Monitoring Absensi',
                    'desc' => 'Melihat daftar kehadiran driver secara langsung setiap hari',
                ],
                'attendance.review' => [
                    'label' => 'Review Absensi & Zona Batas',
                    'desc' => 'Meninjau absensi yang berada di batas radius atau memiliki catatan khusus',
                ],
                'attendance.reports' => [
                    'label' => 'Lihat, Cetak & Export Laporan',
                    'desc' => 'Membuka laporan kehadiran periodik, cetak, dan unduh file CSV',
                ],
                'attendance.correction.request' => [
                    'label' => 'Ajukan Koreksi Absensi',
                    'desc' => 'Mengajukan perbaikan jam masuk/pulang ke Admin',
                ],
                'attendance.correction.approve' => [
                    'label' => 'Setujui / Tolak Pengajuan Koreksi',
                    'desc' => 'Memproses permohonan koreksi absensi yang diajukan driver',
                ],
                'attendance.correction.manual' => [
                    'label' => 'Koreksi Absensi Manual',
                    'desc' => 'Memperbaiki data absensi secara manual dengan alasan dan riwayat perubahan',
                ],
            ],
            'Verifikasi & Data Wajah' => [
                'attendance.face.enroll' => [
                    'label' => 'Daftar Wajah Sendiri',
                    'desc' => 'Merekam wajah sendiri melalui kamera untuk kebutuhan absensi',
                ],
                'attendance.face.approve' => [
                    'label' => 'Setujui / Tolak Verifikasi Wajah',
                    'desc' => 'Menyetujui registrasi wajah driver termasuk penanganan indikasi duplikat/kembar',
                ],
                'attendance.face.view-biometric' => [
                    'label' => 'Lihat Foto Referensi Wajah',
                    'desc' => 'Membuka foto referensi wajah driver yang tersimpan terenkripsi',
                ],
                'attendance.face.revoke' => [
                    'label' => 'Cabut & Hapus Data Wajah',
                    'desc' => 'Menghapus permanen data wajah agar driver bisa mendaftar ulang',
                ],
            ],
            'Pengaturan Sistem & Keamanan' => [
                'roles.manage' => [
                    'label' => 'Kelola Role & Hak Akses',
                    'desc' => 'Mengubah daftar hak akses untuk setiap peran di sistem',
                ],
                'settings.manage' => [
                    'label' => 'Ubah Pengaturan Sistem',
                    'desc' => 'Mengatur radius default, masa tenggang kontrak, template pasal, dan ambang wajah',
                ],
                'audit.view' => [
                    'label' => 'Lihat Catatan Audit (Audit Log)',
                    'desc' => 'Memantau seluruh riwayat aktivitas penting yang terjadi di sistem',
                ],
            ],
        ];
    }

    public function update(Request $request, Role $role): RedirectResponse
    {
        if ($role->name === 'Super Admin') {
            return back()->with('warning', 'Super Admin selalu memiliki seluruh hak akses sistem.');
        }

        $validated = $request->validate([
            'permissions' => ['nullable', 'array'],
            'permissions.*' => ['string', 'exists:permissions,name'],
        ]);

        $old = $role->permissions->pluck('name')->all();
        $new = $validated['permissions'] ?? [];

        $role->syncPermissions($new);
        app(PermissionRegistrar::class)->forgetCachedPermissions();

        AuditLogger::log('core', 'role.permissions_updated', $role, ['permissions' => $old], ['permissions' => $new]);

        return back()->with('success', "Hak akses untuk role {$role->name} berhasil diperbarui.");
    }
}
