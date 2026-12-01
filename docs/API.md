# Dokumentasi REST API INKLUSIA (Laravel 10 + Sanctum 3)

Base URL lokal: `http://inklusia.test/api` (Laragon) atau `http://127.0.0.1:8000/api` (`php artisan serve`).

- Semua respons berformat **JSON** (header `Accept: application/json` dipaksa oleh middleware `ForceJsonResponse`).
- Autentikasi: **Bearer token Laravel Sanctum** dari `POST /api/login`, atau cookie sesi bila dipanggil dari halaman INKLUSIA sendiri.
- Batas laju: 60 permintaan/menit per pengguna/IP; `POST /api/login` 6 kali/menit.
- Koleksi Postman siap impor: `docs/INKLUSIA.postman_collection.json`.

## Kode status

| Kode | Arti |
|---|---|
| 200 / 201 | Berhasil / data dibuat |
| 401 | Belum login atau token tidak valid |
| 403 | Login, tetapi tidak berhak (role / kepemilikan data) |
| 404 | Data tidak ditemukan |
| 422 | Validasi gagal. Format: `{"message": "...", "errors": {"field": ["pesan"]}}` |
| 429 | Terlalu banyak permintaan |

---

## Autentikasi

### POST `/api/login`
| Parameter | Tipe | Validasi |
|---|---|---|
| email | string | wajib, email |
| password | string | wajib |
| device_name | string | opsional, maks 100 |

```json
{
  "message": "Login berhasil.",
  "token_type": "Bearer",
  "access_token": "1|inkl_xxxxxxxxxxxxxxxx",
  "expires_at": "2026-11-27T10:00:00+07:00",
  "user": { "id": 2, "name": "Sari Wulandari, S.Pd.", "email": "guru@inklusia.test", "role": "teacher", "role_name": "Guru", "status": "active" }
}
```
Akun berstatus `pending`/`suspended` → **403**.

### GET `/api/user` 🔒 — profil pengguna token.
### POST `/api/logout` 🔒 — mencabut token yang sedang dipakai.

---

## Sekolah (dihapus)

Endpoint `/api/schools` dihapus bersama fitur peta sekolah (Desember 2026). Data sekolah kini hanya dikelola admin
melalui menu web *Daftar sekolah* sebagai afiliasi guru & siswa. Lihat `docs/REDESIGN.md`.

---

## Materi (Smart Learning)

### GET `/api/materials` 🔒
Mengembalikan materi yang boleh diakses: admin (semua), guru (miliknya + publik), orang tua/siswa (publik + materi khusus yang ditugaskan ke anak/dirinya).
Query: `q`, `subject`, `level`, `category`, `need` (ID kebutuhan belajar — pengelompokan materi), `format` (`text|pdf|image|audio|video`), `per_page`.
Setiap materi memuat `learning_needs: [{id, name}]`.

### GET `/api/materials/{id}` 🔒 — termasuk `content` (teks) dan `formats[].file_url` (URL unduhan yang tetap diperiksa izinnya).

### POST `/api/materials` 🔒 guru/admin
Kirim sebagai `multipart/form-data` bila mengunggah file.

| Field | Validasi |
|---|---|
| title | wajib, maks 180 |
| subject | wajib, maks 100 |
| education_level | wajib: umum/paud/sd/smp/sma/smk/slb |
| learning_category_id | opsional |
| description | opsional |
| content | teks materi |
| visibility | `public` / `assigned` (admin selalu `public`) |
| is_published | boolean |
| students[] | ID siswa — **hanya siswa yang ditugaskan ke guru tsb.** (disimpan di `student_enrollments`) |
| learning_needs[] | ID kebutuhan belajar untuk pengelompokan materi |
| pdf_file | PDF ≤ 20 MB |
| image_file + image_alt | JPG/PNG/WEBP ≤ 5 MB, alt text wajib |
| audio_file + audio_transcript | MP3/WAV/OGG/M4A ≤ 30 MB |
| video_file / video_url | MP4/WEBM ≤ 100 MB atau URL |
| caption_file | WebVTT (.vtt) |

Minimal satu format harus diisi. Respons **201** berisi `MaterialResource`.

