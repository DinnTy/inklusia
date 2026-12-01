{{--
    Gambar karakter sesuai role (tampilan saja).
    admin → admin.webp · teacher → guru.webp · parent → keluarga.webp · student → anak-sd.webp
    Pemakaian: <x-role-photo :role="auth()->user()->role->slug" class="..." />
--}}
@props(['role' => null, 'alt' => ''])

@php
    $ikPhotos = ['admin' => 'admin', 'teacher' => 'guru', 'parent' => 'keluarga', 'student' => 'anak-sd'];
    $ikFile = $ikPhotos[$role] ?? null;
@endphp

@if ($ikFile)
    <img src="{{ asset('assets/inklusia/img/' . $ikFile . '.webp') }}" alt="{{ $alt }}" decoding="async" {{ $attributes }}>
@endif
