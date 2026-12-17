<?php

namespace App\Notifications;

use App\Models\Proposal;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Str;

// Dikirim dari job UploadReview. Di-queue: email gagal tidak membatalkan review yang sudah tersimpan.
// event: review (dosen/admin → tim), acc (dosen/admin → tim), revisi (ketua → reviewer).
class ProposalReviewed extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(public Proposal $proposal, public string $event, public ?string $catatan = null)
    {
    }

    public function via($notifiable)
    {
        return ['mail'];
    }

    public function toMail($notifiable)
    {
        $p = $this->proposal;
        $judul = '"' . self::plain($p->judul) . '" (' . self::plain($p->skema) . ')';

        [$subject, $line, $button, $url] = match ($this->event) {
            'acc' => ['Proposal Anda sudah di-ACC',
                "Selamat! Proposal {$judul} sudah di-ACC. File final dapat diunduh di SIMPKM.",
                'Lihat Proposal', route('proposal.review', $p->id)],
            'revisi' => ['Revisi proposal diunggah',
                "Ketua tim mengunggah revisi untuk proposal {$judul}. Silakan diperiksa.",
                'Periksa Revisi', route('teacher.proposal.review.detail', $p->id)],
            default => ['Proposal Anda mendapat review',
                "Reviewer memberi review untuk proposal {$judul}. Ketua tim dapat mengunggah revisi di SIMPKM.",
                'Lihat Review', route('proposal.review', $p->id)],
        };

        $mail = (new MailMessage)->subject($subject)->greeting('Hai, ' . $notifiable->name . '!')->line($line);
        if ($this->catatan) {
            $mail->line('Catatan: ' . self::plain(Str::limit(strip_tags($this->catatan), 300)));
        }

        return $mail->action($button, $url);
    }

    // Teks dari pengguna (judul, catatan) jangan diproses sebagai Markdown: cegah link/gambar palsu di email resmi.
    private static function plain(?string $text): string
    {
        return preg_replace('/([\\\\`*_{}\[\]()#+\-.!|<>~])/', '\\\\$1', (string) $text);
    }
}