### PUT `/api/materials/{id}` 🔒 pembuat · DELETE `/api/materials/{id}` 🔒 pembuat

---

## Perkembangan siswa (Progress Tracker)

### GET `/api/students/{id}/progress` 🔒
Diizinkan untuk: orang tua siswa, guru yang ditugaskan, atau siswa sendiri **bila orang tua mengizinkan**.

```json
{
  "data": {
    "student": { "id": 1, "full_name": "Raka Santoso", "education_level": "SD / MI" },
    "summary": { "activities_assigned": 3, "submissions": 1, "completed": 1, "materials_accessed": 12 },
    "notes": [{ "id": 6, "subject": "Literasi & Numerasi", "title": "Kemandirian menyelesaikan tugas", "achievement_level": 4,
                "achievement_label": "Berkembang sangat baik", "observed_on": "2026-11-11", "teacher": { "id": 2, "name": "Sari Wulandari, S.Pd." } }],
    "submissions": [{ "id": 1, "activity": "Jawab pertanyaan cerita Kebun Sekolah", "status": "completed", "score": 90, "score_percent": 90 }],
    "chart": { "labels": ["11 Jun 2026", "..."], "levels": [1, 2, 2, 3, 3, 4], "scores": [null, null, null, null, 90, null], "hasData": true }
  }
}
```
Tidak ada data peringkat atau perbandingan antarsiswa.

---

## Konsultasi (Teacher Connect)

### GET `/api/consultations` 🔒 orang tua/guru — konsultasi milik pengguna. Query: `status` (`pending|active|closed`).

### POST `/api/consultations` 🔒 orang tua
| Field | Validasi |
|---|---|
| student_profile_id | wajib, anak milik orang tua |
| teacher_id | wajib, **guru yang ditugaskan aktif** untuk anak tsb. |
| subject | wajib, maks 180 |
| message | wajib, maks 5000 |
| preferred_at | opsional, tanggal di masa depan |

Setiap konsultasi memuat objek jadwal:
```json
"schedule": { "scheduled_at": "2026-11-23T14:00:00+07:00", "meeting_mode": "offline",
              "meeting_mode_label": "Tatap muka di sekolah", "meeting_location": "Ruang guru lantai 1" }
```
Penetapan jadwal oleh guru dan usulan waktu oleh orang tua dilakukan melalui halaman web (`PATCH /teacher/consultations/{id}/schedule`, `PATCH /parent/consultations/{id}/propose`).

### GET `/api/consultations/{id}` 🔒 peserta — detail + `messages[]`; menandai pesan lawan bicara sebagai dibaca.
### POST `/api/consultations/{id}/messages` 🔒 peserta — `{ "body": "..." }` (ditolak bila konsultasi `closed`).

Admin **tidak** dapat membaca isi konsultasi (403).

---

## Endpoint JSON untuk halaman web (sesi, bukan token)

Dipakai JavaScript halaman siswa; memerlukan login sesi + CSRF.

| Metode & URL | Fungsi |
|---|---|
| `POST /learning/{slug}/heartbeat` `{seconds}` | Menambah durasi belajar (maks. 60 detik per panggilan, ditolak bila < 10 detik dari panggilan sebelumnya). |
| `POST /student/attempts/{attempt}/answer` | Menjawab soal. Respons: `correct`, `settled`, `message`, `hint`, `explanation`, `tries`. Kunci jawaban tidak pernah dikirim. |
| `POST /student/attempts/{attempt}/hint/{question}` | Petunjuk soal (dicatat sebagai `used_hint`). |
| `POST /student/assistant/messages` `{message, material?, attempt_id?, question_id?}` | Tanya Inko. Respons: `reply`, `intent`, `driver`. Dibatasi `AI_MESSAGES_PER_MINUTE`. |

## Lainnya

| Endpoint | Akses | Keterangan |
|---|---|---|
| GET `/api/references` | publik | jenjang, fasilitas, layanan, kategori, format, provinsi |
| GET `/api/notifications` | 🔒 | notifikasi + jumlah `unread` |
| POST `/api/notifications/{id}/read` | 🔒 | tandai dibaca |
