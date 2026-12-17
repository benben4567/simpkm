@extends('layouts.master')
@section('content')
    <div class="main-content">
        <section class="section">
            <div class="section-header">
                <h1>Dashboard</h1>
                @if ($periodeAktif)
                    <span class="ml-auto badge-period">Periode aktif: {{ $periodeAktif->tahun }}</span>
                @else
                    <span class="ml-auto badge-period off">Tidak ada periode aktif</span>
                @endif
            </div>
            <div class="row">
                <div class="col-lg-3 col-md-6 col-sm-6 col-12">
                    <div class="card card-statistic-1">
                        <div class="card-icon bg-primary">
                            <i class="far fa-caret-square-up"></i>
                        </div>
                        <div class="card-wrap">
                            <div class="card-header">
                                <h4>Usulan</h4>
                            </div>
                            <div class="card-body">
                                {{ $proposal }}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-sm-6 col-12">
                    <div class="card card-statistic-1">
                        <div class="card-icon bg-danger">
                            <i class="far fa-check-square"></i>
                        </div>
                        <div class="card-wrap">
                            <div class="card-header">
                                <h4>Sudah ACC</h4>
                            </div>
                            <div class="card-body">
                                {{ $acc }}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-sm-6 col-12">
                    <div class="card card-statistic-1">
                        <div class="card-icon bg-warning">
                            <i class="far fa-flag"></i>
                        </div>
                        <div class="card-wrap">
                            <div class="card-header">
                                <h4>Prodi</h4>
                            </div>
                            <div class="card-body">
                                {{ $major }}
                            </div>
                        </div>
                    </div>
                </div>
                <div class="col-lg-3 col-md-6 col-sm-6 col-12">
                    <div class="card card-statistic-1">
                        <div class="card-icon bg-success">
                            <i class="fas fa-user"></i>
                        </div>
                        <div class="card-wrap">
                            <div class="card-header">
                                <h4>Mahasiswa</h4>
                            </div>
                            <div class="card-body">
                                {{ $student }}
                            </div>
                        </div>
                    </div>
                </div>
            </div>
            <div class="row">
                <div class="col-lg-8 col-md-12 col-12 col-sm-12">
                    <div class="card">
                        <div class="card-header">
                            <h4>Jumlah Usulan per Tahun</h4>
                        </div>
                        <div class="card-body">
                            <canvas id="myChart" height="182"></canvas>
                        </div>
                    </div>
                </div>
                <div class="col-lg-4 col-md-12 col-12 col-sm-12">
                    <div class="card">
                        <div class="card-header">
                            <h4>Rekap per Skema</h4>
                            <div class="header-tools">
                                <select name="periode" aria-label="Pilih periode">
                                    @foreach ($periods->sortByDesc('tahun') as $period)
                                        <option value="{{ $period->tahun }}" {{ optional($periodeAktif)->tahun == $period->tahun ? 'selected' : '' }}>{{ $period->tahun }}</option>
                                    @endforeach
                                </select>
                            </div>
                        </div>
                        <ul class="recap-list" id="recap">
                            @foreach (['PKM-R', 'PKM-K', 'PKM-PM', 'PKM-PI', 'PKM-KC', 'PKM-AI', 'PKM-GT'] as $skema)
                                <li><div class="row-top"><b>{{ $skema }}</b><span>0</span></div><div class="bar"><span></span></div></li>
                            @endforeach
                        </ul>
                        <div class="recap-total mb-3"><span>Total usulan</span><b id="recap-total">0</b></div>
                    </div>
                </div>
            </div>
        </section>
    </div>
@endsection

@push('lib-js')
    <script src="{{ asset('vendor/chart.js/dist/Chart.min.js') }}"></script>
@endpush

@push('page-js')
    <script src="{{ asset('js/admin/index.js') }}"></script>
@endpush

