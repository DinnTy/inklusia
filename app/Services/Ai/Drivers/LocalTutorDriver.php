<?php

namespace App\Services\Ai\Drivers;

use App\Services\Ai\AiContext;
use App\Services\Ai\AiReply;
use Illuminate\Support\Str;

/**
 * Asisten belajar lokal — berjalan tanpa layanan AI eksternal maupun API key.
 *
 * Bukan model bahasa: driver ini mengenali maksud pertanyaan (minta penjelasan sederhana,
 * contoh, petunjuk, memahami soal, rekomendasi) lalu menyusun jawaban HANYA dari isi materi
 * yang ditulis guru. Bila jawabannya tidak ada di materi, driver mengatakannya dengan jujur.
 */
class LocalTutorDriver implements AiDriver
{
    private const STOPWORDS = [
        'yang', 'dan', 'di', 'ke', 'dari', 'ini', 'itu', 'apa', 'apakah', 'ada', 'aku', 'saya', 'kamu', 'dengan',
        'untuk', 'pada', 'adalah', 'atau', 'juga', 'tidak', 'bisa', 'akan', 'jadi', 'dalam', 'karena', 'bagaimana',
        'kenapa', 'mengapa', 'tolong', 'dong', 'sih', 'ya', 'kah', 'nya', 'itu', 'gimana', 'jelaskan', 'tentang',
        'maksud', 'inko', 'halo', 'hai', 'mau', 'ingin', 'tahu', 'boleh', 'lagi', 'cara', 'buat', 'sama',
    ];

    public function name(): string
    {
        return 'local';
    }

    public function reply(string $message, AiContext $context, array $history = []): AiReply
    {
        $intent = $this->detectIntent($message, $context);
        $previous = fn (string $i) => count(array_filter($history, fn ($h) => ($h['role'] ?? '') === 'assistant' && ($h['intent'] ?? null) === $i));

        // Pertanyaan lanjutan singkat ("kenapa?", "maksudnya?") memakai topik pertanyaan sebelumnya.
        if ($intent === 'qa' && ($this->keywords($message) === [] || preg_match('/^\s*(kenapa|mengapa|maksudnya|lalu|terus|kok bisa|apa lagi|lagi)\b/iu', $message))) {
            $lastQuestion = collect($history)->reverse()->first(fn ($h) => ($h['role'] ?? '') === 'user' && $this->keywords($h['content']) !== []);
            if ($lastQuestion) {
                $message = $lastQuestion['content'].' '.$message;
            }
        }

        $content = match ($intent) {
            'greeting' => $this->greeting($context),
            'simplify' => $this->simplify($context, $previous('simplify')),
            'example' => $this->example($message, $context, $previous('example')),
            'hint' => $this->hint($context),
            'understand_question' => $this->understandQuestion($context),
            'recommend' => $this->recommend($context),
            default => $this->answerFromMaterial($message, $context),
        };

        return new AiReply($content, $intent, $this->name());
    }

    public function detectIntent(string $message, AiContext $context): string
    {
        $m = mb_strtolower($message);
        $has = fn (array $words) => (bool) array_filter($words, fn ($w) => str_contains($m, $w));

        return match (true) {
            $has(['maksud soal', 'arti soal', 'maksud pertanyaan', 'soal ini', 'pertanyaan ini', 'disuruh apa', 'diminta apa']) && $context->question => 'understand_question',
            $has(['petunjuk', 'hint', 'clue', 'bantu soal', 'kesulitan', 'susah', 'sulit', 'stuck', 'mentok']) => 'hint',
            $has(['contoh', 'misal', 'misalnya']) => 'example',
            $has(['sederhana', 'gampang', 'mudah dipahami', 'tidak paham', 'gak paham', 'nggak paham', 'belum paham', 'bingung', 'ulang', 'jelaskan lagi', 'ringkas', 'singkat']) => 'simplify',
            $has(['rekomendasi', 'latihan apa', 'belajar apa', 'selanjutnya', 'berikutnya', 'harus belajar']) => 'recommend',
            (bool) preg_match('/^\s*(halo|hai|hi|hello|pagi|siang|sore|malam|assalamualaikum)\b/u', $m) && mb_strlen($m) < 40 => 'greeting',
            default => 'qa',
        };
    }

    private function greeting(AiContext $c): string
    {
        $name = $c->student?->nickname ?: Str::of($c->student?->full_name ?? '')->explode(' ')->first();
        $hello = $name ? "Halo, {$name}!" : 'Halo!';
        $topic = $c->material ? " Kita sedang membahas \"{$c->material->title}\"." : '';

        return "{$hello} Aku Inko, teman belajarmu.{$topic} Kamu bisa minta aku menjelaskan dengan bahasa sederhana, memberi contoh, atau memberi petunjuk saat kamu kesulitan.";
    }

