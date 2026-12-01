# Panduan Pengujian Fitur INKLUSIA

## A. Pengujian otomatis (PHPUnit)

Cara tercepat: jalankan `setup-laragon.bat` (melakukan instalasi lalu `php artisan inklusia:check` dan `php artisan test`).

Pengujian memakai SQLite in-memory sehingga **tidak menyentuh** database `inklusia_db`.
Pastikan ekstensi `pdo_sqlite` aktif di PHP Laragon (Menu Laragon › PHP › Extensions › `pdo_sqlite`).

```bash
php artisan test
```

Cakupan pengujian (`tests/Feature`):

| File | Yang diuji |
|---|---|
| `PublicPagesTest` | Landing page memakai statistik aktual, peta hanya menampilkan sekolah terverifikasi, halaman statis |
| `AuthenticationTest` | Registrasi orang tua, guru menunggu aktivasi, larangan daftar sebagai admin, login/logout, hashing |
| `RoleAccessTest` | Guest diarahkan ke login, setiap role hanya membuka dashboard-nya (403 untuk lainnya), seluruh halaman admin tampil, akun ditangguhkan dikeluarkan |
| `SchoolApiTest` | Filter API sekolah, CRUD admin, error validasi JSON 422, 401/403, login token Sanctum |
| `ConsultationTest` | Pertukaran pesan + notifikasi, larangan konsultasi ke guru yang tidak ditugaskan, privasi percakapan (guru/orang tua lain & admin = 403) |
| `LearningMaterialTest` | Upload materi teks + PDF, akses file privat, larangan menugaskan siswa lain, visibilitas materi khusus, log akses siswa, penolakan tipe file |
| `ProgressAndPrivacyTest` | Catatan perkembangan, akses API progress, persetujuan preferensi & progress, penyimpanan preferensi aksesibilitas |
| `ParentChildTest` | Pembuatan EduProfile + akun siswa, persetujuan wajib, isolasi data antar orang tua, penghapusan berantai |
| `LocationAndScheduleTest` | Pencarian sekolah terdekat & radius (API + web), rumus Haversine, pengelompokan materi per kebutuhan belajar, `student_enrollments`, penetapan jadwal konsultasi oleh guru, validasi jadwal, usulan waktu oleh orang tua |

## B. Pengujian manual (skenario end-to-end)

Jalankan `php artisan migrate:fresh --seed` agar data demo tersedia. Kata sandi semua akun demo: `Password123!`

| Akun | Email |
|---|---|
| Admin | admin@inklusia.test |
| Guru 1 | guru@inklusia.test |
| Guru 2 | guru2@inklusia.test |
| Orang tua 1 (anak: Raka, Nadia) | orangtua@inklusia.test |
| Orang tua 2 (anak: Ayu) | orangtua2@inklusia.test |
| Siswa (Raka) | siswa@inklusia.test |

### 1. Landing page & peta (tanpa login)
1. Buka `/` → statistik (sekolah, kota, materi, guru) sesuai isi database.
2. Klik **Cari sekolah inklusif** → peta Leaflet menampilkan 5 penanda (sekolah Medan berstatus *pending* tidak tampil).
3. Uji filter: provinsi *Jawa Barat*, jenjang *SLB*, centang beberapa fasilitas → daftar & peta ikut berubah.
4. **Cari berdasarkan lokasi**: klik *Pilih titik di peta* lalu klik area Bandung (atau *Gunakan lokasi saya* bila membuka lewat `http://127.0.0.1:8000`) → daftar diurutkan dari sekolah terdekat beserta jaraknya; pilih radius 25 km untuk membatasi hasil.
5. Buka detail sekolah → fasilitas, layanan, kontak, koordinat, peta lokasi.

### 2. Autentikasi & role
1. Daftar sebagai **orang tua** → langsung masuk ke dashboard orang tua.
2. Daftar sebagai **guru** → muncul pesan menunggu aktivasi; login ditolak sampai admin mengaktifkan.
3. Login sebagai orang tua lalu ketik `/admin` atau `/teacher` di URL → halaman **403**.
4. Lupa kata sandi → tautan reset tercatat di `storage/logs/laravel.log` (mode `MAIL_MAILER=log`).

### 3. Admin
1. **Pengguna**: aktifkan akun guru yang baru mendaftar (status *Aktif*) → guru menerima notifikasi.
2. **Data sekolah**: tambah sekolah, klik peta untuk mengisi koordinat → status *menunggu verifikasi*.
3. Buka detail sekolah → **Verifikasi** dengan sumber (mis. "Dapodik") → sekolah tampil di peta publik; riwayat verifikasi tercatat.
4. **Penugasan guru–siswa**: tugaskan Guru 2 ke Nadia → Guru 2 kini melihat Nadia.
5. **Fasilitas/Layanan/Kategori/Kebutuhan dukungan**: tambah, ubah, hapus.
6. **Materi**: buat materi publik, sembunyikan/terbitkan.
7. **Konten landing**: ubah judul hero → cek `/`.
8. **Laporan aktivitas**: filter per modul & tanggal.
9. Dashboard: grafik 30 hari dan statistik berubah sesuai aktivitas.

### 4. Guru (guru@inklusia.test)
1. **Siswa saya** → Raka: preferensi terlihat (diizinkan), Nadia: preferensi terkunci (tidak diizinkan).
2. **Buat materi**: isi teks + unggah PDF/gambar (wajib alt text)/audio/video atau tautan YouTube + caption `.vtt` → bagikan ke Raka.
3. **Aktivitas baru** → kirim ke Raka → siswa & orang tua menerima notifikasi.
4. **Pengumpulan** → tinjau jawaban, beri skor & umpan balik.
5. Detail siswa → **Catatan perkembangan** → grafik bertambah.
6. **Konsultasi** → balas pesan orang tua, **tetapkan jadwal** (tanggal, cara pertemuan, tempat/tautan), lihat menu **Jadwal konsultasi**.

