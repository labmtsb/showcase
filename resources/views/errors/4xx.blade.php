@extends('errors.layout')

@section('title', 'Layanan Tidak Tersedia')

@section('code', '503')

@section('message', 'Layanan sedang tidak tersedia')

@section('description')
    Server sedang dalam pemeliharaan atau mengalami
    peningkatan beban. Silakan kunjungi kembali
    beberapa saat lagi.
@endsection
