@extends('errors::simpkm')

@section('title', 'Sedang Pemeliharaan')
@section('code', '503')
@section('icon', 'bi-tools')
@section('message', 'Sedang dalam pemeliharaan')
@section('description', 'SIMPKM sedang diperbarui agar lebih baik. Silakan kembali beberapa saat lagi.')

@php($reason = $exception->getMessage())
@if ($reason && $reason !== 'Service Unavailable')
    @section('detail', $reason)
@endif

@section('actions')
    <a href="javascript:location.reload()" class="btn btn-primary"><i class="bi bi-arrow-clockwise"></i> Muat Ulang</a>
@endsection
