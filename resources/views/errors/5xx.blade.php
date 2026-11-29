@extends('errors.layout')

@php
    $status = $exception->getStatusCode();
@endphp

@section('title', 'Kesalahan Server')

@section('code', $status)

@section('message', 'Terjadi kesalahan pada server')

@section('description')
    Server mengalami masalah ketika memproses permintaan Anda.
    Silakan coba kembali beberapa saat lagi.
    Jika masalah terus terjadi, silakan hubungi administrator.
@endsection
