@extends('errors.layout')

@section('title', 'Kesalahan Server')

@section('code', '500')

@section('message', 'Terjadi kesalahan pada server')

@section('description')
    Maaf, terjadi masalah yang tidak terduga pada server kami.
    Tim kami akan berusaha memperbaikinya.
    Silakan coba kembali beberapa saat lagi.
@endsection
