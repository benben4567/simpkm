@extends('errors::simpkm')

@section('title', 'Akses Ditolak')
@section('code', '403')
@section('icon', 'bi-shield-lock')
@section('message', 'Akses ditolak')
@section('description', 'Anda tidak memiliki izin untuk membuka halaman ini. Jika menurut Anda ini keliru, hubungi admin SIMPKM.')

@php($reason = $exception->getMessage())
@if ($reason && $reason !== 'This action is unauthorized.' && $reason !== 'Forbidden')
    @section('detail', $reason)
@endif