    /** @param int $round berapa kali penjelasan sederhana sudah diberikan dalam percakapan ini */
    private function simplify(AiContext $c, int $round = 0): string
    {
        if (! $c->material) {
            return $this->noMaterial();
        }
        $m = $c->material;

        // Bila siswa meminta lagi, coba cara penjelasan yang berbeda (versi sederhana → langkah → poin inti).
        if ($round > 0) {
            $steps = $m->stepList();
            if ($round === 1 && $steps && $m->hasSimplified()) {
                $lines = collect($steps)->map(fn ($s, $i) => ($i + 1).'. '.($s['title'] ? $s['title'].': ' : '').$this->firstSentence($s['body']))->implode("\n");

                return "Kita coba cara lain — langkah kecil satu per satu:\n\n{$lines}\n\nLangkah nomor berapa yang masih membingungkan?";
            }
            $first = $this->sentences($m->simplified_content ?: $c->materialText())[0] ?? null;

            return 'Tidak apa-apa, kita pelan-pelan. Ingat satu hal ini dulu: '.($first ?? 'baca judul dan gambar materinya.')
                ."\n\nCoba juga ganti format materi (misalnya audio atau gambar), atau tanyakan bagian yang belum jelas dengan kata-katamu sendiri. Kalau masih sulit, gurumu siap membantu.";
        }

        if ($m->hasSimplified()) {
            return "Ini penjelasan sederhana dari gurumu tentang \"{$m->title}\":\n\n".trim($m->simplified_content);
        }

        $steps = $m->stepList();
        if ($steps) {
            $lines = collect($steps)->map(fn ($s, $i) => ($i + 1).'. '.($s['title'] ? $s['title'].': ' : '').$this->firstSentence($s['body']))->implode("\n");

            return "Kita pecah jadi langkah kecil ya:\n\n{$lines}\n\nBaca satu langkah dulu, lalu lanjut ke langkah berikutnya.";
        }

        $sentences = $this->sentences($c->materialText());
        if (! $sentences) {
            return 'Materi ini belum punya teks yang bisa aku ringkas. Coba buka versi audio, video, atau gambar, atau tanyakan ke gurumu.';
        }
        $short = collect($sentences)->take(4)->map(fn ($s, $i) => ($i + 1).'. '.$s)->implode("\n");

        return "Intinya begini:\n\n{$short}\n\nKalau masih bingung di salah satu poin, sebutkan nomornya ya.";
    }

    private function example(string $message, AiContext $c, int $round = 0): string
    {
        if (! $c->material) {
            return $this->noMaterial();
        }
        $all = collect($this->sentences($c->materialText()))
            ->filter(fn ($s) => preg_match('/\b(contoh|misal|misalnya|seperti)\b/iu', $s))->values();
        // "Contoh lain" menampilkan contoh berikutnya, bukan mengulang yang sama.
        $examples = $all->slice($round * 3, 3)->values();

        if ($examples->isEmpty() && $all->isNotEmpty()) {
            return 'Itu semua contoh yang ada di materi ini. Sekarang giliranmu: coba buat satu contoh sendiri dari kehidupan sehari-hari, lalu ceritakan padaku!';
        }

        if ($examples->isEmpty()) {
            return "Di materi \"{$c->material->title}\" belum ada contoh tambahan. "
                .'Coba pikirkan benda atau kejadian di sekitarmu yang mirip dengan materi ini, lalu ceritakan padaku — atau minta gurumu menambahkan contoh.';
        }

        return "Contoh dari materi:\n\n".$examples->map(fn ($s) => '• '.$s)->implode("\n")
            ."\n\nCoba buat satu contoh versimu sendiri. Itu cara bagus untuk memastikan kamu paham!";
    }

    private function hint(AiContext $c): string
    {
        if ($c->question) {
            $hint = $c->question->hint
                ? "Petunjuk dari gurumu: {$c->question->hint}"
                : 'Gurumu belum menuliskan petunjuk khusus untuk soal ini.';

            return $hint."\n\nStrategi yang bisa kamu coba:\n1. Baca soal pelan-pelan, atau tekan tombol dengarkan.\n2. Cari kata kunci di soal.\n3. Ingat lagi bagian materi yang membahas kata kunci itu.\n4. Coret pilihan yang jelas tidak cocok, lalu pilih yang paling masuk akal.\n\nAku tidak memberi jawabannya langsung, tapi aku yakin kamu bisa!";
        }

        if ($c->material && $steps = $c->material->stepList()) {
            return "Kalau terasa sulit, coba ikuti langkah ini satu per satu:\n\n"
                .collect($steps)->map(fn ($s, $i) => ($i + 1).'. '.($s['title'] ?: $this->firstSentence($s['body'])))->implode("\n")
                ."\n\nBagian mana yang paling membingungkan?";
        }

        return 'Tidak apa-apa merasa kesulitan. Coba: (1) baca bagian kecil dulu, (2) ganti format materi — misalnya dengarkan audio atau lihat gambarnya, (3) tanyakan bagian yang belum jelas padaku dengan kata-katamu sendiri.';
    }

