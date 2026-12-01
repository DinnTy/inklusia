@extends('errors.layout')

@section('code', '403')
@section('title', 'Akses ditolak')
@section('message')
{{ __($exception->getMessage() ?: 'Anda tidak memiliki izin untuk membuka halaman ini.') }}
@endsection
