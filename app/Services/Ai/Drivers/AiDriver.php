<?php

namespace App\Services\Ai\Drivers;

use App\Services\Ai\AiContext;
use App\Services\Ai\AiReply;

interface AiDriver
{
    /**
     * @param  array<int, array{role: string, content: string}>  $history  percakapan sebelumnya (terbaru di akhir)
     */
    public function reply(string $message, AiContext $context, array $history = []): AiReply;

    public function name(): string;
}
