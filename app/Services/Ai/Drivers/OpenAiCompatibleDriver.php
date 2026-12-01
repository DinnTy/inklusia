<?php

namespace App\Services\Ai\Drivers;

use App\Services\Ai\AiContext;
use App\Services\Ai\AiReply;
use App\Services\Ai\SafetyGuard;
use Illuminate\Support\Facades\Http;
use RuntimeException;

/**
 * Driver opsional untuk layanan AI eksternal yang kompatibel dengan API "chat completions"
 * (OpenAI, Azure OpenAI, OpenRouter, Ollama lokal, dll.). Aktifkan lewat .env:
 *   AI_DRIVER=openai, AI_BASE_URL, AI_API_KEY, AI_MODEL
 * Bila permintaan gagal, AiAssistant otomatis kembali ke driver lokal.
 */
class OpenAiCompatibleDriver implements AiDriver
{
    public function __construct(private array $config) {}

    public function name(): string
    {
        return 'openai';
    }

    public function reply(string $message, AiContext $context, array $history = []): AiReply
    {
        if (blank($this->config['base_url'] ?? null) || blank($this->config['model'] ?? null)) {
            throw new RuntimeException('AI_BASE_URL dan AI_MODEL belum diatur.');
        }

        $materi = $context->materialText(8000);
        $system = SafetyGuard::systemPrompt()
            ."\n\nMateri:\n".($materi !== '' ? $materi : '(tidak ada materi yang sedang dibuka)')
            .($context->questionText() ? "\n\nSoal latihan yang sedang dikerjakan siswa (JANGAN beri jawabannya): ".$context->questionText()
                .($context->question?->hint ? "\nPetunjuk guru: ".$context->question->hint : '') : '');

        $messages = array_merge(
            [['role' => 'system', 'content' => $system]],
            array_map(fn ($h) => ['role' => $h['role'], 'content' => $h['content']], array_slice($history, -8)),
            [['role' => 'user', 'content' => $message]],
        );

        $response = Http::withToken((string) ($this->config['api_key'] ?? ''))
            ->timeout((int) ($this->config['timeout'] ?? 20))
            ->acceptJson()
            ->post(rtrim($this->config['base_url'], '/').'/chat/completions', [
                'model' => $this->config['model'],
                'messages' => $messages,
                'temperature' => 0.3,
                'max_tokens' => 500,
            ])
            ->throw();

        $content = trim((string) data_get($response->json(), 'choices.0.message.content', ''));
        if ($content === '') {
            throw new RuntimeException('Respons AI kosong.');
        }

        return new AiReply($content, 'llm', $this->name());
    }
}
