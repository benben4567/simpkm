<?php

namespace App\Exports;

use App\Models\Proposal;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\Exportable;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class ProposalsExport implements FromQuery, WithHeadings, WithMapping
{
  use Exportable;

  public function __construct(int $year)
  {
    $this->year = $year;
  }

  public function headings(): array
  {
    return [
      '#',
      'Skema',
      'Judul',
      'Ketua',
      'Prodi',
      'Pembimbing',
      'Reviewer',
      'Nilai',
    ];
  }

  /**
   * @var Proposal $proposal
   */
  public function map($proposal): array
  {
    // Satu proposal tanpa ketua/pembimbing/reviewer tidak boleh menggagalkan seluruh export.
    $ketua = $proposal->students->first();

    return [
      $proposal->id,
      $proposal->skema,
      $proposal->judul,
      optional($ketua)->nama ?? '-',
      optional(optional($ketua)->major)->full_name ?? '-',
      optional($proposal->pembimbing->first())->nama ?? '-',
      optional($proposal->reviewer->first())->nama ?? '-',
      $proposal->nilai,
    ];
  }

  public function query(): \Illuminate\Database\Eloquent\Builder
  {

    $proposal = Proposal::with([
      'students' => function ($q) {
        $q->wherePivot('jabatan', '=', 'Ketua');
      },
      'students.major',
      "pembimbing" => function ($q) {
        $q->wherePivot('jabatan', '=', 'Pembimbing');
      },
      "reviewer" => function ($q) {
        $q->wherePivot('jabatan', '=', 'Reviewer');
      }
    ])
      ->where('period_id', $this->year);
    return $proposal;
  }
}
