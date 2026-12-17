<?php

namespace Tests\Feature;

use App\Models\Period;
use App\Models\Proposal;
use App\Models\Review;
use App\Models\User;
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
        $this->proposal = Proposal::create(['period_id' => $period->id, 'skema' => 'PKM-K', 'judul' => 'Lama', 'status' => 'selesai', 'file' => null]);
        $this->user = User::create(['username' => 'u', 'name' => 'U', 'email' => 'u@mail.com', 'password' => 'x', 'status' => 'aktif']);
    }

    private function review($attrs)
    {
        return Review::forceCreate(array_merge(['proposal_id' => $this->proposal->id, 'user_id' => $this->user->id, 'type' => 'teacher'], $attrs));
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
