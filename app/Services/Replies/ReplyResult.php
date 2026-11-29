<?php

namespace App\Services\Replies;

final class ReplyResult
{
    public function __construct(
        public readonly string $text,
        public readonly bool $handoff = false, // true = chat ko human queue mein daalo
    ) {}
}