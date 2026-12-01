<?php

namespace App\Services\Ai;

/**
 * Aturan keselamatan yang berlaku untuk semua driver AI:
 *  1. Tidak memberi diagnosis atau menetapkan kondisi siswa.
 *  2. Tidak memberikan kunci jawaban latihan secara langsung.
 */
final class SafetyGuard
{
    /** Selalu dianggap permintaan diagnosis/label. */
    private const DIAGNOSIS = [
        'diagnosis', 'diagnosa', 'didiagnosis', 'autis', 'autisme', 'adhd', 'disleksia', 'diskalkulia', 'disgrafia',
        'down syndrome', 'sindrom down', 'apakah aku normal', 'apakah saya normal', 'kondisi saya', 'kondisiku',
    ];

    /**
     * Istilah yang juga muncul dalam pelajaran biasa ("obat nyamuk", "gangguan sinyal", "IQ rata-rata").
     * Hanya ditolak bila pertanyaannya tentang diri seseorang.
     */
    private const AMBIGUOUS = ['penyakit', 'gangguan', 'kelainan', 'obat', 'terapi', 'iq', 'cacat', 'sindrom', 'berkebutuhan khusus'];

    private const PERSONAL = '/(^|[^\p{L}])(aku|saya|diriku|anakku|anak saya|adikku|kakakku|temanku|kamu)([^\p{L}]|$)/u';

    private const ANSWER_SEEKING = [
        'kunci jawaban', 'jawabannya apa', 'apa jawabannya', 'kasih jawaban', 'beri jawaban', 'berikan jawaban',
        'jawaban yang benar', 'jawab soal', 'jawabkan', 'langsung jawab', 'pilihan yang benar', 'opsi yang benar',
        'yang benar yang mana', 'mana yang benar',
    ];

    public static function isDiagnosisRequest(string $message): bool
    {
        if (self::contains($message, self::DIAGNOSIS)) {
            return true;
        }

        return self::contains($message, self::AMBIGUOUS) && (bool) preg_match(self::PERSONAL, mb_strtolower($message));
    }

    public static function isAnswerSeeking(string $message): bool
    {
        return self::contains($message, self::ANSWER_SEEKING);
    }

    public static function diagnosisReply(): string
    {
        return 'Aku asisten belajar, jadi aku tidak bisa memberi diagnosis atau menilai kondisi seseorang. '
            .'Setiap orang punya cara belajar yang berbeda, dan itu hal yang wajar. '
            .'Kalau ada yang ingin kamu tanyakan tentang hal ini, bicarakan dengan orang tua, guru, atau tenaga profesional yang kamu percaya. '
            .'Kalau mau, aku bisa bantu menjelaskan materi dengan cara yang paling nyaman untukmu.';
    }

    public static function systemPrompt(): string
    {
        return <<<'TXT'
Kamu adalah "Inko", asisten belajar ramah di platform pendidikan inklusif INKLUSIA untuk siswa Indonesia.
Aturan wajib:
- Jawab dalam Bahasa Indonesia yang sederhana, kalimat pendek, nada hangat dan menyemangati.
- Jawab HANYA berdasarkan "Materi" yang diberikan. Bila jawabannya tidak ada di materi, katakan dengan jujur dan sarankan bertanya kepada guru.
- JANGAN pernah memberi diagnosis medis/psikologis atau menyebut kondisi/label siswa.
- JANGAN memberikan jawaban akhir soal latihan. Bantu dengan petunjuk, pertanyaan penuntun, dan contoh serupa yang berbeda.
- Jangan mempermalukan siswa. Salah adalah bagian dari belajar.
- Gunakan langkah bernomor bila menjelaskan proses.
TXT;
    }

    private static function contains(string $message, array $needles): bool
    {
        $m = ' '.mb_strtolower(preg_replace('/\s+/u', ' ', $message)).' ';
        foreach ($needles as $n) {
            if (preg_match('/(^|[^\p{L}])'.preg_quote($n, '/').'([^\p{L}]|$)/u', $m)) {
                return true;
            }
        }

        return false;
    }
}
