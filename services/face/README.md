# KOBANTER Face Service (PoC)

Layanan internal **stateless** untuk deteksi wajah, ekstraksi embedding, pencocokan 1:1, dan verifikasi liveness.

- Hanya listen pada `127.0.0.1:8090` (tidak terekspos ke internet).
- Membutuhkan header `X-Face-Service-Token` yang sama dengan `FACE_SERVICE_TOKEN` di `.env` root Laravel.
- Tidak menyimpan foto ataupun template wajah secara permanen.
- **Kompatibilitas Node.js:** `@vladmandic/human` secara resmi mendukung **Node.js 14–22** (target VPS Linux: **Node.js 22 LTS**; di Laragon lokal dapat menggunakan `D:\laragon\bin\nodejs\node-v18\node.exe` atau Node 22 LTS terpisah). Node.js 24 tidak direkomendasikan untuk `tfjs-node` native.

## Menjalankan Lokal (Windows / Laragon)

```powershell
cd D:\Kobanter\kobanter\services\face
& "D:\laragon\bin\nodejs\node-v18\node.exe" server.mjs
```

Atau apabila Node.js 22 LTS sudah dipasang secara terpisah, jalankan dengan binary `node` v22.
