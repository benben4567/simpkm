@extends('layouts.master')
@section('content')
  @php
    $teacherId = Auth::user()->teacher->id;
    // Peran dosen ini di tiap proposal (Pembimbing / Reviewer), dari pivot proposal_teacher
    $roleOf = function ($proposal) use ($teacherId) {
      $t = $proposal->teachers->firstWhere('id', $teacherId);
      return $t ? strtolower($t->pivot->jabatan) : '';
    };
    $bimbingan = $proposals->filter(function ($p) use ($roleOf) { return $roleOf($p) === 'pembimbing'; });
    $review = $proposals->filter(function ($p) use ($roleOf) { return $roleOf($p) === 'reviewer'; });
    $menunggu = $review->where('status', 'proses');
    $terbaru = $proposals->sortByDesc('updated_at')->take(6);
  @endphp
  <div class="main-content">
    <section class="section">
      <div class="section-header">
        <h1>Dashboard</h1>
      </div>
      <div class="section-body">
        <div class="welcome">
          <div>
            <div class="eyebrow">Dashboard Dosen</div>
            <h2>Halo, {{ Auth::user()->teacher->nama }}!</h2>
            <p>Selamat datang di Sistem Informasi Program Kreativitas Mahasiswa ITSK RS dr. Soepraoen. Pantau kelompok bimbingan dan proposal yang perlu Anda review.</p>
            <div class="actions">
              <a href="{{ route('teacher.proposal.review') }}" class="btn-glass primary"><i class="fas fa-bookmark"></i> Review PKM</a>
              <a href="{{ route('teacher.proposal.index') }}" class="btn-glass"><i class="fas fa-book"></i> Bimbingan PKM</a>
              <a href="{{ route('teacher.profile.index') }}" class="btn-glass"><i class="fas fa-user"></i> Data Diri</a>
            </div>
          </div>
          <div class="stats">
            <div class="stat"><i class="fas fa-users"></i><strong>{{ $bimbingan->count() }}</strong><span>Bimbingan</span></div>
            <div class="stat"><i class="fas fa-clipboard-check"></i><strong>{{ $review->count() }}</strong><span>Review</span></div>
            <div class="stat warn"><i class="fas fa-hourglass-half"></i><strong>{{ $menunggu->count() }}</strong><span>Sedang Direview</span></div>
          </div>
        </div>

        <div class="card">
          <div class="card-header">
            <h4>Aktivitas Proposal Terbaru</h4>
          </div>
          @if ($terbaru->isEmpty())
            <div class="empty-state">
              <i class="far fa-folder-open"></i>
              <b>Belum ada proposal</b>
              Proposal akan muncul di sini setelah Anda dipilih sebagai pembimbing atau ditugaskan sebagai reviewer.
            </div>
          @else
            <ul class="proposal-list">
              @foreach ($terbaru as $proposal)
                @php($role = $roleOf($proposal))
                <li>
                  <div class="ico"><i class="fas {{ $role === 'reviewer' ? 'fa-clipboard-check' : 'fa-users' }}"></i></div>
                  <div class="meta">
                    @if ($role === 'reviewer')
                      <a href="{{ route('teacher.proposal.review.detail', ['id' => $proposal->id]) }}" title="{{ $proposal->judul }}">{{ $proposal->judul }}</a>
                    @else
                      <a href="{{ route('teacher.proposal.show', ['id' => $proposal->id]) }}" title="{{ $proposal->judul }}">{{ $proposal->judul }}</a>
                    @endif
                    <small>{{ $proposal->skema }} &middot; {{ optional($proposal->period)->tahun ?? '-' }} &middot; Ketua: {{ optional($proposal->students->firstWhere('pivot.jabatan', 'Ketua'))->nama ?? '-' }}</small>
                  </div>
                  <div class="side">
                    <span class="role-pill {{ $role }}">{{ ucfirst($role) ?: '-' }}</span>
                    <span class="status-pill {{ $proposal->status }}">{{ $proposal->status ?: '-' }}</span>
                  </div>
                </li>
              @endforeach
            </ul>
          @endif
        </div>
      </div>
    </section>
  </div>
@endsection
