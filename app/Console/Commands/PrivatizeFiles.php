<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Ubah file S3 lama (public-read) menjadi private. JALANKAN SETELAH kode signed URL ter-deploy:
 * kode lama membuka file lewat file_url publik dan akan gagal begitu file private.
 *
 *   php artisan simpkm:privatize-files --dry-run
 *   php artisan simpkm:privatize-files
 */
class PrivatizeFiles extends Command
{
    protected $signature = 'simpkm:privatize-files {--dry-run : Hanya hitung, tidak mengubah}';

    protected $description = 'Jadikan private semua file proposal/review di S3';

    public function handle()
    {
        $keys = collect();
        foreach (['reviews', 'proposals'] as $table) {
            $keys = $keys->concat(DB::table($table)->whereNotNull('file_path')->pluck('file_path'))
                ->concat(DB::table($table)->whereNull('file_path')->where('file', 'like', '%.pdf')->pluck('file'));
        }
        $keys = $keys->filter()->unique()->values();

        $changed = 0;
        $missing = 0;
        foreach ($keys as $key) {
            if (!Storage::cloud()->exists($key)) {
                $missing++;
                continue;
            }
            if (Storage::cloud()->getVisibility($key) !== 'private') {
                if (!$this->option('dry-run')) {
                    Storage::cloud()->setVisibility($key, 'private');
                }
                $changed++;
            }
        }

        $this->info($keys->count() . ' file dicek; ' . $changed . ($this->option('dry-run') ? ' akan' : '') . ' dijadikan private; ' . $missing . ' tidak ada di bucket.');

        return 0;
    }
}
