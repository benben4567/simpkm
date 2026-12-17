<?php

namespace App\Jobs;

use App\Helpers\CloudStorage;
use App\Models\Proposal;
use App\Notifications\ProposalReviewed;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Notification;

class UploadReview implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public $tries = 3;

    protected $user;
    protected $tempPath;
    protected $id_proposal;
    protected $deskripsi;
    protected $acc;

    public function __construct($user, $tempPath, $id_proposal, $deskripsi, $acc = 0)
    {
        $this->user = $user;
        $this->tempPath = $tempPath;
        $this->id_proposal = $id_proposal;
        $this->deskripsi = $deskripsi;
        $this->acc = $acc;
    }

    public function handle()
    {
        if (!file_exists($this->tempPath)) {
            throw new \Exception("Temp file not found: {$this->tempPath}");
        }

        $proposal = Proposal::find($this->id_proposal);
        if (!$proposal) {
            throw new \Exception("Proposal not found: {$this->id_proposal}");
        }

        $filename = Proposal::fileName($proposal->skema, $proposal->judul, time());

        $upload = CloudStorage::upload($proposal->period->tahun . '/review', file_get_contents($this->tempPath), $filename);
        if (!$upload['status']) {
            throw new \Exception('Failed to upload file to cloud storage: ' . ($upload['error'] ?? ''));
        }

        $review = $proposal->reviews()->create([
            'user_id' => $this->user['id'],
            'type' => $this->user['roles'],
            'description' => $this->deskripsi,
            'file' => $filename,
            'file_path' => $upload['path'],
            'file_url' => $upload['url'],
            'acc' => $this->acc
        ]);

        if ($this->acc == 1) {
            $proposal->update([
                'file_path' => $upload['path'],
                'file_url' => $upload['url'],
                'file' => $filename,
                'status' => 'selesai'
            ]);
        }

        $this->notify($proposal);

        Log::info('Review uploaded successfully', ['proposal_id' => $this->id_proposal, 'review_id' => $review->id]);
        @unlink($this->tempPath);
    }

    // Revisi mahasiswa → reviewer; review/ACC dosen atau admin → semua anggota tim.
    // Gagal kirim hanya dicatat: review sudah tersimpan dan tidak boleh diulang oleh retry job.
    private function notify(Proposal $proposal)
    {
        try {
            $student = $this->user['roles'] === 'student';
            $users = ($student ? $proposal->reviewer : $proposal->students)->map->user
                ->filter(fn ($u) => $u && $u->email && $u->status === 'aktif');
            $event = $student ? 'revisi' : ($this->acc == 1 ? 'acc' : 'review');
            Notification::send($users, new ProposalReviewed($proposal, $event, $this->deskripsi));
        } catch (\Throwable $e) {
            Log::warning('Notifikasi review gagal: ' . $e->getMessage(), ['proposal_id' => $proposal->id]);
        }
    }

    // Dipanggil setelah percobaan terakhir gagal (queue sync: langsung, lalu error diteruskan ke request).
    public function failed(\Throwable $e)
    {
        Log::error('UploadReview failed: ' . $e->getMessage(), [
            'proposal_id' => $this->id_proposal,
            'user_id' => $this->user['id'] ?? null
        ]);
        @unlink($this->tempPath);
    }
}

