<?php

namespace App\Support;

use Illuminate\Encryption\Encrypter;
use Illuminate\Support\Str;
use RuntimeException;

class BiometricEncrypter
{
    private Encrypter $encrypter;

    public function __construct()
    {
        $rawKey = (string) config('kobanter.biometric.encryption_key');

        if ($rawKey === '') {
            $rawKey = (string) config('app.key');
        }

        if ($rawKey === '') {
            throw new RuntimeException('Kunci enkripsi biometrik belum dikonfigurasi.');
        }

        if (Str::startsWith($rawKey, 'base64:')) {
            $key = base64_decode(substr($rawKey, 7), true);
        } else {
            $key = $rawKey;
        }

        if ($key === false || strlen($key) !== 32) {
            throw new RuntimeException('BIOMETRIC_ENCRYPTION_KEY harus berupa kunci 32 byte (AES-256-CBC).');
        }

        $this->encrypter = new Encrypter($key, 'AES-256-CBC');
    }

    public function encryptString(string $plain): string
    {
        return $this->encrypter->encryptString($plain);
    }

    public function decryptString(string $cipher): string
    {
        return $this->encrypter->decryptString($cipher);
    }

    public function encryptArray(array $data): string
    {
        return $this->encryptString(json_encode($data, JSON_THROW_ON_ERROR));
    }

    public function decryptArray(string $cipher): array
    {
        return json_decode($this->decryptString($cipher), true, 512, JSON_THROW_ON_ERROR);
    }
}
