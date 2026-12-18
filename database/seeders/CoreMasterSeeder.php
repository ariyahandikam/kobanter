<?php

namespace Database\Seeders;

use App\Modules\Core\Models\Setting;
use App\Modules\Core\Models\UserCategory;
use Illuminate\Database\Seeder;

class CoreMasterSeeder extends Seeder
{
    public function run(): void
    {
        $categories = [
            [
                'code' => 'karyawan_kantor',
                'name' => 'Karyawan Kantor',
                'description' => 'Pegawai operasional kantor KOBANTER (absensi belum diaktifkan pada MVP Tahap 1)',
                'requires_attendance' => false,
                'allow_self_registration' => false,
                'required_document_types' => ['ktp', 'kartu_kobanter'],
                'is_active' => true,
            ],
            [
                'code' => 'pengurus_koperasi',
                'name' => 'Pengurus Koperasi',
                'description' => 'Pengurus dan pimpinan Koperasi Bandung Tertib Baru',
                'requires_attendance' => false,
                'allow_self_registration' => false,
                'required_document_types' => ['ktp'],
                'is_active' => true,
            ],
            [
                'code' => 'anggota_koperasi',
                'name' => 'Anggota Koperasi',
                'description' => 'Anggota resmi KOBANTER',
                'requires_attendance' => false,
                'allow_self_registration' => true,
                'required_document_types' => ['ktp', 'kartu_kobanter'],
                'is_active' => true,
            ],
            [
                'code' => 'sopir_angkot',
                'name' => 'Driver Angkot',
                'description' => 'Pengemudi angkot KOBANTER — kategori aktif untuk modul absensi MVP Tahap 1',
                'requires_attendance' => true,
                'allow_self_registration' => true,
                'required_document_types' => ['ktp', 'sim', 'kartu_kobanter'],
                'is_active' => true,
            ],
        ];

        foreach ($categories as $category) {
            UserCategory::updateOrCreate(
                ['code' => $category['code']],
                $category
            );
        }

        $settings = [
            ['group' => 'general', 'key' => 'organization_name', 'value' => 'Koperasi Bandung Tertib Baru (KOBANTER)', 'type' => 'string', 'label' => 'Nama Organisasi', 'description' => 'Nama resmi yang ditampilkan pada laporan dan antarmuka'],
            ['group' => 'attendance', 'key' => 'default_radius_meters', 'value' => '100', 'type' => 'integer', 'label' => 'Radius Default Absensi (meter)', 'description' => 'Nilai awal radius saat menambahkan lokasi baru'],
            ['group' => 'attendance', 'key' => 'max_gps_accuracy_meters', 'value' => '50', 'type' => 'integer', 'label' => 'Batas Maksimum Akurasi GPS (meter)', 'description' => 'Bacaan GPS di atas nilai ini ditolak'],
            ['group' => 'attendance', 'key' => 'max_gps_age_seconds', 'value' => '60', 'type' => 'integer', 'label' => 'Usia Maksimum Data GPS (detik)', 'description' => 'Data GPS lebih tua dari nilai ini dianggap basi'],
            ['group' => 'attendance', 'key' => 'max_boundary_retries', 'value' => '2', 'type' => 'integer', 'label' => 'Maksimal Retry GPS Zona Batas', 'description' => 'Jumlah pengambilan ulang lokasi saat di batas radius'],
            ['group' => 'attendance', 'key' => 'boundary_policy', 'value' => 'pending_review', 'type' => 'string', 'label' => 'Kebijakan Zona Batas Setelah Retry', 'description' => 'pending_review atau reject'],
            ['group' => 'attendance', 'key' => 'late_calculation_mode', 'value' => 'after_tolerance', 'type' => 'string', 'label' => 'Mode Hitung Keterlambatan', 'description' => 'from_start (dari jam masuk) atau after_tolerance (setelah lewat toleransi)'],
            ['group' => 'attendance', 'key' => 'temp_password_ttl_hours', 'value' => '48', 'type' => 'integer', 'label' => 'Masa Berlaku Password Sementara (jam)', 'description' => 'Batas waktu login pertama setelah password sementara diterbitkan'],
            ['group' => 'general', 'key' => 'temp_password_mode', 'value' => 'fixed', 'type' => 'string', 'label' => 'Mode Password Sementara Awal', 'description' => 'fixed = gunakan password awal seragam (tetap wajib ganti saat login pertama); random = kode acak 12 karakter'],
            ['group' => 'general', 'key' => 'temp_password_default_value', 'value' => 'Kobanter2026', 'type' => 'string', 'label' => 'Password Awal Seragam (Mode Fixed)', 'description' => 'Digunakan jika Mode Password Sementara = fixed (minimal 8 karakter, otomatis hangus setelah dipakai atau melewati TTL)'],
            ['group' => 'biometric', 'key' => 'face_similarity_threshold', 'value' => '0.65', 'type' => 'float', 'label' => 'Ambang Kemiripan Wajah 1:1 (0-1)', 'description' => 'Dikalibrasi ulang saat PoC'],
            ['group' => 'biometric', 'key' => 'face_duplicate_warning_threshold', 'value' => '0.62', 'type' => 'float', 'label' => 'Ambang Peringatan Duplikat Wajah 1:N (0-1)', 'description' => 'Registrasi yang melampaui ambang ini ditandai DUPLICATE_SUSPECT untuk review Admin (tetap mendukung override kembar)'],
            ['group' => 'biometric', 'key' => 'face_antispoof_threshold', 'value' => '0.50', 'type' => 'float', 'label' => 'Ambang Anti-Spoofing (0-1)', 'description' => 'Skor minimum anti-spoof pasif'],
            ['group' => 'biometric', 'key' => 'consent_notice_version', 'value' => 'v1.0-2026', 'type' => 'string', 'label' => 'Versi Pemberitahuan Biometrik', 'description' => 'Ubah versi jika teks pemberitahuan UU PDP diperbarui'],
            ['group' => 'biometric', 'key' => 'retention_evidence_days', 'value' => '0', 'type' => 'integer', 'label' => 'Retensi Foto Bukti (hari, 0 = menunggu kebijakan KOBANTER)', 'description' => 'Belum ditetapkan final oleh KOBANTER'],
            ['group' => 'recruitment', 'key' => 'require_contract_for_attendance', 'value' => '0', 'type' => 'boolean', 'label' => 'Wajibkan Kontrak Aktif untuk Absensi Driver', 'description' => 'Aktifkan (Ya) setelah seluruh driver eksisting selesai migrasi kontrak agar driver tanpa kontrak tidak bisa absen'],
            ['group' => 'recruitment', 'key' => 'contract_grace_period_days', 'value' => '7', 'type' => 'integer', 'label' => 'Masa Tenggang Kontrak Kedaluwarsa (hari)', 'description' => '0 = langsung blokir absensi saat kontrak habis; >0 = masuk flag review selama masa tenggang lalu diblokir'],
            ['group' => 'recruitment', 'key' => 'contract_expiry_warning_days', 'value' => '30', 'type' => 'integer', 'label' => 'Peringatan Kontrak Akan Berakhir (hari)', 'description' => 'Menampilkan notifikasi pengingat perpanjangan kontrak H-N sebelum habis'],
            ['group' => 'recruitment', 'key' => 'contract_default_duration_months', 'value' => '12', 'type' => 'integer', 'label' => 'Durasi Default Kontrak Mitra Driver (bulan)', 'description' => 'Durasi bawaan saat membuat kontrak baru atau perpanjangan'],
            ['group' => 'recruitment', 'key' => 'certificate_signatory_name', 'value' => 'Pengurus Koperasi Bandung Tertib Baru', 'type' => 'string', 'label' => 'Nama Pejabat Penandatangan Sertifikat', 'description' => 'Nama resmi yang dicetak pada bagian tanda tangan Sertifikat Mitra Driver'],
            ['group' => 'recruitment', 'key' => 'certificate_signatory_title', 'value' => 'Ketua KOBANTER', 'type' => 'string', 'label' => 'Jabatan Penandatangan Sertifikat', 'description' => 'Jabatan resmi penandatangan pada Sertifikat & Kontrak Mitra Driver'],
            ['group' => 'recruitment', 'key' => 'contract_template_clauses', 'value' => "PASAL 1 — RUANG LINGKUP KEMITRAAN\nPihak Kedua bertindak sebagai Mitra Driver resmi di bawah naungan Koperasi Bandung Tertib Baru (KOBANTER) sesuai trayek/penugasan yang ditetapkan Pihak Pertama.\n\nPASAL 2 — KEWAJIBAN MITRA DRIVER\n1. Memiliki dan menjaga masa berlaku SIM serta identitas resmi yang sah.\n2. Mematuhi peraturan lalu lintas, keselamatan penumpang, dan tata tertib operasional KOBANTER.\n3. Melaksanakan pencatatan kehadiran (check-in dan check-out) melalui sistem absensi resmi KOBANTER pada lokasi tugas yang ditentukan.\n4. Menjaga nama baik, ketertiban, dan kebersihan operasional KOBANTER.\n\nPASAL 3 — HAK MITRA DRIVER\n1. Memperoleh Sertifikat Mitra Driver resmi KOBANTER yang dapat diverifikasi keasliannya.\n2. Memperoleh akses sistem informasi, pendampingan operasional, dan pembinaan sesuai ketentuan koperasi.\n\nPASAL 4 — MASA BERLAKU & PENGAKHIRAN\nPerjanjian ini berlaku sesuai periode tercantum dan dapat diperpanjang berdasarkan evaluasi operasional. Pihak Pertama berhak mengakhiri perjanjian dan mencabut Sertifikat Mitra Driver apabila terjadi pelanggaran berat terhadap ketentuan koperasi atau hukum yang berlaku.", 'type' => 'text', 'label' => 'Template Pasal Kontrak Mitra Driver', 'description' => 'Teks pasal standar yang dicetak pada draft Perjanjian Kemitraan Mitra Driver (dapat disesuaikan Admin)'],
        ];

        foreach ($settings as $setting) {
            Setting::updateOrCreate(['key' => $setting['key']], $setting);
        }
    }
}
