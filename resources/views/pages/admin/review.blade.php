@extends('layouts.master')
@section('content')
<div class="main-content">
  <section class="section">
    <div class="section-header">
      <div class="section-header-back">
        <a href="{{ route('usulan.index') }}" class="btn btn-icon btn-light" aria-label="Kembali ke daftar usulan"><i class="fas fa-arrow-left"></i></a>
      </div>
      <h1>Detail Proposal</h1>
    </div>
    @php
      $lastReview = $proposal->reviews->last();
      $isAcc = optional($lastReview)->acc == 1;
      $totalTim = ($ketua ? 1 : 0) + count($anggota);
    @endphp
    <div class="section-body">
      <div class="detail-grid">
        <div class="col-main">
          <div class="card area-info">
            <div class="card-body">
              <div class="d-flex flex-wrap" style="gap: 6px;">
                <span class="role-pill">{{ $proposal->skema }}</span>
                <span class="status-pill {{ $proposal->status }}">{{ $proposal->status ?: '-' }}</span>
                @if ($isAcc)
                  <span class="status-pill selesai">ACC</span>
                @endif
              </div>
              <h2 class="proposal-title">{{ $proposal->judul }}</h2>
              <div class="meta-inline">
                <span><i class="far fa-calendar"></i> Diusulkan {{ $proposal->created_at ? $proposal->created_at->isoFormat('D MMMM Y') : '-' }}</span>
                @if ($periode)
                  <span><i class="far fa-clock"></i> Periode {{ $periode->tahun }}</span>
                @endif
                <span><i class="far fa-comments"></i> {{ max($proposal->reviews->count() - 1, 0) }} aktivitas review</span>
              </div>
              <div class="progress-wrap">
                @include('pages.student.partials.progress-steps', ['status' => $proposal->status])
              </div>
            </div>
          </div>

          <div class="card area-history">
            <div class="card-header">
              <h4>Riwayat Review</h4>
            </div>
            <div class="card-body">
              <ul class="timeline compact">
                @foreach ($proposal->reviews as $review)
                  @php
                    if ($loop->first) { $kind = 'system'; $who = 'Sistem'; $icon = 'fa-inbox'; $label = 'Proposal Usulan'; }
                    elseif ($review->type == 'student') { $kind = 'student'; $who = 'Tim Pengusul'; $icon = 'fa-users'; $label = 'Hasil Revisi'; }
                    else { $kind = 'teacher'; $who = optional($review->user)->name ?? 'Reviewer'; $icon = 'fa-user-edit'; $label = 'Hasil Review'; }
                    if ($review->acc == 1) { $kind = 'acc'; $icon = 'fa-check'; }
                    $created = \Carbon\Carbon::parse($review->created_at);
                  @endphp
                  <li>
                    <div class="t-ico {{ $kind }}"><i class="fas {{ $icon }}"></i></div>
                    <div class="t-body">
                      <div class="t-head">
                        <b>{{ $who }}</b>
                        @if ($review->acc == 1)<span class="status-pill selesai">ACC</span>@endif
                        <span class="date" title="{{ $created->translatedFormat('d F Y, H:i:s') }}">{{ $created->translatedFormat('d M Y, H:i') }} &middot; {{ $created->diffForHumans() }}</span>
                      </div>
                      @if (trim((string) $review->description) !== '')
                        <p>{{ $review->description }}</p>
                      @else
                        <p class="empty">Tidak ada keterangan.</p>
                      @endif
                      {{-- Selalu lewat route unduh (signed URL): file S3 private, file_url langsung = AccessDenied --}}
                      <a class="file-link" href="{{ route('usulan.download', ['id' => $review->id]) }}" target="_blank" rel="noopener">
                        <i class="fas fa-file-pdf"></i> {{ $label }} <i class="fas fa-external-link-alt ext"></i>
                      </a>
                    </div>
                  </li>
                @endforeach
              </ul>
            </div>
          </div>

        </div>

        <div class="col-side">
          <div class="card area-status">
            <div class="card-body">
              <div class="status-box {{ $isAcc ? 'ok' : 'wait' }}">
                <i class="fas {{ $isAcc ? 'fa-check-circle' : 'fa-hourglass-half' }}"></i>
                <div>
                  <b>{{ $isAcc ? 'Proposal sudah ACC' : 'Belum ACC' }}</b>
                  <span>{{ $isAcc ? 'Diterima ' . \Carbon\Carbon::parse($lastReview->created_at)->translatedFormat('d F Y') : 'Proses review masih berjalan.' }}</span>
                </div>
              </div>
              @if ($proposal->reviews->last()->acc == 1)
                <a type="button" class="btn btn-primary btn-block" href="{{ route('usulan.download', ['id' => $proposal->id]) }}" target="_blank" rel="noopener"><i class="fas fa-file-pdf mr-1"></i> Download Proposal ACC</a>
              @else
                @if (!auth()->user()->getRoleNames()->first() == 'admin' )
                <button type="button" class="btn btn-primary" data-toggle="modal" data-target="#modalReview"><i class="fas fa-upload"></i> Hasil Review</button>
                <button type="button" class="btn btn-success" data-toggle="modal" data-target="#modalAcc"><i class="fas fa-clipboard-check"></i> Acc Proposal</button>
                @else
                <p class="side-note mb-0"><i class="fas fa-hourglass-half mr-1"></i> Menunggu ACC dari reviewer.</p>
                @endif

              @endif
            </div>
          </div>

          <div class="card area-dosen">
            <div class="card-header"><h4>Dosen</h4></div>
            <div class="card-body">
              <ul class="people-list">
                <li>
                  <span class="av {{ $pembimbing ? '' : 'muted' }}">{{ $pembimbing ? initials($pembimbing->nama) : '-' }}</span>
                  <div><b>{{ $pembimbing->nama ?? 'Belum ditentukan' }}</b><small>Pembimbing</small></div>
                </li>
                <li>
                  <span class="av alt {{ $reviewer ? '' : 'muted' }}">{{ $reviewer ? initials($reviewer->nama) : '-' }}</span>
                  <div><b>{{ $reviewer->nama ?? 'Belum ditentukan' }}</b><small>Reviewer</small></div>
                </li>
              </ul>
            </div>
          </div>

          <div class="card area-tim">
            <div class="card-header"><h4>Tim Pengusul <span class="count">{{ $totalTim }}</span></h4></div>
            <div class="card-body">
              <ul class="people-list">
                @if ($ketua)
                  <li>
                    <span class="av">{{ initials($ketua->nama) }}</span>
                    <div><b>{{ $ketua->nama }}</b><small>{{ $ketua->nim }}</small></div>
                    <span class="tag-ketua"><i class="fas fa-crown"></i> Ketua</span>
                  </li>
                @endif
                @foreach ($anggota as $ang)
                  <li>
                    <span class="av alt">{{ initials($ang['nama']) }}</span>
                    <div><b>{{ $ang['nama'] }}</b><small>{{ $ang['nim'] }}</small></div>
                  </li>
                @endforeach
              </ul>
            </div>
          </div>
        </div>
      </div>
    </div>
  </section>

  <!-- Modal Review -->
  <div class="modal fade" id="modalReview" tabindex="-1" role="dialog" aria-labelledby="modalTitleReview" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Review Proposal</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
        </div>
        <form method="post" id="form-review">
        <div class="modal-body">
          <div class="row">
            <div class="col-12">
                <input type="text" class="d-none" name="id-proposal" value="{{ $proposal->id }}">
                <div class="form-group">
                  <label>Instruksi Singkat</label>
                  <textarea class="form-control h-100" name="deskripsi" rows="5" required></textarea>
                </div>
                <div class="form-group">
                  <label for="">File Hasil Review</label>
                  <div class="custom-file">
                    <input type="file" class="custom-file-input @error('file') is-invalid @enderror" accept="application/pdf" name="file" id="customFile" required>
                    <label class="custom-file-label" for="customFile"></label>
                    <small id="fileHelpId" class="form-text text-muted">Format file : PDF | Maks. 5MB</small>
                    @error('file')
                      <div class="invalid-feedback">
                        {{ $message }}
                      </div>
                    @enderror
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <!-- Modal Acc -->
  <div class="modal fade" id="modalAcc" tabindex="-1" role="dialog" aria-labelledby="modalTitleAcc" aria-hidden="true">
    <div class="modal-dialog" role="document">
      <div class="modal-content">
        <div class="modal-header">
          <h5 class="modal-title">Acc Proposal</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Close">
              <span aria-hidden="true">&times;</span>
            </button>
        </div>
        <form method="post" id="form-acc">
        <div class="modal-body">
          <div class="row">
            <div class="col-12">
                <input type="text" class="d-none" name="id-proposal" value="{{ $proposal->id }}">
                <div class="form-group">
                  <label>Instruksi Singkat (opsional)</label>
                  <textarea class="form-control h-100" name="deskripsi" rows="5"></textarea>
                </div>
                <div class="form-group">
                  <label for="">File Proposal Acc</label>
                  <div class="custom-file">
                    <input type="file" class="custom-file-input @error('file') is-invalid @enderror" accept="application/pdf" name="file" id="customFile" required>
                    <label class="custom-file-label" for="customFile"></label>
                    <small id="fileHelpId" class="form-text text-muted">Format file : PDF | Maks. 5MB</small>
                    @error('file')
                      <div class="invalid-feedback">
                        {{ $message }}
                      </div>
                    @enderror
                  </div>
                </div>
              </div>
            </div>
          </div>
          <div class="modal-footer">
            <button type="submit" class="btn btn-primary">Simpan</button>
            <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
          </div>
        </form>
      </div>
    </div>
  </div>

  <form action="{{ route('usulan.download.berita') }}" id="form-berita" method="get" class="d-none">
    @csrf
    <input type="text" name="id" value="{{ $proposal->id }}">
  </form>

  <form action="{{ route('usulan.download.form') }}" id="form-penilaian" method="get" class="d-none">
    @csrf
    <input type="text" name="id" value="{{ $proposal->id }}">
  </form>
</div>
@endsection

@push('lib-js')

@endpush

@push('page-js')
@endpush

@push('css')
@endpush
