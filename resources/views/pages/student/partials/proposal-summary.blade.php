{{-- Ringkasan proposal. Param: $proposal, $pembimbing (nullable), $reviewer (nullable) --}}
<div class="card">
  <div class="card-body">
    <div class="summary">
      <div>
        <div class="tags">
          <span class="role-pill">{{ $proposal->skema }}</span>
          <span class="status-pill {{ $proposal->status }}">{{ $proposal->status ?: '-' }}</span>
        </div>
        <h2>{{ $proposal->judul }}</h2>
        <div class="meta-row">
          <span><i class="far fa-calendar"></i>Diusulkan {{ $proposal->created_at ? $proposal->created_at->isoFormat('D MMMM Y') : '-' }}</span>
          @if ($proposal->period)
            <span><i class="far fa-clock"></i>Periode {{ $proposal->period->tahun }}</span>
          @endif
        </div>
        <div class="mt-4">
          @include('pages.student.partials.progress-steps', ['status' => $proposal->status])
        </div>
      </div>
      <div class="people">
        <div class="person">
          <span class="av {{ $pembimbing ? '' : 'muted' }}">{{ $pembimbing ? initials($pembimbing->nama) : '-' }}</span>
          <div><small>Pembimbing</small><b>{{ $pembimbing->nama ?? 'Belum ditentukan' }}</b></div>
        </div>
        <div class="person">
          <span class="av alt {{ $reviewer ? '' : 'muted' }}">{{ $reviewer ? initials($reviewer->nama) : '-' }}</span>
          <div><small>Reviewer</small><b>{{ $reviewer->nama ?? 'Belum ditentukan' }}</b></div>
        </div>
      </div>
    </div>
  </div>
</div>
