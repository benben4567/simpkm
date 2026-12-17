@extends('errors::simpkm')

@section('title', 'Tidak Terautentikasi')
@section('code', '401')
@section('icon', 'bi-person-lock')
@section('message', 'Silakan masuk terlebih dahulu')
@section('description', 'Anda perlu login untuk mengakses halaman ini.')

@section('actions')
    <a href="{{ route('login') }}" class="btn btn-primary"><i class="bi bi-box-arrow-in-right"></i> Masuk</a>
    <a href="{{ url('/') }}" class="btn btn-ghost"><i class="bi bi-house"></i> Kembali ke Beranda</a>
@endsection
