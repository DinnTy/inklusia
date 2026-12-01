<?php

namespace Database\Seeders;

use App\Models\LearningCategory;
use App\Models\LearningFormat;
use App\Models\LearningMaterial;
use App\Models\MaterialFormat;
use Illuminate\Database\Seeder;

class InclusiveMaterialSeeder extends Seeder
{
    public function run(): void
    {
        $categories = LearningCategory::pluck('id', 'slug');

        $materials = [
            [
                'slug' => 'paud-mengenal-dunia-sekitar',
                'title' => 'Petualangan Mengenal Dunia Sekitar',
                'subject' => 'Tematik',
                'education_level' => 'paud',
                'category' => 'literasi',
                'description' => 'Belajar mengenal huruf, angka, warna, bentuk, dan benda di sekitar melalui kegiatan sederhana.',
                'difficulty_level' => 1,
                'estimated_minutes' => 20,
                'content' => <<<'TEXT'
PETUALANGAN MENGENAL DUNIA SEKITAR

Tujuan belajar:
Anak mengenali warna, bentuk, angka sederhana, dan beberapa huruf melalui benda yang ada di sekitarnya.

1. MENGENAL WARNA
Warna adalah sesuatu yang dapat kita lihat pada benda.
Contoh:
- Daun biasanya berwarna hijau.
- Pisang matang biasanya berwarna kuning.
- Langit cerah terlihat biru.

Aktivitas:
Cari satu benda berwarna merah, satu benda berwarna kuning, dan satu benda berwarna hijau.

2. MENGENAL BENTUK
Ada berbagai bentuk di sekitar kita.
- Lingkaran: roda dan jam.
- Persegi: ubin.
- Segitiga: beberapa rambu lalu lintas.

Aktivitas:
Amati benda di rumah dan sebutkan bentuknya.

3. MENGENAL ANGKA
Angka digunakan untuk menghitung.
Contoh:
1 bola, 2 sepatu, 3 pensil.

Aktivitas:
Hitung tiga benda yang ada di dekatmu.

4. MENGENAL HURUF
Huruf digunakan untuk membentuk kata.
Contoh:
A untuk ayam.
B untuk bola.
I untuk ikan.

Aktivitas:
Pilih satu benda, lalu dengarkan bunyi huruf awal namanya.

5. KEGIATAN PENUTUP
Ceritakan satu benda yang kamu temukan hari ini.
Kamu boleh menjawab dengan berbicara, menunjuk gambar, atau menggunakan kartu.

TEXT,
                'simplified_content' => <<<'TEXT'
AYO BELAJAR!

- Cari benda berwarna merah, kuning, dan hijau.
- Cari benda berbentuk lingkaran.
- Hitung tiga mainan.
- Kenali huruf awal nama benda.
- Ceritakan atau tunjukkan benda favoritmu.

Belajar boleh dilakukan perlahan dan dengan bantuan orang dewasa.
TEXT,
                'steps' => [
                    'Amati benda di sekitarmu.',
                    'Pilih benda berdasarkan warnanya.',
                    'Kenali bentuk benda.',
                    'Hitung beberapa benda.',
                    'Sebutkan atau tunjukkan huruf awalnya.',
                    'Ceritakan hasil pengamatanmu.'
                ],
            ],
            [
                'slug' => 'sd-petualangan-numerasi-literasi',
                'title' => 'Petualangan Numerasi dan Literasi',
                'subject' => 'Matematika dan Bahasa Indonesia',
                'education_level' => 'sd',
                'category' => 'numerasi',
                'description' => 'Belajar operasi hitung dasar dan memahami informasi dari bacaan sederhana.',
                'difficulty_level' => 1,
                'estimated_minutes' => 30,
                'content' => <<<'TEXT'
PETUALANGAN NUMERASI DAN LITERASI

A. BELAJAR PENJUMLAHAN

Penjumlahan adalah kegiatan menggabungkan dua kelompok benda atau lebih.

Contoh:
Rani mempunyai 5 pensil. Ia mendapat 3 pensil lagi.

5 + 3 = 8

Jadi, Rani mempunyai 8 pensil.

B. BELAJAR PENGURANGAN

Pengurangan adalah mengambil sebagian dari jumlah benda.

Contoh:
Ada 9 apel. Sebanyak 4 apel dimakan.

9 - 4 = 5

Sisa apel adalah 5.

C. MEMBACA DAN MEMAHAMI TEKS

Bacalah cerita berikut.

KEBUN SEKOLAH

Setiap Jumat, siswa kelas empat merawat kebun sekolah.
Mereka menyiram tanaman, membersihkan daun kering, dan mengamati pertumbuhan sayuran.
Di kebun terdapat bayam, tomat, dan cabai.
Mereka belajar bahwa tanaman membutuhkan air, cahaya matahari, dan tanah yang baik.

D. MEMAHAMI BACAAN

Informasi penting dari cerita:
- Kegiatan dilakukan setiap Jumat.
- Siswa merawat kebun sekolah.
- Tanaman membutuhkan air dan cahaya matahari.

E. LATIHAN

1. Hitung 7 + 6.
2. Hitung 15 - 8.
3. Kapan siswa merawat kebun?
4. Sebutkan dua tanaman di kebun.
5. Apa yang dibutuhkan tanaman untuk tumbuh?

F. REFLEKSI

Sebutkan satu hal baru yang kamu pelajari hari ini.
TEXT,
                'simplified_content' => <<<'TEXT'
BELAJAR HITUNG DAN MEMBACA

Penjumlahan:
5 + 3 = 8

Pengurangan:
9 - 4 = 5

Cerita:
Siswa merawat kebun setiap Jumat.
Mereka menyiram tanaman dan membersihkan kebun.
Tanaman membutuhkan air dan cahaya matahari.

Latihan:
1. Berapa 4 + 3?
2. Berapa 10 - 5?
3. Apa yang dilakukan siswa di kebun?
TEXT,
                'steps' => [
                    'Siapkan pensil dan kertas.',
                    'Baca contoh penjumlahan.',
                    'Coba hitung menggunakan benda nyata.',
                    'Baca cerita kebun sekolah.',
                    'Temukan informasi penting.',
                    'Jawab latihan dengan cara yang nyaman.'
                ],
            ],
            [
                'slug' => 'smp-memahami-aljabar-dan-informasi',
                'title' => 'Memahami Aljabar dan Informasi',
                'subject' => 'Matematika dan Bahasa Indonesia',
                'education_level' => 'smp',
                'category' => 'numerasi',
                'description' => 'Memahami variabel, bentuk aljabar, dan cara menemukan gagasan utama teks informatif.',
                'difficulty_level' => 2,
                'estimated_minutes' => 35,
                'content' => <<<'TEXT'
MEMAHAMI ALJABAR DAN INFORMASI

A. APA ITU ALJABAR?

Aljabar adalah bagian matematika yang menggunakan huruf untuk mewakili bilangan.

Contoh:
x + 3 = 8

Untuk mengetahui x, kurangi kedua sisi dengan 3.

x = 8 - 3
x = 5

Jadi, nilai x adalah 5.

B. BENTUK ALJABAR

Contoh:
2x + 4

Keterangan:
- x adalah variabel.
- 2 adalah koefisien.
- 4 adalah konstanta.

Jika x = 3:
2(3) + 4 = 10.

C. MEMAHAMI TEKS INFORMATIF

Bacalah teks berikut.

PENTINGNYA AIR BERSIH

Air bersih dibutuhkan manusia untuk minum, memasak, mandi, dan membersihkan lingkungan.
Ketersediaan air bersih perlu dijaga.
Salah satu caranya adalah menggunakan air secukupnya dan tidak membuang sampah ke sungai.

D. GAGASAN UTAMA

Gagasan utama adalah inti pembahasan dalam sebuah paragraf.

Gagasan utama teks di atas:
Air bersih penting bagi kehidupan dan harus dijaga.

E. LATIHAN

1. Tentukan nilai x dari x + 7 = 15.
2. Jika x = 4, hitung 3x + 2.
3. Apa gagasan utama teks?
4. Sebutkan dua cara menjaga air bersih.
5. Mengapa air bersih penting?

F. REFLEKSI

Tuliskan satu contoh penggunaan matematika dalam kehidupan sehari-hari.
TEXT,
                'simplified_content' => <<<'TEXT'
BELAJAR ALJABAR

Huruf x dapat mewakili sebuah angka.

Contoh:
x + 3 = 8

Maka:
x = 8 - 3
x = 5

MEMAHAMI BACAAN

Air bersih digunakan untuk minum, memasak, dan mandi.
Kita harus menghemat air dan menjaga sungai.

Latihan:
1. x + 4 = 10. Berapa x?
2. Mengapa kita perlu menghemat air?
TEXT,
                'steps' => [
                    'Pahami arti variabel.',
                    'Pelajari contoh persamaan sederhana.',
                    'Kerjakan persamaan secara bertahap.',
                    'Baca teks tentang air bersih.',
                    'Tandai kalimat utama.',
                    'Jawab latihan dan refleksi.'
                ],
            ],
            [
                'slug' => 'sma-memahami-fungsi-dan-literasi-ilmiah',
                'title' => 'Fungsi Matematika dan Literasi Ilmiah',
                'subject' => 'Matematika dan Sains',
                'education_level' => 'sma',
                'category' => 'sains',
                'description' => 'Mempelajari konsep fungsi linear serta mengembangkan kemampuan membaca informasi ilmiah.',
                'difficulty_level' => 2,
                'estimated_minutes' => 40,
                'content' => <<<'TEXT'
FUNGSI MATEMATIKA DAN LITERASI ILMIAH

A. PENGERTIAN FUNGSI

Fungsi adalah hubungan yang memasangkan setiap anggota suatu himpunan input dengan tepat satu output.

Contoh fungsi:
f(x) = 2x + 3

Jika x = 1:
f(1) = 2(1) + 3 = 5

Jika x = 4:
f(4) = 2(4) + 3 = 11

B. TABEL FUNGSI

x       f(x)
1       5
2       7
3       9
4       11

C. MEMBACA INFORMASI ILMIAH

Perubahan lingkungan dapat memengaruhi kehidupan makhluk hidup.
Suhu, curah hujan, ketersediaan air, dan kondisi habitat merupakan faktor yang dapat memengaruhi ekosistem.

Pengamatan ilmiah dilakukan dengan mengumpulkan data, mencatat hasil, dan membuat kesimpulan berdasarkan bukti.

D. CARA MEMBUAT KESIMPULAN

1. Tentukan hal yang diamati.
2. Kumpulkan data.
3. Bandingkan hasil pengamatan.
4. Cari pola atau hubungan.
5. Buat kesimpulan berdasarkan data.

E. LATIHAN

1. Jika f(x) = 3x + 2, tentukan f(4).
2. Tentukan f(0) dari f(x) = 5x - 1.
3. Apa yang dimaksud pengamatan ilmiah?
4. Sebutkan tiga faktor yang memengaruhi ekosistem.
5. Mengapa kesimpulan harus didasarkan pada bukti?

F. REFLEKSI

Tuliskan contoh data yang dapat dikumpulkan untuk mengamati lingkungan sekolah.
TEXT,
                'simplified_content' => <<<'TEXT'
FUNGSI MATEMATIKA

Contoh:
f(x) = 2x + 3

Jika x = 2:
f(2) = 2(2) + 3
f(2) = 7

LITERASI ILMIAH

Ilmu pengetahuan menggunakan pengamatan dan bukti.

Langkah pengamatan:
- Amati suatu kejadian.
- Catat hasilnya.
- Bandingkan data.
- Buat kesimpulan.

Latihan:
1. Jika f(x) = 2x + 1, berapa f(3)?
2. Mengapa kita perlu mencatat hasil pengamatan?
TEXT,
                'steps' => [
                    'Pahami pengertian fungsi.',
                    'Pelajari rumus fungsi linear.',
                    'Hitung nilai fungsi dari beberapa input.',
                    'Baca teks literasi ilmiah.',
                    'Pelajari tahapan pengamatan.',
                    'Kerjakan latihan dan refleksi.'
                ],
            ],
            [
                'slug' => 'smk-kewirausahaan-dan-keuangan-dasar',
                'title' => 'Kewirausahaan dan Keuangan Dasar',
                'subject' => 'Kewirausahaan',
                'education_level' => 'smk',
                'category' => 'keterampilan-hidup',
                'description' => 'Mengenal perencanaan usaha sederhana, modal, biaya produksi, harga jual, dan pencatatan keuangan.',
                'difficulty_level' => 2,
                'estimated_minutes' => 45,
                'content' => <<<'TEXT'
KEWIRAUSAHAAN DAN KEUANGAN DASAR

A. APA ITU KEWIRAUSAHAAN?

Kewirausahaan adalah kegiatan merencanakan dan menjalankan usaha untuk menghasilkan barang atau jasa yang bermanfaat.

Contoh usaha:
- Makanan ringan.
- Kerajinan tangan.
- Jasa desain.
- Jasa perbaikan perangkat.

B. MENGENAL MODAL DAN BIAYA

Modal adalah sumber daya awal yang digunakan untuk menjalankan usaha.

Contoh:
Seseorang membuat 20 bungkus makanan ringan.

Biaya bahan: Rp60.000
Biaya kemasan: Rp20.000
Total biaya: Rp80.000

C. MENGHITUNG HARGA POKOK

Harga pokok per bungkus:
Rp80.000 : 20 = Rp4.000

Jika harga jual satu bungkus Rp6.000:
Keuntungan per bungkus:
Rp6.000 - Rp4.000 = Rp2.000

D. PENCATATAN KEUANGAN

Catat setiap:
- Pemasukan.
- Pengeluaran.
- Jumlah barang terjual.
- Sisa persediaan.

Pencatatan membantu pemilik usaha mengetahui kondisi keuangan.

E. LATIHAN

1. Total biaya produksi Rp100.000 untuk 25 produk. Berapa biaya per produk?
2. Jika harga jual Rp7.000 dan biaya per produk Rp4.000, berapa keuntungan per produk?
3. Mengapa pemasukan dan pengeluaran harus dicatat?
4. Sebutkan satu ide usaha yang sesuai dengan lingkunganmu.

F. REFLEKSI

Tuliskan satu keterampilan yang ingin kamu kembangkan untuk bekerja atau berwirausaha.
TEXT,
                'simplified_content' => <<<'TEXT'
BELAJAR USAHA SEDERHANA

Contoh:
Biaya membuat 20 makanan ringan adalah Rp80.000.

Biaya satu bungkus:
Rp80.000 : 20 = Rp4.000.

Jika dijual Rp6.000:
Keuntungan = Rp2.000 per bungkus.

Ingat:
Catat uang masuk dan uang keluar.

Latihan:
1. Biaya Rp50.000 untuk 10 produk. Berapa biaya satu produk?
2. Mengapa kita perlu mencatat uang?
TEXT,
                'steps' => [
                    'Pilih contoh produk atau jasa.',
                    'Identifikasi kebutuhan modal.',
                    'Hitung seluruh biaya produksi.',
                    'Hitung biaya untuk satu produk.',
                    'Tentukan contoh harga jual.',
                    'Hitung keuntungan dan buat catatan sederhana.'
                ],
            ],
            [
                'slug' => 'slb-komunikasi-numerasi-dan-kemandirian',
                'title' => 'Belajar Berkomunikasi dan Mandiri',
                'subject' => 'Keterampilan Fungsional',
                'education_level' => 'slb',
                'category' => 'keterampilan-hidup',
                'description' => 'Kegiatan fungsional untuk melatih komunikasi, pengenalan angka, pilihan, dan rutinitas sehari-hari.',
                'difficulty_level' => 1,
                'estimated_minutes' => 25,
                'content' => <<<'TEXT'
BELAJAR BERKOMUNIKASI DAN MANDIRI

Catatan:
Materi ini merupakan contoh aktivitas fungsional. Guru dan keluarga perlu menyesuaikan cara penyajian, alat bantu, tingkat dukungan, serta tujuan dengan kebutuhan dan kemampuan komunikasi masing-masing peserta didik.

A. MENGENALI KEBUTUHAN

Setiap orang memiliki kebutuhan.
Kita dapat menyampaikan kebutuhan melalui:
- Ucapan.
- Tulisan.
- Gambar atau kartu komunikasi.
- Gerakan atau isyarat.
- Perangkat komunikasi bantu.

Contoh pesan:
"Saya ingin minum."
"Saya perlu istirahat."
"Tolong bantu saya."

B. MEMBUAT PILIHAN

Perhatikan dua pilihan:
- Air putih.
- Susu.

Pilih yang kamu inginkan dengan cara komunikasi yang nyaman.

Belajar menyampaikan pilihan membantu orang lain memahami kebutuhan kita.

C. NUMERASI SEHARI-HARI

Angka digunakan dalam aktivitas sehari-hari.

Contoh:
- Menghitung 3 buah jeruk.
- Mengenali nomor rumah.
- Membaca angka pada jam.
- Menghitung jumlah alat tulis.

D. URUTAN KEGIATAN

Contoh rutinitas menyiapkan perlengkapan sekolah:

1. Periksa jadwal.
2. Siapkan buku.
3. Siapkan alat tulis.
4. Masukkan perlengkapan ke tas.
5. Periksa kembali.

Urutan dapat disajikan menggunakan foto, gambar, tulisan, atau demonstrasi.

E. LATIHAN

1. Pilih cara yang nyaman untuk menyampaikan kebutuhan.
2. Hitung empat benda yang tersedia.
3. Susun tiga kegiatan sesuai urutannya.
4. Praktikkan meminta bantuan ketika diperlukan.

F. REFLEKSI

Kegiatan apa yang ingin kamu coba lakukan dengan lebih mandiri?
TEXT,
                'simplified_content' => <<<'TEXT'
AKU BISA BELAJAR

1. Sampaikan kebutuhan dengan cara yang nyaman.
2. Pilih benda yang kamu inginkan.
3. Hitung beberapa benda.
4. Siapkan perlengkapan sekolah.
5. Minta bantuan jika diperlukan.

Kamu boleh menggunakan gambar, tulisan, isyarat, ucapan, atau alat komunikasi bantu.

Setiap orang dapat belajar dengan cara yang berbeda.
TEXT,
                'steps' => [
                    'Guru atau pendamping memperkenalkan pilihan kegiatan.',
                    'Peserta didik memilih menggunakan cara komunikasi yang nyaman.',
                    'Latih pengenalan angka menggunakan benda nyata.',
                    'Susun urutan kegiatan dengan gambar atau benda.',
                    'Praktikkan kegiatan dengan dukungan yang diperlukan.',
                    'Berikan waktu untuk mencoba dan mengulang.'
                ],
            ],
            [
                'slug' => 'umum-literasi-digital-aman',
                'title' => 'Menjadi Pengguna Digital yang Aman',
                'subject' => 'Literasi Digital',
                'education_level' => 'umum',
                'category' => 'literasi',
                'description' => 'Mengenali informasi digital, menjaga privasi, dan menggunakan teknologi secara bertanggung jawab.',
                'difficulty_level' => 1,
                'estimated_minutes' => 30,
                'content' => <<<'TEXT'
MENJADI PENGGUNA DIGITAL YANG AMAN

A. APA ITU LITERASI DIGITAL?

Literasi digital adalah kemampuan menggunakan teknologi untuk mencari, memahami, membuat, dan membagikan informasi secara bertanggung jawab.

B. MENGENALI INFORMASI

Tidak semua informasi di internet benar.

Sebelum mempercayai informasi:
1. Periksa siapa yang menerbitkan.
2. Perhatikan tanggal publikasi.
3. Bandingkan dengan sumber tepercaya.
4. Periksa apakah judul sesuai dengan isi.

C. MENJAGA PRIVASI

Data pribadi adalah informasi yang dapat berkaitan dengan identitas seseorang.

Contohnya:
- Kata sandi.
- Alamat rumah.
- Nomor telepon.
- Informasi akun pribadi.

Jangan membagikan informasi pribadi kepada orang yang tidak dikenal.

D. BERKOMUNIKASI DENGAN SOPAN

Saat menggunakan internet:
- Gunakan bahasa yang baik.
- Hargai perbedaan pendapat.
- Jangan menyebarkan informasi yang belum diperiksa.
- Laporkan konten yang mengganggu kepada orang dewasa atau pihak yang tepat.

E. LATIHAN

1. Mengapa informasi internet perlu diperiksa?
2. Sebutkan tiga contoh data pribadi.
3. Apa yang sebaiknya dilakukan sebelum membagikan berita?
4. Bagaimana cara berkomunikasi dengan sopan di internet?

F. REFLEKSI

Tuliskan satu kebiasaan digital aman yang akan kamu terapkan.
TEXT,
                'simplified_content' => <<<'TEXT'
INTERNET YANG AMAN

Ingat empat hal:
- Periksa kebenaran informasi.
- Jaga data pribadi.
- Gunakan kata-kata yang sopan.
- Minta bantuan orang dewasa jika menemukan hal yang membuat tidak nyaman.

Latihan:
1. Sebutkan satu data pribadi.
2. Mengapa kita tidak boleh membagikan kata sandi?
TEXT,
                'steps' => [
                    'Kenali contoh penggunaan internet.',
                    'Pelajari ciri informasi yang perlu diperiksa.',
                    'Kenali informasi pribadi.',
                    'Pelajari cara berkomunikasi dengan sopan.',
                    'Kerjakan latihan.',
                    'Pilih satu kebiasaan digital aman.'
                ],
            ],
        ];

        $textFormatId = LearningFormat::idFor('text');

        foreach ($materials as $item) {
            $categoryId = $categories[$item['category']] ?? null;

            $material = LearningMaterial::updateOrCreate(
                ['slug' => $item['slug']],
                [
                    'author_id' => null,
                    'learning_category_id' => $categoryId,
                    'title' => $item['title'],
                    'subject' => $item['subject'],
                    'education_level' => $item['education_level'],
                    'description' => $item['description'],
                    'content' => $item['content'],
                    'simplified_content' => $item['simplified_content'],
                    'steps' => $item['steps'],
                    'difficulty_level' => $item['difficulty_level'],
                    'estimated_minutes' => $item['estimated_minutes'],
                    'visibility' => 'public',
                    'is_published' => true,
                    'published_at' => now(),
                ]
            );

            MaterialFormat::updateOrCreate(
                [
                    'learning_material_id' => $material->id,
                    'learning_format_id' => $textFormatId,
                ],
                [
                    'original_name' => $item['title'] . '.txt',
                    'mime_type' => 'text/plain',
                    'alt_text' => 'Materi teks: ' . $item['title'],
                ]
            );
        }

        $this->command?->info(
            count($materials) . ' materi inklusif berhasil ditambahkan atau diperbarui.'
        );
    }
}
