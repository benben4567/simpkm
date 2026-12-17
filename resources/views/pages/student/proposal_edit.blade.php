@extends('layouts.master')
@section('content')
  <div class="main-content">
    <section class="section">
      <div class="section-header">
        <div class="section-header-back">
          <a href="{{ route('proposal.index') }}" class="btn btn-icon btn-light" aria-label="Kembali"><i class="fas fa-arrow-left"></i></a>
        </div>
        <h1>Ubah Usulan</h1>
      </div>
      <div class="section-body">
        <div class="row">
          <div class="col-lg-8">
            <div class="card">
              <div class="card-header">
                <h4>Detail Proposal</h4>
                <div class="header-tools"><span class="status-pill {{ $proposal->status }}">{{ $proposal->status }}</span></div>
              </div>
              <form action="{{ route('proposal.update') }}" method="post" autocomplete="off" enctype="multipart/form-data" id="edit-proposal" data-loading="Menyimpan...">
                @csrf
                @method('put')
                <input type="text" name="id" value="{{ $proposal->id }}" hidden>
                <div class="card-body">
                  <div class="row">
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="tahun">Tahun</label>
                        <input type="text" class="form-control" id="tahun" value="{{ $proposal->period->tahun }}" disabled>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-group">
                        <label>Skema PKM</label>
                        <input type="text" class="form-control" value="{{ $proposal->skema }}" disabled>
                      </div>
                    </div>
                  </div>
                  <div class="row">
                    <div class="col-md-6">
                      <div class="form-group">
                        <label for="jabatan">Jabatan</label>
                        <input type="text" class="form-control" value="Ketua Kelompok" id="jabatan" disabled>
                      </div>
                    </div>
                    <div class="col-md-6">
                      <div class="form-group">
                        <label>Dosen Pendamping</label>
                        <input type="text" class="form-control" value="{{ $pembimbing->nama ?? '-' }}" disabled>
                      </div>
                    </div>
                  </div>
                  <div class="form-group">
                    <label for="judul">Judul</label>
                    <textarea class="form-control @error('judul') is-invalid @enderror" name="judul" id="judul" rows="3" style="height:auto;">{{ old('judul', $proposal->judul) }}</textarea>
                    @error('judul')<div class="invalid-feedback">{{ $message }}</div>@enderror
                  </div>

                  @if ($proposal->status == 'kompilasi')
                    <div class="form-group mb-0">
                      <label for="customFile">File Proposal <span class="text-danger">*</span></label>
                      <div class="dropzone @error('file') is-invalid @enderror" data-max-mb="2">
                        <input type="file" accept="application/pdf" name="file" id="customFile">
                        <div class="dz-ico"><i class="fas fa-file-pdf"></i></div>
                        <b>Klik atau seret file PDF ke sini</b>
                        <small>Wajib diunggah ulang saat menyimpan perubahan &middot; PDF, maks. 2 MB</small>
                        <span class="dz-name"></span>
                        <small class="dz-warn text-danger d-block"></small>
                      </div>
                      @error('file')<div class="text-danger small mt-2">{{ $message }}</div>@enderror
                    </div>
                  @endif
                </div>
                <div class="card-footer d-flex" style="gap: 10px;">
                  <button type="submit" class="btn btn-primary"><i class="fas fa-save mr-1"></i> Simpan Perubahan</button>
                  <a class="btn btn-light" href="{{ route('proposal.index') }}" role="button">Batal</a>
                </div>
              </form>
            </div>
          </div>
          <div class="col-lg-4">
            <div class="card">
              <div class="card-header"><h4>Catatan</h4></div>
              <div class="card-body">
                <ul class="tips">
                  <li><i class="fas fa-lock"></i><span>Tahun, skema, dan dosen pendamping <b>tidak dapat diubah</b>. Hapus lalu buat ulang usulan jika perlu mengganti.</span></li>
                  <li><i class="fas fa-file-pdf"></i><span>Selama status masih <b>Kompilasi</b>, setiap kali menyimpan perubahan file proposal <b>wajib diunggah ulang</b>.</span></li>
                </ul>
              </div>
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
@endsection
