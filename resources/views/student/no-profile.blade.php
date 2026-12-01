@extends('layouts.app')

@section('title', 'Profil Belum Terhubung')

@section('content')
<x-empty-state icon="bi-person-exclamation" title="Profil siswa belum terhubung"
    message="Akun ini belum terhubung dengan EduProfile. Minta orang tua/wali membuatkan akun dari halaman EduProfile." />
@endsection
