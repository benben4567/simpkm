@extends('layouts.master')
@section('content')
  <div class="main-content">
    <section class="section">
      <div class="section-header">
        <h1>Dashboard</h1>
      </div>
      <div class="section-body">
      @if(Auth::user()->student->major_id == null)
        {{-- Data diri belum lengkap --}}
        <div class="welcome welcome-single">
          <div>
            <div class="eyebrow">Langkah pertama</div>
            <h2>Selamat datang, {{ first_name(Auth::user()->student->nama) }}!</h2>
            <p>Sebelum mulai, silakan lengkapi data diri dulu ya. Data ini dibutuhkan untuk mengusulkan PKM dan ditambahkan sebagai anggota kelompok.</p>
            <div class="actions">
              <a href="{{ route('profile.index') }}" class="btn-glass primary"><i class="fas fa-user"></i> Lengkapi Data Diri</a>
              <a href="{{ route('panduan.index') }}" class="btn-glass"><i class="fas fa-book-open"></i> Baca Panduan</a>
            </div>
          </div>
        </div>
      @else
        @php
          $byStatus = $proposals->countBy('status');
        @endphp
        <div class="welcome">
          <div>
            <div class="eyebrow">Dashboard Mahasiswa</div>
            <h2>Halo, {{ first_name(Auth::user()->student->nama) }}!</h2>
            <p>Selamat datang di Sistem Informasi Program Kreativitas Mahasiswa ITSK RS dr. Soepraoen. Pantau usulan PKM kelompokmu di sini.</p>
            <div class="actions">
              <a href="{{ route('proposal.index') }}" class="btn-glass primary"><i class="fas fa-book"></i> Usulan PKM</a>
              <a href="{{ route('profile.index') }}" class="btn-glass"><i class="fas fa-user"></i> Data Diri</a>
              <a href="{{ route('panduan.index') }}" class="btn-glass"><i class="fas fa-book-open"></i> Panduan</a>
            </div>
          </div>
          <div class="stats">
            <div class="stat"><i class="fas fa-layer-group"></i><strong>{{ $proposals->count() }}</strong><span>Total Usulan</span></div>
            <div class="stat warn"><i class="fas fa-hourglass-half"></i><strong>{{ ($byStatus['kompilasi'] ?? 0) + ($byStatus['proses'] ?? 0) }}</strong><span>Dalam Proses</span></div>
            <div class="stat ok"><i class="fas fa-check-circle"></i><strong>{{ $byStatus['selesai'] ?? 0 }}</strong><span>Selesai</span></div>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <h4>Usulan Proposal</h4>
            <div class="header-tools">
              <a href="{{ route('proposal.index') }}" class="btn btn-sm btn-light">Kelola <i class="fas fa-arrow-right ml-1"></i></a>
            </div>
          </div>
          @if ($proposals->isEmpty())
            <div class="empty-state">
              <i class="far fa-folder-open"></i>
              <b>Belum ada usulan PKM</b>
              Ketua kelompok dapat membuat usulan di menu <a href="{{ route('proposal.index') }}">Usulan PKM</a>. Anggota akan otomatis melihat usulan di sini setelah ditambahkan.
            </div>
          @else
            <div class="card-body p-0">
              <div class="table-responsive">
                <table class="table table-md mb-0" id="table">
                  <thead>
                    <tr>
                      <th class="text-center" style="width: 60px">#</th>
                      <th>Judul</th>
                      <th class="text-center">Tahun</th>
                      <th class="text-center">Status</th>
                      <th>Dosen Pembimbing</th>
                    </tr>
                  </thead>
                  <tbody>
                  @foreach($proposals as $proposal)
                    <tr>
                      <td class="text-center">{{ $loop->iteration }}</td>
                      <td>
                        <a href="{{ route('proposal.show', ['id' => $proposal->id]) }}" class="font-weight-bold">{{ $proposal->judul }}</a>
                        <div><span class="role-pill">{{ $proposal->skema }}</span></div>
                      </td>
                      <td class="text-center">{{ optional($proposal->period)->tahun ?? '-' }}</td>
                      <td class="text-center"><span class="status-pill {{ $proposal->status }}">{{ $proposal->status ?: '-' }}</span></td>
                      <td>{{ $proposal->pembimbing->pluck('nama')->implode(', ') ?: '-' }}</td>
                    </tr>
                  @endforeach
                  </tbody>
                </table>
              </div>
            </div>
          @endif
        </div>
      @endif
      </div>
    </section>
  </div>
@endsection

@push('lib-js')
  {{-- Datatables --}}
  <script src="{{ asset('vendor/datatables/datatables.min.js') }}"></script>
@endpush

@push('page-js')
  <script src="{{ asset('js/mahasiswa/index.js') }}"></script>
@endpush

@push('css')
  <link rel="stylesheet" href="{{ asset('vendor/datatables/datatables.min.css') }}">
@endpush
