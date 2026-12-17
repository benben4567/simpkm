<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use CreatesApplication { createApplication as bootApplication; }

    /**
     * Test hanya boleh jalan di sqlite. Kalau config di-cache, phpunit.xml diabaikan
     * dan RefreshDatabase akan men-drop database MySQL asli.
     */
    public function createApplication()
    {
        $app = $this->bootApplication();

        if ($app['config']->get('database.default') !== 'sqlite') {
            throw new \RuntimeException(
                'Test dibatalkan: koneksi database bukan sqlite. Jalankan `php artisan config:clear` dulu.'
            );
        }

        return $app;
    }
}
