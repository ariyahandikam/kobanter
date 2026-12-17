# kobanter

## KOBANTER Integrated System — MVP Tahap 1 (Core System + Absensi Sopir Angkot)

Aplikasi web internal **Koperasi Bandung Tertib Baru (KOBANTER)** berbasis **Laravel 13**, **MySQL 8**, **Blade**, **Bootstrap 5**, dan **Vanilla JavaScript** dengan arsitektur **Modular Monolith**.

### Stack & Arsitektur
- **Backend:** PHP 8.3.32, Laravel 13, Laravel Fortify, Spatie Laravel Permission
- **Database:** MySQL 8.0.30 (lokal Laragon, database `kobanter_system`), kompatibel MySQL 8.4 LTS (target produksi)
- **Frontend:** Laravel Blade, Bootstrap 5, Bootstrap Icons, Leaflet (peta koordinat lokasi), Vanilla JS, Vite
- **Face Service (PoC):** `services/face/` (`@vladmandic/human` + TF.js WASM, stateless, bind `127.0.0.1:8090`, terproteksi `X-Face-Service-Token`)

### Cara Menjalankan Lokal (Windows / Laragon)

1. Pastikan MySQL Laragon aktif di `127.0.0.1:3306` dan database `kobanter_system` tersedia.
2. Salin `.env.example` menjadi `.env` (jika belum ada), lalu generate `APP_KEY` dan isi `BIOMETRIC_ENCRYPTION_KEY` serta `FACE_SERVICE_TOKEN`.
3. Jalankan migrasi & seeder demo:
   ```powershell
   php artisan migrate:fresh --seed
   ```
4. Build aset frontend (Bootstrap 5 + Leaflet):
   ```powershell
   npm install
   npm run build
   ```
5. Jalankan server Laravel lokal:
   ```powershell
   php artisan serve --host=127.0.0.1 --port=8000
   ```
   Buka `http://127.0.0.1:8000` (atau gunakan virtual host Laragon `kobanter.test` mengarah ke `D:\Kobanter\kobanter\public`).
6. *(Opsional PoC Face Recognition)* Jalankan Face Service lokal dengan Node.js 18/22:
   ```powershell
   cd services\face
   & "D:\laragon\bin\nodejs\node-v18\node.exe" server.mjs
   ```
7. *(Khusus Uji Kamera & GPS dari HP)* Gunakan ngrok:
   ```powershell
   ngrok http 8000
   ```
   > **Catatan:** ngrok hanya untuk pengujian HTTPS di HP lokal, bukan infrastruktur produksi.

### Akun Demo Lokal (Data DEMO)
| Role | Username | No. Identitas | Password |
|---|---|---|---|
| Super Admin | `superadmin` | `DEMO-SA-001` | `SuperAdmin#2026` |
| Admin | `admin` | `DEMO-ADM-001` | `Admin#2026` |
| Pimpinan | `pimpinan` | `DEMO-PMP-001` | `Pimpinan#2026` |
| Sopir (Aktif) | `demo.sopir1` | `DEMO-SPR-001` | `SopirDemo#2026` |
| Sopir (Aktif) | `demo.sopir2` | `DEMO-SPR-002` | `SopirDemo#2026` |
| Sopir (Nonaktif) | `demo.sopir3` | `DEMO-SPR-003` | `SopirDemo#2026` |

### Pengujian Otomatis
```powershell
php artisan test
```
