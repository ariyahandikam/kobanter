<?php

namespace App\Modules\Core\Services;

use App\Support\BiometricEncrypter;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class PrivateFileService
{
    public function __construct(
        private readonly BiometricEncrypter $encrypter
    ) {}

    /**
     * Simpan file ke private storage (disk local), strip EXIF bila gambar, enkripsi isi.
     *
     * @return array{disk:string,path:string,original_name:string,mime_type:string,size_bytes:int,sha256:string,is_encrypted:bool}
     */
    public function storeUploadedFile(UploadedFile $file, string $directory, bool $encrypt = true): array
    {
        $mime = (string) $file->getMimeType();
        $rawBytes = $this->stripExifIfImage($file->getRealPath(), $mime) ?? file_get_contents($file->getRealPath());

        return $this->storeRawBytes(
            bytes: $rawBytes,
            directory: $directory,
            originalName: $file->getClientOriginalName(),
            mimeType: $mime,
            encrypt: $encrypt
        );
    }

    /**
     * @return array{disk:string,path:string,original_name:string,mime_type:string,size_bytes:int,sha256:string,is_encrypted:bool}
     */
    public function storeRawBytes(string $bytes, string $directory, string $originalName, string $mimeType, bool $encrypt = true): array
    {
        $sha256 = hash('sha256', $bytes);
        $size = strlen($bytes);
        $filename = Str::uuid()->toString().($encrypt ? '.enc' : '.bin');
        $path = trim($directory, '/').'/'.$filename;

        $payload = $encrypt ? $this->encrypter->encryptString(base64_encode($bytes)) : $bytes;
        Storage::disk('local')->put($path, $payload);

        return [
            'disk' => 'local',
            'path' => $path,
            'original_name' => $originalName,
            'mime_type' => $mimeType,
            'size_bytes' => $size,
            'sha256' => $sha256,
            'is_encrypted' => $encrypt,
        ];
    }

    public function readDecrypted(string $path, bool $isEncrypted = true, string $disk = 'local'): ?string
    {
        if (! Storage::disk($disk)->exists($path)) {
            return null;
        }

        $stored = Storage::disk($disk)->get($path);
        if ($stored === null) {
            return null;
        }

        if (! $isEncrypted) {
            return $stored;
        }

        $b64 = $this->encrypter->decryptString($stored);

        return base64_decode($b64, true) ?: null;
    }

    public function streamInline(string $path, string $mimeType, string $filename, bool $isEncrypted = true, string $disk = 'local'): Response
    {
        $bytes = $this->readDecrypted($path, $isEncrypted, $disk);
        abort_if($bytes === null, 404, 'File tidak ditemukan.');

        return response($bytes, 200, [
            'Content-Type' => $mimeType,
            'Content-Disposition' => 'inline; filename="'.addslashes($filename).'"',
            'Cache-Control' => 'no-store, private, max-age=0',
            'X-Content-Type-Options' => 'nosniff',
        ]);
    }

    public function deleteIfExists(?string $path, string $disk = 'local'): void
    {
        if ($path && Storage::disk($disk)->exists($path)) {
            Storage::disk($disk)->delete($path);
        }
    }

    private function stripExifIfImage(string $realPath, string $mime): ?string
    {
        if (! extension_loaded('gd')) {
            return null;
        }

        try {
            if (in_array($mime, ['image/jpeg', 'image/jpg'], true)) {
                $img = @imagecreatefromjpeg($realPath);
                if (! $img) {
                    return null;
                }
                ob_start();
                imagejpeg($img, null, 85);
                $out = ob_get_clean();
                imagedestroy($img);

                return $out ?: null;
            }

            if ($mime === 'image/png') {
                $img = @imagecreatefrompng($realPath);
                if (! $img) {
                    return null;
                }
                imagesavealpha($img, true);
                ob_start();
                imagepng($img, null, 6);
                $out = ob_get_clean();
                imagedestroy($img);

                return $out ?: null;
            }
        } catch (\Throwable) {
            return null;
        }

        return null;
    }
}
