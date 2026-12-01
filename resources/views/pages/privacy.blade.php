@extends('layouts.guest')

@section('title', 'Privasi & Penggunaan Data')

@section('content')
<div class="container py-5" style="max-width: 860px">
    <h1 class="mb-3">Privasi & Penggunaan Data</h1>
    <p class="lead">Data anak adalah amanah. INKLUSIA hanya mengumpulkan data yang diperlukan untuk mendukung pembelajaran.</p>

    <h2 class="h4 mt-4">Prinsip kami</h2>
    <ul>
        <li><strong>Tanpa diagnosis.</strong> INKLUSIA tidak mendiagnosis kondisi medis dan tidak memberi label kepada siswa. Kami tidak meminta data medis.</li>
        <li><strong>Berbasis preferensi.</strong> Informasi kebutuhan dukungan belajar diisi oleh orang tua dalam bentuk preferensi, bukan kategori diagnosis.</li>
        <li><strong>Persetujuan orang tua.</strong> Preferensi belajar hanya terlihat oleh guru yang ditugaskan <em>dan</em> setelah orang tua mengizinkannya. Izin dapat dicabut kapan saja dari halaman EduProfile.</li>
        <li><strong>Percakapan privat.</strong> Konsultasi hanya dapat dibaca oleh orang tua dan guru yang memiliki hubungan penugasan sah. Admin tidak memiliki akses ke isi percakapan.</li>
        <li><strong>Tanpa peringkat.</strong> Perkembangan siswa hanya dibandingkan dengan capaian dirinya sendiri.</li>
        <li><strong>Hak hapus.</strong> Orang tua dapat menghapus profil anak beserta seluruh data terkait.</li>
    </ul>

    <h2 class="h4 mt-4">Keamanan</h2>
    <p>Kata sandi disimpan dengan hashing, file materi disimpan di penyimpanan privat dan hanya dapat diunduh oleh pengguna yang berhak, serta seluruh formulir dilindungi CSRF.</p>
</div>
@endsection
