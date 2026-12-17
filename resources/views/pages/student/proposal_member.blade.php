@extends('layouts.master')
@section('content')
  @php($isKetua = $ketua && $ketua->user_id == auth()->user()->id)
  <div class="main-content">
    <section class="section">
      <div class="section-header">
        <div class="section-header-back">
          <a href="{{ route('proposal.index') }}" class="btn btn-icon btn-light" aria-label="Kembali"><i class="fas fa-arrow-left"></i></a>
        </div>
        <h1>Anggota Kelompok</h1>
      </div>
      <div class="section-body">
        @include('pages.student.partials.proposal-summary', ['proposal' => $proposal, 'pembimbing' => $pembimbing, 'reviewer' => $reviewer])

        <div class="card">
          <div class="card-header">
            <h4>Anggota Pengusul <span class="text-muted font-weight-normal">({{ $members->count() }})</span></h4>
            @if ($isKetua)
              <div class="header-tools">
                <button type="button" class="btn btn-primary btn-sm" data-toggle="modal" data-target="#modalTambah"><i class="fas fa-user-plus mr-1"></i> Tambah Anggota</button>
              </div>
            @endif
          </div>
          <div class="card-body">
            <div class="members">
              @foreach ($members as $member)
                @php($isMemberKetua = $member->pivot->jabatan == 'Ketua')
                <div class="member {{ $isMemberKetua ? 'ketua' : '' }}">
                  <div class="person">
                    <span class="av {{ $isMemberKetua ? '' : 'alt' }}">{{ initials($member->nama) }}</span>
                  </div>
                  <div class="info">
                    <b title="{{ $member->nama }}">{{ $member->nama }}</b>
                    <small>@if ($isMemberKetua)<i class="fas fa-crown text-warning mr-1"></i>@endif{{ $member->pivot->jabatan }} &middot; {{ $member->nim }}</small>
                  </div>
                  @if ($isKetua && ! $isMemberKetua)
                    <button type="button" class="btn btn-light text-danger btn-remove" data-toggle="tooltip" title="Hapus dari kelompok" data-proposal="{{ $proposal->id }}" data-student="{{ $member->id }}"><i class="fas fa-trash-alt"></i></button>
                  @endif
                </div>
              @endforeach
              @if ($isKetua)
                <div class="member add" data-toggle="modal" data-target="#modalTambah" role="button" tabindex="0">
                  <i class="fas fa-plus mr-2"></i> Tambah anggota
                </div>
              @endif
            </div>
            @unless ($isKetua)
              <p class="text-muted small mt-3 mb-0"><i class="fas fa-info-circle mr-1"></i> Hanya ketua kelompok yang dapat menambah atau menghapus anggota.</p>
            @endunless
          </div>
        </div>
      </div>
    </section>

    @if ($isKetua)
      <!-- Modal Tambah -->
      <div class="modal fade" id="modalTambah" tabindex="-1" role="dialog">
        <div class="modal-dialog modal-dialog-centered modal-lg" role="document">
          <div class="modal-content">
            <div class="modal-header">
              <h5 class="modal-title">Tambah Anggota</h5>
              <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            </div>
            <div class="modal-body">
              <p class="text-muted small"><i class="fas fa-search mr-1"></i> Cari berdasarkan NIM atau nama. Jika teman Anda tidak ada di daftar, pastikan ia sudah registrasi dan melengkapi data diri.</p>
              <table class="table table-md" id="table" style="width: 100%">
                <thead>
                  <tr>
                    <th>NIM</th>
                    <th>Nama</th>
                    <th class="text-center">Aksi</th>
                  </tr>
                </thead>
                <tbody>
                  @foreach($students as $student)
                    <tr>
                      <td>{{ $student->nim }}</td>
                      <td>{{ $student->nama }}</td>
                      <td class="text-center">
                        <button type="button" class="btn btn-sm btn-primary btn-add" data-proposal="{{ $proposal->id }}" data-student="{{ $student->id }}"><i class="fas fa-plus mr-1"></i> Tambah</button>
                      </td>
                    </tr>
                  @endforeach
                </tbody>
              </table>
            </div>
          </div>
        </div>
      </div>
    @endif
  </div>
@endsection

@push('lib-js')
  <script src="{{ asset('vendor/datatables/datatables.min.js') }}"></script>
@endpush

@push('page-js')
  <script src="{{ asset('js/mahasiswa/usulan-member.js') }}"></script>
@endpush

@push('css')
  <link rel="stylesheet" href="{{ asset('vendor/datatables/datatables.min.css') }}">
@endpush