### 5. Orang tua (orangtua@inklusia.test)
1. **EduProfile** → tambah anak, pilih kebutuhan dukungan, atur persetujuan, buat akun login anak.
2. Ubah izin *bagikan preferensi ke guru* → cek perubahan di akun guru.
3. **Perkembangan** anak → grafik, catatan guru, status tugas, riwayat akses materi.
4. **Konsultasi** → ajukan ke guru yang ditugaskan (daftar guru otomatis menyesuaikan anak yang dipilih); lihat jadwal yang ditetapkan guru dan **usulkan waktu lain**.
5. **Materi** → klik kelompok kebutuhan belajar (mis. *Dukungan visual*) untuk melihat materi yang sesuai; tanda ★ menandai kebutuhan yang ada di EduProfile anak.
6. Coba buka profil anak milik orang tua lain dengan mengganti ID di URL → **403**.

### 6. Siswa (siswa@inklusia.test)
1. Dashboard menampilkan format favorit (Gambar) dan tugas yang perlu dikerjakan.
2. Buka materi → tab format; tombol **Dengarkan teks** membacakan materi (Web Speech API).
3. Kerjakan aktivitas → kirim jawaban teks/file → status *Menunggu tinjauan*.
4. **Perkembanganku** → grafik dan catatan yang diizinkan.
5. **Riwayat** → materi yang dibuka & tugas yang dikirim.

### 7. Aksesibilitas
1. Tekan `Tab` dari awal halaman → tautan **Lewati ke konten utama** muncul; fokus terlihat jelas di semua elemen.
2. Tombol ♿ kanan bawah → ubah ukuran teks, kontras tinggi, jarak teks, font mudah dibaca, garis bawah tautan, kurangi animasi.
3. Login → atur preferensi → keluar → login dari browser lain → preferensi tetap diterapkan (tersimpan di akun).
4. Uji dengan pembaca layar (NVDA/VoiceOver): landmark, heading, label form, pesan error (`role="alert"`), tabel alternatif grafik.

### 8. API (Postman)
Impor `docs/INKLUSIA.postman_collection.json`, atur variabel `base_url`, jalankan **Login admin**, lalu uji folder *Schools*, *Materials*, *Progress*, *Consultations*. Lihat [`API.md`](API.md).


## Uji manual fitur adaptive learning (Desember 2026)

Login dengan akun demo (kata sandi `Password123!`):

1. **Siswa** `siswa@inklusia.test` — Beranda menampilkan *Untukku hari ini* beserta alasan. Buka *Gaya belajarku*, ubah urutan format, simpan → rekomendasi berubah.
2. Buka *Mengenal Bilangan 1 sampai 20* → mode *Langkah demi langkah* (tombol Berikutnya/Sebelumnya), *Bahasa sederhana*, lalu *Tandai selesai* (+poin, lencana "Langkah Pertama").
3. *Latihan* → *Latihan: Membilang Benda (contoh)*: jawab salah dulu (muncul petunjuk & kesempatan kedua), urutkan angka dengan tombol ↑/↓ saja (tanpa mouse), cocokkan dengan dropdown, tekan *Tanya Inko* dan tanya "apa jawabannya?" → Inko memberi petunjuk, bukan jawaban. Selesai → skor, penguasaan kompetensi, lencana.
4. *Flashcard: Istilah Siklus Air* → balik kartu dengan Spasi/Enter.
5. Panel ♿ → aktifkan *Mode ramah disleksia*, *Penggaris baca*, ubah *Kecepatan suara*, tekan *Coba suara*.
6. **Orang tua** `orangtua@inklusia.test` → EduProfile Raka → Perkembangan: kompetensi, durasi, saran di rumah, target. Tekan *Laporan perkembangan* → *Cetak / simpan PDF*.
7. **Guru** `guru@inklusia.test` → *Latihan interaktif* → buat kuis, tambah soal tiap jenis; *Kompetensi*; *Siswa saya* → Raka: catatan perkembangan dengan kompetensi + saran di rumah; lihat *Hasil siswa* per soal.
8. **Privasi:** ganti ID siswa/percobaan di URL dengan milik orang lain → 403.

## Uji manual tambahan (audit 30 November 2026)

Siapkan data contoh: `php artisan db:seed --class=DemoSeeder`.

1. **Siswa** → *Jalur belajarku*: setiap kompetensi menampilkan *Langkah berikutnya*. Selesaikan materi/latihan, lalu buka lagi; langkah bergeser.
2. Coba tekan *Lihat hasilku* sebelum semua soal dijawab (buka `/student/attempts/{id}` lalu kirim form selesai) → diarahkan kembali ke soal.
3. Tekan *Tandai selesai* berkali-kali → poin mengulang hanya bertambah sekali per hari.
4. *Ringkasan hari ini* setelah belajar: materi, latihan, kompetensi, dan rekomendasi berikutnya.
5. *Tanya Inko*: "Beri contoh" lalu "Contoh lain dong" (tidak mengulang); "Apa fungsi obat nyamuk bakar?" (dijawab, bukan ditolak); "Apakah aku disleksia?" (ditolak dengan sopan).
6. **Guru** → *Analisis kompetensi*: kompetensi dengan satu bukti tampil sebagai "Bukti belum cukup".
7. **Orang tua** → dashboard → *Laporan* (tanpa memilih periode) → terbuka dengan periode 30 hari.
8. `php artisan inklusia:db-check` → laporan status migration tanpa mengubah apa pun.