    private function understandQuestion(AiContext $c): string
    {
        $q = $c->question;
        $prompt = trim(strip_tags($q->prompt));
        $task = match ($q->type) {
            'multiple_choice' => 'memilih SATU jawaban yang paling tepat dari beberapa pilihan',
            'true_false' => 'menentukan apakah pernyataan itu benar atau salah',
            'matching' => 'mencocokkan setiap hal di kolom kiri dengan pasangannya di kolom kanan',
            'ordering' => 'menyusun langkah atau benda ke urutan yang benar',
            default => 'mengingat isi kartu',
        };
        $keywords = collect($this->keywords($prompt))->take(4)->implode(', ');

        return "Soal ini meminta kamu {$task}.\n\nPertanyaannya: \"{$prompt}\"".($keywords ? "\n\nKata kunci yang perlu kamu perhatikan: {$keywords}." : '')
            ."\n\nCoba ingat bagian materi yang membahas kata kunci tersebut.";
    }

    private function recommend(AiContext $c): string
    {
        if (! $c->recommendations) {
            return 'Saat ini belum ada rekomendasi baru. Lihat halaman "Untukku" di beranda belajar, atau tanyakan latihan berikutnya kepada gurumu.';
        }
        $lines = collect($c->recommendations)->take(3)->map(fn ($r, $i) => ($i + 1).'. '.$r['title'].' — '.implode('; ', array_slice($r['reasons'], 0, 2)))->implode("\n");

        return "Ini yang bisa kamu pelajari berikutnya:\n\n{$lines}";
    }

    private function answerFromMaterial(string $message, AiContext $c): string
    {
        if (! $c->material) {
            return $this->noMaterial();
        }

        $terms = $this->keywords($message);
        if (! $terms) {
            return 'Boleh ceritakan lebih jelas bagian mana yang ingin kamu tanyakan? Kamu juga bisa minta "jelaskan lebih sederhana" atau "beri contoh".';
        }

        $ranked = collect($this->sentences($c->materialText()))
            ->map(function ($s) use ($terms) {
                $lower = mb_strtolower($s);
                $hits = collect($terms)->filter(fn ($t) => str_contains($lower, $t))->count();

                return ['text' => $s, 'hits' => $hits];
            })
            ->filter(fn ($r) => $r['hits'] > 0)
            ->sortByDesc('hits')->take(3)->values();

        if ($ranked->isEmpty()) {
            return "Aku belum menemukan jawabannya di materi \"{$c->material->title}\". "
                .'Pertanyaanmu bagus! Coba tanyakan kepada gurumu lewat aktivitas atau saat kelas, ya.';
        }

        return "Menurut materi \"{$c->material->title}\":\n\n".$ranked->map(fn ($r) => '• '.$r['text'])->implode("\n")
            ."\n\nApakah ini menjawab pertanyaanmu? Kalau belum, minta aku menjelaskan lebih sederhana.";
    }

    private function noMaterial(): string
    {
        return 'Aku menjawab berdasarkan materi pelajaran. Buka salah satu materi lalu tekan "Tanya Inko", supaya aku bisa membantu sesuai isi materinya.';
    }

    /** @return array<int, string> */
    public function sentences(string $text): array
    {
        $text = trim(preg_replace('/\s+/u', ' ', strip_tags($text)));
        if ($text === '') {
            return [];
        }

        return collect(preg_split('/(?<=[.!?])\s+|\s*[•\-]\s+(?=\p{Lu})/u', $text))
            ->map(fn ($s) => trim($s))->filter(fn ($s) => mb_strlen($s) > 8)->unique()->values()->all();
    }

    /** @return array<int, string> */
    public function keywords(string $text): array
    {
        return collect(preg_split('/[^\p{L}\p{N}]+/u', mb_strtolower($text)))
            ->filter(fn ($w) => mb_strlen($w) > 2 && ! in_array($w, self::STOPWORDS, true))
            ->map(fn ($w) => preg_replace('/(nya|lah|kah)$/u', '', $w))
            ->filter(fn ($w) => mb_strlen($w) > 2)
            ->unique()->values()->all();
    }

    private function firstSentence(string $text): string
    {
        return $this->sentences($text)[0] ?? Str::limit(strip_tags($text), 140);
    }
}
