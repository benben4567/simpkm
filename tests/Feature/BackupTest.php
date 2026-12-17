<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class BackupTest extends TestCase
{
    public function test_backup_database_terenkripsi_ke_local_dan_s3()
    {
        $db = sys_get_temp_dir() . '/simpkm-backup-test.sqlite';
        @unlink($db);
        (new \PDO("sqlite:$db"))->exec('CREATE TABLE t (id INTEGER)');

        config([
            'database.connections.backup_test' => ['driver' => 'sqlite', 'database' => $db, 'prefix' => ''],
            'backup.backup.source.databases' => ['backup_test'],
            'backup.backup.password' => 'rahasia',
            'backup.backup.destination.disks' => ['local', 's3'], // nilai config saat password di-set
        ]);
        Storage::fake('local');
        Storage::fake('s3');

        $this->assertSame(0, Artisan::call('backup:run', ['--only-db' => true, '--disable-notifications' => true]));

        $this->assertCount(1, Storage::disk('local')->files('backup-temp'));
        $files = Storage::disk('s3')->files('backup-temp');
        $this->assertCount(1, $files);

        $zip = new \ZipArchive();
        $zip->open(Storage::disk('s3')->path($files[0]));
        $this->assertNotSame(0, $zip->statIndex(0)['encryption_method']);
        $zip->close();
        @unlink($db);
    }
}
