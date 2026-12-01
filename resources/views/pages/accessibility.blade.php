@extends('layouts.guest')

@section('title', 'Pernyataan Aksesibilitas')

@section('content')
<div class="container py-5" style="max-width: 860px">
    <h1 class="mb-3">Pernyataan Aksesibilitas</h1>
    <p class="lead">INKLUSIA dirancang agar dapat digunakan oleh sebanyak mungkin orang, termasuk pengguna dengan beragam kebutuhan.</p>

    <h2 class="h4 mt-4">Fitur yang tersedia</h2>
    <ul>
        <li>Pengaturan ukuran teks (100%–150%), kontras tinggi, jarak teks, font mudah dibaca, mode ramah disleksia, penggaris baca, dan kecepatan suara melalui tombol <i class="bi bi-universal-access" aria-hidden="true"></i> di pojok kanan bawah.</li>
        <li>Preferensi tersimpan otomatis di akun bagi pengguna yang masuk, dan di perangkat bagi tamu.</li>
        <li>Navigasi keyboard penuh dengan indikator fokus yang jelas serta tautan "Lewati ke konten utama".</li>
        <li>Struktur heading berurutan, landmark (header, nav, main, footer), dan label pada setiap isian formulir.</li>
        <li>Teks alternatif wajib untuk gambar materi, dukungan caption (WebVTT) untuk video, dan transkrip untuk audio/video.</li>
        <li>Fitur "Dengarkan" untuk membacakan materi, versi bahasa sederhana, soal latihan, flashcard, dan jawaban asisten Inko menggunakan suara bawaan browser.</li>
        <li>Fitur "Bicara" (speech-to-text) untuk mengetik dengan suara pada browser yang mendukung.</li>
        <li>Latihan interaktif dapat dikerjakan sepenuhnya dengan keyboard: mencocokkan memakai daftar pilihan, mengurutkan memakai tombol naik/turun (selain geser), dan flashcard dibalik dengan Spasi/Enter.</li>
        <li>Materi dapat dibaca dalam versi bahasa sederhana atau langkah demi langkah, serta dalam beberapa format alternatif.</li>
        <li>Grafik dilengkapi tabel data alternatif untuk pembaca layar.</li>
    </ul>

    <h2 class="h4 mt-4">Standar acuan</h2>
    <p>Kami mengacu pada Web Content Accessibility Guidelines (WCAG) 2.1 tingkat AA. Jika Anda menemukan hambatan, mohon sampaikan kepada admin sekolah atau admin INKLUSIA agar dapat kami perbaiki.</p>
</div>
@endsection
