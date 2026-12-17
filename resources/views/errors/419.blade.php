@extends('errors::simpkm')

@section('title', 'Sesi Kedaluwarsa')
@section('code', '419')
@section('icon', 'bi-hourglass-split')
@section('message', 'Sesi Anda telah berakhir')
@section('description', 'Halaman terlalu lama dibiarkan terbuka sehingga sesinya kedaluwarsa. Muat ulang halaman lalu coba kirim kembali.')

@section('actions')
    <a href="javascript:history.back()" class="btn btn-primary"><i class="bi bi-arrow-clockwise"></i> Kembali &amp; Coba Lagi</a>
    <a href="{{ url('/') }}" class="btn btn-ghost"><i class="bi bi-house"></i> Kembali ke Beranda</a>
@endsection
