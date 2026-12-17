{{-- Langkah status usulan: kompilasi → proses (review) → selesai. Param: $status --}}
@php
  $order = ['kompilasi' => 0, 'proses' => 1, 'selesai' => 2];
  $pos = $order[$status] ?? 0;
  $steps = [['Kompilasi', 'fa-inbox'], ['Direview', 'fa-user-edit'], ['Selesai', 'fa-flag-checkered']];
@endphp
<div class="progress-steps" aria-label="Status: {{ $status }}">
  @foreach ($steps as $i => [$label, $icon])
    @php($state = $i < $pos || ($i === $pos && $status === 'selesai') ? 'done' : ($i === $pos ? 'current' : ''))
    <div class="ps {{ $state }}">
      <span class="d">@if ($state === 'done')<i class="fas fa-check"></i>@else<i class="fas {{ $icon }}"></i>@endif</span>
      <span class="lbl">{{ $label }}</span>
    </div>
    @if (! $loop->last)
      <div class="line {{ $i < $pos ? 'done' : '' }}"></div>
    @endif
  @endforeach
</div>
