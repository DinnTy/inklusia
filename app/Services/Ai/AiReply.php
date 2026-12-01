<?php

namespace App\Services\Ai;

final class AiReply
{
    public function __construct(
        public readonly string $content,
        public readonly string $intent,
        public readonly string $driver,
    ) {}
}
