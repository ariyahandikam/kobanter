<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        if (file_exists(dirname(__DIR__).'/bootstrap/cache/config.php')) {
            throw new \RuntimeException(
                'bootstrap/cache/config.php terdeteksi aktif. Jalankan "php artisan config:clear" sebelum menjalankan pengujian agar database MySQL lokal tidak tertimpa.'
            );
        }

        parent::setUp();
    }
}
