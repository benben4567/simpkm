@extends('layouts.master')
@section('content')
  <div class="main-content">
    <section class="section">
      <div class="section-header">
        <h1>Usulan PKM</h1>
      </div>
      <div class="section-body">
        @if (session('success'))
          <div class="alert alert-success alert-dismissible fade show" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            <strong>Berhasil!</strong> Usulan PKM telah disimpan, cek status secara berkala.
          </div>
        @elseif (session('error'))
          <div class="alert alert-danger alert-dismissible fade show" role="alert">
            <button type="button" class="close" data-dismiss="alert" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
            <strong>Gagal!</strong> Usulan PKM gagal disimpan, silakan ulangi kembali.
          </div>
        @endif

        {{-- Informasi periode --}}
        @if ($now)
          @if ($now['pendaftaran'] == 'tutup')
            <div class="callout closed">
              <i class="fas fa-lock"></i>
              <div>
                <b>Pendaftaran usulan tahun {{ $now['tahun'] }} ditutup / belum dibuka</b>
                <p>Peserta tidak dapat membuat usulan baru ataupun menghapus usulan yang telah dibuat.</p>
              </div>
            </div>
          @else
            <div class="callout open">
              <i class="fas fa-door-open"></i>
              <div>
                <b>Pendaftaran usulan tahun {{ $now['tahun'] }} dibuka</b>
                <p>Pengusulan PKM <strong>hanya</strong> dilakukan oleh Ketua Kelompok. Anggota cukup melengkapi <a href="{{ route('profile.index') }}">Data Diri</a> saja.
                  Lihat <a href="{{ route('panduan.index') }}">Panduan SIM</a> untuk informasi lebih lanjut.</p>
              </div>
            </div>
          @endif
        @else
          <div class="callout closed">
            <i class="fas fa-lock"></i>
            <div><b>Usulan proposal tahun {{ date('Y') }} belum dibuka.</b></div>
          </div>
        @endif

        {{-- Toolbar --}}
        <div class="toolbar">
          <form action="{{ route('proposal.index') }}" method="get" id="form-periode" class="period-select">
            <label for="periode">Periode</label>
            <select class="form-control" name="periode" id="periode">
              @foreach($periods as $period)
                <option value="{{ $period->id }}" {{ ($periode ?? '') == $period->id ? 'selected' : '' }}>{{ $period->tahun }}</option>
              @endforeach
            </select>
          </form>
          <div class="spacer"></div>
          @if ($now)
            @if ($now['pendaftaran'] == 'buka')
              <a class="btn btn-primary btn-usulan" href="{{ route('proposal.create', ['periode' => $now['hash']]) }}" role="button"><i class="fas fa-plus mr-1"></i> Usulan Baru</a>
            @else
              <span class="d-inline-block" data-toggle="tooltip" title="Pendaftaran usulan sedang ditutup">
                <button class="btn btn-secondary" type="button" disabled style="pointer-events: none;"><i class="fas fa-plus mr-1"></i> Usulan Baru</button>
              </span>
            @endif
          @endif
        </div>

        {{-- Daftar usulan --}}
        @if ($student->proposals->isEmpty())
          <div class="card">
            <div class="empty-state">
              <i class="far fa-folder-open"></i>
              <b>Belum ada usulan pada periode ini</b>
              @if ($now && $now['pendaftaran'] == 'buka')
                Jika Anda Ketua Kelompok, klik <strong>Usulan Baru</strong> untuk mengajukan proposal. Jika Anda anggota, usulan akan muncul di sini setelah ketua menambahkan Anda.
              @else
                Usulan yang Anda ajukan atau ikuti sebagai anggota akan muncul di sini.
              @endif
            </div>
          </div>
        @else
          <div class="proposal-cards">
            @foreach($student->proposals as $proposal)
              @php
                $isKetua = $proposal->pivot->jabatan == 'Ketua';
                $periodeTutup = $proposal->period->pendaftaran == 'tutup';
                $bisaUbah = ! $periodeTutup && $proposal->status == 'kompilasi';
              @endphp
              <div class="p-card">
                <div>
                  <div class="tags">
                    <span class="role-pill">{{ $proposal->skema }}</span>
                    <span class="role-pill {{ $isKetua ? 'pembimbing' : '' }}"><i class="fas {{ $isKetua ? 'fa-crown' : 'fa-user' }} mr-1"></i>{{ $proposal->pivot->jabatan }}</span>
                    <span class="status-pill {{ $proposal->status }}">{{ $proposal->status ?: '-' }}</span>
                  </div>
                  <h3><a href="{{ route('proposal.show', ['id' => $proposal->id]) }}" class="text-reset">{{ $proposal->judul }}</a></h3>
                  <div class="sub">Periode {{ $proposal->period->tahun }}</div>
                </div>

                <div class="p-actions">
                  {{-- Anggota --}}
                  @if ($periodeTutup)
                    <button class="btn btn-sm btn-light is-disabled" type="button" data-toggle="tooltip" title="Periode ditutup"><i class="fas fa-users"></i> Anggota</button>
                  @else
                    <a class="btn btn-sm btn-light" href="{{ route('proposal.member', ['id' => $proposal->id]) }}" role="button"><i class="fas fa-users"></i> Anggota</a>
                  @endif

                  {{-- Review --}}
                  @if ($proposal->status == 'kompilasi')
                    <button class="btn btn-sm btn-light is-disabled" type="button" data-toggle="tooltip" title="Review tersedia setelah reviewer ditentukan"><i class="fas fa-user-edit"></i> Review</button>
                  @else
                    <a class="btn btn-sm btn-primary" href="{{ route('proposal.review', ['id' => $proposal->id]) }}" role="button"><i class="fas fa-user-edit"></i> Review</a>
                  @endif

                  {{-- Ubah / Hapus (khusus ketua) --}}
                  @if ($isKetua)
                    @if ($bisaUbah)
                      <a class="btn btn-sm btn-warning" data-toggle="tooltip" title="Ubah usulan" href="{{ route('proposal.edit', ['id' => $proposal->id]) }}" role="button"><i class="fas fa-pencil-alt"></i></a>
                      <form action="{{ route('proposal.delete') }}" class="form-delete" method="post">
                        @csrf
                        @method('delete')
                        <input type="hidden" name="id" value="{{ $proposal->id }}">
                        <button type="button" class="btn btn-sm btn-danger btn-delete" data-toggle="tooltip" title="Hapus usulan"><i class="fas fa-trash-alt"></i></button>
                      </form>
                    @else
                      <button class="btn btn-sm btn-light is-disabled" type="button" data-toggle="tooltip" title="{{ $periodeTutup ? 'Periode ditutup' : 'Usulan sudah diproses, tidak bisa diubah' }}"><i class="fas fa-pencil-alt"></i></button>
                      <button class="btn btn-sm btn-light is-disabled" type="button" data-toggle="tooltip" title="{{ $periodeTutup ? 'Periode ditutup' : 'Usulan sudah diproses, tidak bisa dihapus' }}"><i class="fas fa-trash-alt"></i></button>
                    @endif
                  @endif
                </div>

                @include('pages.student.partials.progress-steps', ['status' => $proposal->status])
              </div>
            @endforeach
          </div>
        @endif
      </div>
    </section>

    <!-- Modal Download -->
    <div class="modal fade" id="modalDownload" tabindex="-1" role="dialog">
      <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title">Download</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
          </div>
          <div class="modal-body">
            <div class="row">
              <div class="col-6">
                <div class="float-right">
                  <form action="{{ route('proposal.download.berita') }}" id="form-berita" method="get" class="d-none">
                    @csrf
                    <input type="text" name="id">
                  </form>
                  <button type="button" class="btn btn-sq btn-success btn-berita"><span><i class="fa fa-file-alt fa-3x"></i><br> Berita Acara</span></button>
                </div>
              </div>
              <div class="col-6">
                <div class="float-left">
                  <form action="{{ route('proposal.download.form') }}" id="form-penilaian" method="get" class="d-none">
                    @csrf
                    <input type="text" name="id">
                  </form>
                  <a class="btn btn-sq btn-warning btn-penilaian" href=""><span><i class="fa fa-copy fa-3x"></i><br> Form Penilaian</span></a>
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('page-js')
  <script src="{{ asset('js/mahasiswa/usulan.js') }}"></script>
@endpush
