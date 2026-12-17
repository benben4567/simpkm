<?php

namespace App\Console\Commands;

use App\Helpers\CloudStorage;
use App\Services\LegacyDriveFetcher;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

/**
 * Pindahkan file lama Google Drive (kolom `file` = "folderId/fileId") ke S3 dan isi file_path/file_url.
 * Jalankan DI PRODUCTION (database production + bucket production). Aman diulang: baris yang sudah
 * punya file_path dilewati. Kolom `file` tidak diubah, sebagai jejak asal.
 *
 *   php artisan simpkm:migrate-drive --dry-run   # cek semua file bisa diakses, tanpa menulis apa pun
 *   php artisan simpkm:migrate-drive             # migrasi
 */
class MigrateDriveFiles extends Command
{
    protected $signature = 'simpkm:migrate-drive {--dry-run : Hanya cek akses, tidak upload/ubah data} {--limit=0 : Batasi jumlah file (0 = semua)}';

    protected $description = 'Migrasi file proposal & review dari Google Drive lama ke S3';

    public function handle(LegacyDriveFetcher $drive)
    {
        $rows = $this->candidates();
        $byDriveId = $rows->groupBy('drive_id');
        if ($limit = (int) $this->option('limit')) {
            $byDriveId = $byDriveId->take($limit);
        }

        $this->info($rows->count() . ' baris, ' . $byDriveId->count() . ' file Drive unik' . ($this->option('dry-run') ? ' (dry-run)' : ''));

        $ok = 0;
        $failed = [];
        foreach ($byDriveId as $driveId => $refs) {
            try {
                $meta = $drive->metadata($driveId);
                if ($meta['trashed']) {
                    throw new \RuntimeException('file ada di Trash Drive');
                }

                if (!$this->option('dry-run')) {
                    $first = $refs->first();
                    $name = $driveId . '_' . Str::slug(pathinfo($meta['name'], PATHINFO_FILENAME)) . '.pdf';
                    $upload = CloudStorage::upload($first->tahun . '/' . $first->kind . '/legacy', $drive->content($driveId), $name);
                    if (!$upload['status']) {
                        throw new \RuntimeException('upload S3 gagal: ' . ($upload['error'] ?? ''));
                    }
                    foreach ($refs as $ref) {
                        DB::table($ref->table)->where('id', $ref->id)->whereNull('file_path')
                            ->update(['file_path' => $upload['path'], 'file_url' => $upload['url']]);
                    }
                }
                $ok++;
            } catch (\Throwable $e) {
                $failed[] = [$driveId, $refs->count(), Str::limit(preg_replace('/\s+/', ' ', $e->getMessage()), 90)];
            }
        }

        $this->info("Berhasil: $ok file" . ($this->option('dry-run') ? ' bisa diakses' : ' dipindahkan'));
        if ($failed) {
            $this->warn('Gagal: ' . count($failed) . ' file');
            $this->table(['Drive file ID', 'Baris', 'Alasan'], $failed);
            return 1;
        }

        return 0;
    }

    // Baris review & proposal yang masih menunjuk ke Drive (file tanpa .pdf, belum punya file_path).
    private function candidates()
    {
        $reviews = DB::table('reviews')
            ->join('proposals', 'proposals.id', '=', 'reviews.proposal_id')
            ->join('periods', 'periods.id', '=', 'proposals.period_id')
            ->whereNull('reviews.file_path')->whereNotNull('reviews.file')->where('reviews.file', 'not like', '%.pdf')
            ->get(['reviews.id', 'reviews.file', 'periods.tahun'])
            ->map(function ($r) {
                return (object) ['table' => 'reviews', 'kind' => 'review', 'id' => $r->id, 'tahun' => $r->tahun, 'drive_id' => basename($r->file)];
            });

        $proposals = DB::table('proposals')
            ->join('periods', 'periods.id', '=', 'proposals.period_id')
            ->whereNull('proposals.file_path')->whereNotNull('proposals.file')->where('proposals.file', 'not like', '%.pdf')
            ->get(['proposals.id', 'proposals.file', 'periods.tahun'])
            ->map(function ($p) {
                return (object) ['table' => 'proposals', 'kind' => 'proposal', 'id' => $p->id, 'tahun' => $p->tahun, 'drive_id' => basename($p->file)];
            });

        return $reviews->concat($proposals);
    }
}
