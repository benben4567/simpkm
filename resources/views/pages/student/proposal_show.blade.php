@extends('layouts.master')
@section('content')
  <div class="main-content">
    <section class="section">
      <div class="section-header">
        <div class="section-header-back">
          <a href="{{ url()->previous() !== url()->current() ? url()->previous() : route('proposal.index') }}" class="btn btn-icon btn-light" aria-label="Kembali"><i class="fas fa-arrow-left"></i></a>
        </div>
        <h1>Detail Usulan</h1>
      </div>
      <div class="section-body">
        @include('pages.student.partials.proposal-summary', ['proposal' => $proposal, 'pembimbing' => $pembimbing, 'reviewer' => $reviewer])

        <div class="card">
          <div class="card-header">
            <h4>Anggota Pengusul <span class="text-muted font-weight-normal">({{ $members->count() }})</span></h4>
            @if ($proposal->status != 'kompilasi')
              <div class="header-tools">
                <a href="{{ route('proposal.review', ['id' => $proposal->id]) }}" class="btn btn-sm btn-primary"><i class="fas fa-user-edit mr-1"></i> Lihat Review</a>
              </div>
            @endif
          </div>
          <div class="card-body">
            <div class="members">
              @foreach ($members as $member)
                @php($isMemberKetua = $member->pivot->jabatan == 'Ketua')
                <div class="member {{ $isMemberKetua ? 'ketua' : '' }}">
                  <div class="person"><span class="av {{ $isMemberKetua ? '' : 'alt' }}">{{ initials($member->nama) }}</span></div>
                  <div class="info">
                    <b title="{{ $member->nama }}">{{ $member->nama }}</b>
                    <small>@if ($isMemberKetua)<i class="fas fa-crown text-warning mr-1"></i>@endif{{ $member->pivot->jabatan }} &middot; {{ $member->nim }}</small>
                  </div>
                </div>
              @endforeach
            </div>
          </div>
        </div>
      </div>
    </section>
  </div>
@endsection
