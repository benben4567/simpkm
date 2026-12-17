<?php

namespace App\Jobs;

use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use App\Models\Review;
use App\Helpers\CloudStorage;

class UploadProposal implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;

    protected $tempPath;
    protected $filename;
    protected $tahun;
    protected $review_id;

    public function __construct($tempPath, $filename, $tahun, $review_id)
    {
        $this->tempPath = $tempPath;
        $this->filename = pathinfo($filename, PATHINFO_EXTENSION)
            ? $filename
            : $filename . '.pdf'; // Pastikan selalu ada extension
        $this->tahun = $tahun;
        $this->review_id = $review_id;
    }

    public function handle()
    {
        if (!file_exists($this->tempPath)) {
            throw new \Exception("Temp file not found: {$this->tempPath}");
        }

        $review = Review::find($this->review_id);
        if (!$review) {
            throw new \Exception('Review not found for ID: ' . $this->review_id);
        }

        $upload = CloudStorage::upload($this->tahun . '/proposal', file_get_contents($this->tempPath), $this->filename);
        if (!$upload['status']) {
            throw new \Exception('Failed to upload file for review ID: ' . $this->review_id . ': ' . ($upload['error'] ?? ''));
        }

        $review->update([
            'file_path' => $upload['path'],
            'file_url' => $upload['url'],
        ]);
        @unlink($this->tempPath);
    }

    // Dipanggil setelah percobaan terakhir gagal (queue sync: langsung, lalu error diteruskan ke request).
    public function failed(\Throwable $e)
    {
        Log::error('UploadProposal Error: ' . $e->getMessage());
        @unlink($this->tempPath);
    }
}
