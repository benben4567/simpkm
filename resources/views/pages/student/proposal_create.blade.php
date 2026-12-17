@extends('layouts.master')
@section('content')
  <div class="main-content">
    <section class="section">
      <div class="section-header">
        <div class="section-header-back">
          <a href="{{ route('proposal.index') }}" class="btn btn-icon btn-light" aria-label="Kembali"><i class="fas fa-arrow-left"></i></a>
        </div>
        <h1>Usulan Baru</h1>
      </div>
      <div class="section-body">
        @if($periode->pendaftaran == 'buka')
          <div class="row">
            <div class="col-lg-8">
              <div class="card">
                <div class="card-header">
                  <h4>Data Usulan PKM {{ $periode->tahun }}</h4>
                </div>
                <form action="{{ route('proposal.store') }}" method="post" autocomplete="off" enctype="multipart/form-data" data-loading="Mengunggah...">
                  @csrf
                  <div class="card-body">
                    <div class="row">
                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="tahun">Tahun</label>
                          <input type="text" class="form-control @error('tahun') is-invalid @enderror" name="tahun" id="tahun" value="{{ $periode->tahun }}" readonly>
                          @error('tahun')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="jabatan">Jabatan</label>
                          <input type="text" class="form-control @error('jabatan') is-invalid @enderror" name="jabatan" value="Ketua" id="jabatan" disabled>
                          @error('jabatan')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                      </div>
                    </div>
                    <div class="row">
                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="skema">Skema PKM <span class="text-danger">*</span></label>
                          <select class="form-control @error('skema') is-invalid @enderror" name="skema" id="skema">
                            <option selected disabled>- pilih skema -</option>
                            @foreach ($skema as $s)
                              <option value="{{ $s->nama }}" {{ $s->nama == old('skema') ? 'selected' : '' }}>{{ $s->nama . ' (' . $s->kepanjangan . ')' }}</option>
                            @endforeach
                          </select>
                          @error('skema')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                      </div>
                      <div class="col-md-6">
                        <div class="form-group">
                          <label for="dosen">Dosen Pendamping <span class="text-danger">*</span></label>
                          <select class="form-control @error('dosen') is-invalid @enderror" name="dosen" id="dosen">
                            <option selected disabled>- pilih dosen -</option>
                            @foreach($teachers as $teacher)
                              <option value="{{ $teacher->id }}" {{ old('dosen') == $teacher->id ? 'selected' : '' }}>{{ $teacher->nama }}</option>
                            @endforeach
                          </select>
                          @error('dosen')<div class="invalid-feedback">{{ $message }}</div>@enderror
                        </div>
                      </div>
                    </div>
                    <div class="form-group">
                      <label for="judul">Judul <span class="text-danger">*</span></label>
                      <textarea class="form-control @error('judul') is-invalid @enderror" name="judul" id="judul" rows="3" style="height:auto;" placeholder="Tulis judul proposal PKM">{{ old('judul') }}</textarea>
                      @error('judul')<div class="invalid-feedback">{{ $message }}</div>@enderror
                    </div>
                    <div class="form-group mb-0">
                      <label for="customFile">File Proposal <span class="text-danger">*</span></label>
                      <div class="dropzone @error('file') is-invalid @enderror" data-max-mb="2">
                        <input type="file" accept="application/pdf" name="file" id="customFile">
                        <div class="dz-ico"><i class="fas fa-file-pdf"></i></div>
                        <b>Klik atau seret file PDF ke sini</b>
                        <small>Format PDF, maksimal 2 MB</small>
                        <span class="dz-name"></span>
                        <small class="dz-warn text-danger d-block"></small>
                      </div>
                      @error('file')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                    </div>
                  </div>
                  <div class="card-footer d-flex" style="gap: 10px;">
                    <button type="submit" class="btn btn-primary"><i class="fas fa-paper-plane mr-1"></i> Kirim Usulan</button>
                    <a class="btn btn-light" href="{{ route('proposal.index') }}" role="button">Batal</a>
                  </div>
                </form>
              </div>
            </div>
            <div class="col-lg-4">
              <div class="card">
                <div class="card-header"><h4>Sebelum mengirim</h4></div>
                <div class="card-body">
                  <ul class="tips">
                    <li><i class="fas fa-crown"></i><span>Usulan dibuat <b>hanya oleh Ketua Kelompok</b>. Anggota ditambahkan setelah usulan tersimpan.</span></li>
                    <li><i class="fas fa-file-pdf"></i><span>Unggah proposal dalam format <b>PDF</b> dengan ukuran maksimal <b>2 MB</b>.</span></li>
                    <li><i class="fas fa-user-tie"></i><span>Pastikan dosen pendamping sudah bersedia membimbing kelompok Anda.</span></li>
                    <li><i class="fas fa-pencil-alt"></i><span>Usulan masih bisa diubah atau dihapus selama berstatus <b>Kompilasi</b>.</span></li>
                  </ul>
                </div>
              </div>
            </div>
          </div>
        @else
          <div class="callout {{ $periode->tahun <= date('Y') ? 'closed' : 'info' }}">
            <i class="fas {{ $periode->tahun <= date('Y') ? 'fa-lock' : 'fa-info' }}"></i>
            <div>
              @if ($periode->tahun <= date('Y'))
                <b>Usulan proposal PKM {{ $periode->tahun }} sudah ditutup.</b>
              @else
                <b>Usulan proposal PKM tahun {{ $periode->tahun }} belum dibuka.</b>
              @endif
              <p><a href="{{ route('proposal.index') }}">Kembali ke daftar usulan</a></p>
            </div>
          </div>
        @endif
      </div>
    </section>
  </div>
@endsection
