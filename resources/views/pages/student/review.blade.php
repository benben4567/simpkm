@extends('layouts.master')
@section('content')
  @php
    $isKetua = $ketua && $ketua->user_id == auth()->user()->id;
    $last = $proposal->reviews->last();
    $isAcc = $last && $last->acc == 1;
    $lastFromTeacher = $last && ! $proposal->reviews->first()->is($last) && $last->type == 'teacher';
  @endphp
  <div class="main-content">
    <section class="section">
      <div class="section-header">
        <div class="section-header-back">
          <a href="{{ route('proposal.index') }}" class="btn btn-icon btn-light" aria-label="Kembali"><i class="fas fa-arrow-left"></i></a>
        </div>
        <h1>Review Proposal</h1>
      </div>
      <div class="section-body">
        @include('pages.student.partials.proposal-summary', ['proposal' => $proposal, 'pembimbing' => $pembimbing, 'reviewer' => $reviewer])

        <div class="row">
          <div class="col-lg-8 order-2 order-lg-1">
            <h2 class="section-title mt-0">Riwayat Review</h2>
            <ul class="timeline">
              @foreach ($proposal->reviews as $review)
                @php
                  if ($loop->first) { $kind = 'system'; $who = 'Sistem'; $icon = 'fa-inbox'; $label = 'Proposal Usulan'; $btn = 'btn-light'; }
                  elseif ($review->type == 'student') { $kind = 'student'; $who = 'Tim Pengusul'; $icon = 'fa-users'; $label = 'Hasil Revisi'; $btn = 'btn-info'; }
                  else { $kind = 'teacher'; $who = optional($review->user)->name ?? 'Reviewer'; $icon = 'fa-user-edit'; $label = 'Hasil Review'; $btn = 'btn-primary'; }
                  if ($review->acc == 1) { $kind = 'acc'; $icon = 'fa-check'; }
                  $created = \Carbon\Carbon::parse($review->created_at);
                @endphp
                <li>
                  <div class="t-ico {{ $kind }}"><i class="fas {{ $icon }}"></i></div>
                  <div class="t-body">
                    <div class="t-head">
                      <b>{{ $who }}</b>
                      @if ($review->acc == 1)<span class="status-pill selesai">ACC</span>@endif
                      <span class="when">{{ $created->diffForHumans() }}</span>
                      <span class="date">{{ $created->translatedFormat('d F Y, H:i') }}</span>
                    </div>
                    @if ($loop->first)
                      <p>Proposal usulan diunggah dan diteruskan ke reviewer.</p>
                    @elseif (trim((string) $review->description) !== '')
                      <p>{{ $review->description }}</p>
                    @else
                      <p class="empty">Tidak ada keterangan.</p>
                    @endif
                    <a class="btn btn-sm {{ $btn }}" href="{{ route('proposal.download', ['id' => $review->id]) }}" target="_blank" role="button"><i class="fas fa-download mr-1"></i> {{ $label }}</a>
                  </div>
                </li>
              @endforeach
            </ul>
          </div>

          <div class="col-lg-4 order-1 order-lg-2">
            {{-- Langkah berikutnya --}}
            <div class="card">
              <div class="card-header"><h4>Langkah Berikutnya</h4></div>
              <div class="card-body">
                @if ($isAcc)
                  <div class="callout open shadow-none mb-3 p-0 border-0">
                    <i class="fas fa-check"></i>
                    <div><b>Proposal sudah ACC</b><p>Unduh dan cetak, lalu kumpulkan ke Bidang Kemahasiswaan.</p></div>
                  </div>
                  <a class="btn btn-primary btn-block" href="{{ route('proposal.download', ['id' => $proposal->id]) }}" target="_blank" rel="noopener"><i class="fas fa-file-pdf mr-1"></i> Download Proposal ACC</a>
                @elseif ($lastFromTeacher)
                  <div class="callout closed shadow-none mb-3 p-0 border-0">
                    <i class="fas fa-exclamation"></i>
                    <div><b>Perlu revisi</b><p>Reviewer telah mengunggah hasil review. Unduh, perbaiki proposal, lalu unggah hasil revisi.</p></div>
                  </div>
                @else
                  <div class="callout info shadow-none mb-3 p-0 border-0">
                    <i class="fas fa-hourglass-half"></i>
                    <div><b>Menunggu reviewer</b><p>Proposal sedang direview. Cek halaman ini secara berkala.</p></div>
                  </div>
                @endif

                @if (! $isAcc)
                  @if ($isKetua)
                    <button type="button" class="btn btn-info btn-block" data-toggle="modal" data-target="#modalReview"><i class="fas fa-upload mr-1"></i> Upload Hasil Revisi</button>
                  @else
                    <p class="text-muted small mb-0"><i class="fas fa-info-circle mr-1"></i> Hasil revisi diunggah oleh ketua kelompok.</p>
                  @endif
                @endif
              </div>
            </div>

            {{-- Tim --}}
            <div class="card">
              <div class="card-header"><h4>Tim Pengusul</h4></div>
              <div class="card-body">
                <div class="people summary" style="display: grid; grid-template-columns: 1fr; gap: 12px;">
                  @if ($ketua)
                    <div class="person">
                      <span class="av">{{ initials($ketua->nama) }}</span>
                      <div><small><i class="fas fa-crown text-warning"></i> Ketua</small><b>{{ $ketua->nama }}</b> <span class="text-muted small">{{ $ketua->nim }}</span></div>
                    </div>
                  @endif
                  @foreach ($anggota as $ang)
                    <div class="person">
                      <span class="av alt">{{ initials($ang['nama']) }}</span>
                      <div><small>Anggota</small><b>{{ $ang['nama'] }}</b> <span class="text-muted small">{{ $ang['nim'] }}</span></div>
                    </div>
                  @endforeach
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>

    <!-- Modal Review -->
    <div class="modal fade" id="modalReview" tabindex="-1" role="dialog" aria-labelledby="modalTitleReview" aria-hidden="true">
      <div class="modal-dialog modal-dialog-centered" role="document">
        <div class="modal-content">
          <div class="modal-header">
            <h5 class="modal-title" id="modalTitleReview">Upload Hasil Revisi</h5>
            <button type="button" class="close" data-dismiss="modal" aria-label="Tutup"><span aria-hidden="true">&times;</span></button>
          </div>
          <form method="post" id="form-review">
            <div class="modal-body">
              <input type="text" class="d-none" name="id-proposal" value="{{ $proposal->id }}">
              <div class="form-group">
                <label for="deskripsi">Penjelasan Singkat <span class="text-muted font-weight-normal">(opsional)</span></label>
                <textarea class="form-control" id="deskripsi" name="deskripsi" rows="4" style="height: auto;" placeholder="Mis. bagian yang sudah diperbaiki"></textarea>
              </div>
              <div class="form-group mb-0">
                <label for="customFile">File Hasil Revisi <span class="text-danger">*</span></label>
                <div class="dropzone" data-max-mb="5">
                  <input type="file" accept="application/pdf" name="file" id="customFile" required>
                  <div class="dz-ico"><i class="fas fa-file-pdf"></i></div>
                  <b>Klik atau seret file PDF ke sini</b>
                  <small>Format PDF, maksimal 5 MB</small>
                  <span class="dz-name"></span>
                  <small class="dz-warn text-danger d-block"></small>
                </div>
              </div>
            </div>
            <div class="modal-footer">
              <button type="button" class="btn btn-light" data-dismiss="modal">Batal</button>
              <button type="submit" class="btn btn-primary"><i class="fas fa-upload mr-1"></i> Simpan</button>
            </div>
          </form>
        </div>
      </div>
    </div>
  </div>
@endsection

@push('page-js')
  <script src="{{ asset('js/mahasiswa/review.js') }}"></script>
@endpush
