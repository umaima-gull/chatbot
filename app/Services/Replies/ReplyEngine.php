<?php

namespace App\Services\Replies;

use App\Models\Chatbot;

interface ReplyEngine
{
    /**
     * $chunks = AI service ke search results, sab se qareebi pehle.
     * null wapas karna = "mujhe jawab nahi pata" (fallback message jayega).
     */
    public function reply(string $question, array $chunks, Chatbot $bot): ?ReplyResult;
}