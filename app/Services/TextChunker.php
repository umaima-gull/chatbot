<?php

namespace App\Services;

class TextChunker
{
    /**
     * Text ko lagbhag $size characters ke tukron mein todta hai,
     * paragraph/sentence ki hadd par, aur $overlap characters repeat karta hai.
     */
    public function chunk(string $text, int $size = 800, int $overlap = 100): array
    {
        $text = trim(preg_replace("/[ \t]+/", ' ', str_replace("\r\n", "\n", $text)));

        if ($text === '') {
            return [];
        }

        $paragraphs = preg_split("/\n{2,}/", $text);
        $chunks = [];
        $current = '';

        foreach ($paragraphs as $para) {
            $para = trim($para);
            if ($para === '') {
                continue;
            }

            if (mb_strlen($current) + mb_strlen($para) + 2 <= $size) {
                $current .= ($current === '' ? '' : "\n\n") . $para;
                continue;
            }

            if ($current !== '') {
                $chunks[] = $current;
                $current = mb_substr($current, -$overlap);
            }

            // Bohat lamba paragraph ho to seedha tukron mein kaat do
            while (mb_strlen($para) > $size) {
                $chunks[] = $current . mb_substr($para, 0, $size - mb_strlen($current));
                $para = mb_substr($para, $size - mb_strlen($current) - $overlap);
                $current = '';
            }

            $current = ltrim($current . "\n\n" . $para);
        }

        if (trim($current) !== '') {
            $chunks[] = trim($current);
        }

        return array_values(array_filter(array_map('trim', $chunks)));
    }
}