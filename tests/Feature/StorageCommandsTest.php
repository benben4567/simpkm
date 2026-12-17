<?php

namespace Tests\Feature;

use App\Models\Period;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\User;
use App\Services\LegacyDriveFetcher;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class StorageCommandsTest extends TestCase
{
    use RefreshDatabase;

    private $proposal;
    private $user;

    protected function setUp(): void
    {
        parent::setUp();
        Storage::fake('s3');
        $period = Period::create(['tahun' => 2024, 'status' => 'nonaktif', 'pendaftaran' => 'tutup']);
        $this->proposal = Proposal::create(['period_id' => $period->id, 'skema' => 'PKM-K', 'judul' => 'Lama', 'status' => 'selesai', 'file' => 'folderA/idACC']);
        $this->user = User::create(['username' => 'u', 'name' => 'U', 'email' => 'u@mail.com', 'password' => 'x', 'status' => 'aktif']);
    }

    private function review($attrs)
    {
        return Review::forceCreate(array_merge(['proposal_id' => $this->proposal->id, 'user_id' => $this->user->id, 'type' => 'teacher'], $attrs));
    }

    private function fakeDrive(array $files)
    {
        $this->app->instance(LegacyDriveFetcher::class, new class($files) extends LegacyDriveFetcher {
            private $files;
            public function __construct($files) { $this->files = $files; }
            public function metadata($id) { if (!isset($this->files[$id])) { throw new \RuntimeException('File not found'); } return ['name' => "Proposal $id.pdf", 'trashed' => false]; }
            public function content($id) { return $this->files[$id]; }
        });
    }

    public function test_migrasi_drive_ke_s3()
    {
        $awal = $this->review(['file' => 'folderA/idAwal']);
        $acc = $this->review(['file' => 'folderA/idACC', 'acc' => 1]);
        $hilang = $this->review(['file' => 'folderA/idHilang']);
        $sudah = $this->review(['file' => 'x.pdf', 'file_path' => 'simpkm/2024/review/sudah.pdf']);
        $this->fakeDrive(['idAwal' => 'ISI-AWAL', 'idACC' => 'ISI-ACC']);

        // dry-run tidak menulis apa pun
        $this->artisan('simpkm:migrate-drive --dry-run')->assertExitCode(1); // idHilang gagal
        $this->assertNull($awal->fresh()->file_path);
        $this->assertSame([], Storage::disk('s3')->allFiles());

        $this->artisan('simpkm:migrate-drive')->assertExitCode(1);

        $this->assertSame('ISI-AWAL', Storage::disk('s3')->get($awal->fresh()->file_path));
        $this->assertSame('ISI-ACC', Storage::disk('s3')->get($acc->fresh()->file_path));
        // proposal & review ACC berbagi file Drive yang sama -> diupload sekali, path sama
        $this->assertSame($acc->fresh()->file_path, $this->proposal->fresh()->file_path);
        $this->assertCount(2, Storage::disk('s3')->allFiles());
        $this->assertStringStartsWith('simpkm/2024/review/legacy/idAwal_', $awal->fresh()->file_path);
        $this->assertSame('folderA/idAwal', $awal->fresh()->file); // kolom asal tetap

        $this->assertNull($hilang->fresh()->file_path);
        $this->assertSame('simpkm/2024/review/sudah.pdf', $sudah->fresh()->file_path);

        // diulang: tidak upload ulang
        $this->artisan('simpkm:migrate-drive');
        $this->assertCount(2, Storage::disk('s3')->allFiles());
    }

    public function test_privatize_hanya_setelah_dijalankan()
    {
        Storage::disk('s3')->put('simpkm/2026/review/a.pdf', 'a', 'public');
        Storage::disk('s3')->put('legacy/b.pdf', 'b', 'public');
        $this->review(['file_path' => 'simpkm/2026/review/a.pdf']);
        $this->review(['file' => 'legacy/b.pdf']);
        $this->review(['file_path' => 'simpkm/tidak-ada.pdf']);

        $this->artisan('simpkm:privatize-files --dry-run')->expectsOutput('3 file dicek; 2 akan dijadikan private; 1 tidak ada di bucket.');
        $this->assertSame('public', Storage::disk('s3')->getVisibility('legacy/b.pdf'));

        $this->artisan('simpkm:privatize-files');
        $this->assertSame('private', Storage::disk('s3')->getVisibility('simpkm/2026/review/a.pdf'));
        $this->assertSame('private', Storage::disk('s3')->getVisibility('legacy/b.pdf'));
    }
}
