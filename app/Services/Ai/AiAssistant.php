<?php

namespace App\Services\Ai;

use App\Models\AiConversation;
use App\Models\User;
use App\Services\Ai\Drivers\AiDriver;
use App\Services\Ai\Drivers\LocalTutorDriver;
use App\Services\Ai\Drivers\OpenAiCompatibleDriver;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Orkestrator AI Learning Assistant ("Tanya Inko").
 * Menerapkan SafetyGuard sebelum memanggil driver, menyimpan riwayat, dan fallback ke driver lokal.
 */
class AiAssistant
{
    public function __construct(private LocalTutorDriver $local) {}

    public function driver(): AiDriver
    {
        $config = config('inklusia.ai');

        return ($config['driver'] ?? 'local') === 'openai' && filled($config['base_url'] ?? null)
            ? new OpenAiCompatibleDriver($config)
            : $this->local;
    }

    /**
     * @param  array<int, array{role: string, content: string, intent?: ?string}>  $history  percakapan sebelumnya
     */
    public function ask(string $message, AiContext $context, array $history = []): AiReply
    {
        if (SafetyGuard::isDiagnosisRequest($message)) {
            return new AiReply(SafetyGuard::diagnosisReply(), 'safety', 'guard');
        }

        // Permintaan kunci jawaban selalu dialihkan menjadi petunjuk (apa pun drivernya).
        if (SafetyGuard::isAnswerSeeking($message) || ($context->question && $this->looksLikeAnswerRequest($message))) {
            $reply = $this->local->reply('petunjuk', $context, $history);

            return new AiReply($reply->content, 'hint', 'guard');
        }

        $driver = $this->driver();
        try {
            return $driver->reply($message, $context, $history);
        } catch (Throwable $e) {
            Log::warning('AI driver gagal, memakai driver lokal.', ['driver' => $driver->name(), 'error' => $e->getMessage()]);

            return $this->local->reply($message, $context, $history);
        }
    }

    /** Simpan pertanyaan & jawaban ke riwayat percakapan. */
    public function converse(User $user, AiConversation $conversation, string $message, AiContext $context): AiReply
    {
        // Konteks percakapan: 8 pesan terakhir dari percakapan milik pengguna ini sendiri.
        $history = $conversation->messages()->latest('id')->take(8)->get()->reverse()
            ->map(fn ($m) => ['role' => $m->role, 'content' => $m->content, 'intent' => $m->intent])->values()->all();
        $reply = $this->ask($message, $context, $history);

        DB::transaction(function () use ($conversation, $message, $reply) {
            $conversation->messages()->create(['role' => 'user', 'content' => $message]);
            $conversation->messages()->create([
                'role' => 'assistant', 'content' => $reply->content, 'driver' => $reply->driver, 'intent' => $reply->intent,
            ]);
            $conversation->touch();
        });

        return $reply;
    }

    private function looksLikeAnswerRequest(string $message): bool
    {
        return (bool) preg_match('/\b(jawab(an|nya)?|benar(nya)?|yang mana)\b/iu', $message)
            && ! preg_match('/\b(petunjuk|maksud|arti|jelaskan)\b/iu', $message);
    }
}
