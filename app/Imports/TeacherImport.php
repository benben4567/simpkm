<?php

namespace App\Imports;

use App\Models\User;
use App\Services\AccountService;
use Illuminate\Support\Collection;
use Maatwebsite\Excel\Concerns\ToCollection;
use Maatwebsite\Excel\Concerns\WithHeadingRow;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

// Kolom Excel: nama, email, nidn, id_prodi. Akun dibuat pending + link aktivasi ke email (tanpa password default).
class TeacherImport implements ToCollection, WithMultipleSheets, WithHeadingRow
{
  private $rows = 0;
  private $skipped = [];
  private $mailFailed = 0;

  public function sheets(): array
  {
    return [
      0 => $this,
    ];
  }

  public function collection(Collection $rows): void
  {
    $accounts = app(AccountService::class);

    foreach ($rows as $i => $row) {
      $baris = $i + 2; // baris 1 = heading
      $id = trim((string) ($row['nidn'] ?? ''));
      $email = trim((string) ($row['email'] ?? ''));

      if ($id === '' || !filter_var($email, FILTER_VALIDATE_EMAIL) || empty($row['nama']) || empty($row['id_prodi'])) {
        $this->skipped[] = "Baris $baris: data tidak lengkap / email tidak valid";
        continue;
      }
      if (User::where('username', $id)->orWhere('email', $email)->exists()) {
        $this->skipped[] = "Baris $baris: NIDN $id atau email sudah terdaftar";
        continue;
      }

      try {
        [, $mailError] = $accounts->createPending('teacher', [
          'username' => $id,
          'name' => trim($row['nama']),
          'email' => $email,
        ], [
          'major_id' => $row['id_prodi'],
          'nidn' => $id,
          'nama' => trim($row['nama']),
        ]);
      } catch (\Exception $e) {
        $this->skipped[] = "Baris $baris: gagal disimpan";
        continue;
      }

      if ($mailError) {
        $this->mailFailed++;
      }
      ++$this->rows;
    }
  }

  public function getRowCount(): int
  {
    return $this->rows;
  }

  public function getSkipped(): array
  {
    return $this->skipped;
  }

  public function getMailFailed(): int
  {
    return $this->mailFailed;
  }
}
