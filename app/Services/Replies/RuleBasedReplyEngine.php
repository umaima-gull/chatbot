<?php

namespace App\Services\Replies;

use App\Models\Chatbot;
use Illuminate\Support\Str;

class RuleBasedReplyEngine implements ReplyEngine
{
    private const STOPWORDS = [
        'a', 'an', 'the', 'is', 'are', 'was', 'were', 'be', 'am', 'do', 'does', 'did', 'can', 'could',
        'will', 'would', 'should', 'have', 'has', 'had', 'i', 'me', 'my', 'you', 'your', 'we', 'our',
        'it', 'its', 'this', 'that', 'there', 'to', 'of', 'in', 'on', 'at', 'for', 'from', 'with', 'by',
        'about', 'and', 'or', 'if', 'how', 'what', 'when', 'where', 'which', 'who', 'why', 'many', 'much',
        'get', 'any', 'please',
    ];

    private const GREETINGS = [
        'hello', 'hi', 'hii', 'hey', 'hiya', 'greetings', 'good', 'morning', 'afternoon', 'evening', 'there',
        'salam', 'salaam', 'assalam', 'assalamualaikum', 'aoa', 'alaikum', 'walaikum', 'o',
    ];

    private const THANKS = [
        'thanks', 'thank', 'thankyou', 'thx', 'ty', 'cheers', 'appreciate', 'appreciated',
    ];

    private const HUMAN_WORDS = [
        'human', 'humans', 'agent', 'agents', 'representative', 'operator',
    ];

    private const HUMAN_PHRASES = [
        'real person', 'talk to a person', 'speak to a person', 'talk to someone', 'speak to someone',
        'talk with someone', 'speak with someone',
    ];

    private const ORDER_PHRASES = [
        'where is my order', 'where is my package', 'where is my parcel', 'where is my delivery',
        'where s my order', 'where s my package', 'where s my parcel',
        'track my order', 'track my package', 'track my parcel',
        'order status', 'status of my order',
        'my order has not arrived', 'my order hasn t arrived', 'order has not arrived', 'order hasn t arrived',
        'not received my order', 'haven t received my order', 'have not received my order',
        'when will my order',
    ];

    public function reply(string $question, array $chunks, Chatbot $bot): ?ReplyResult
    {
        $text = $this->normalize($question);
        $tokens = $text === '' ? [] : explode(' ', $text);

        if ($this->asksForHuman($text, $tokens)) {
            return $this->humanReply($bot);
        }

        if ($this->containsAny($text, self::ORDER_PHRASES)) {
            return $this->orderReply($bot);
        }

        if ($this->isGreeting($tokens)) {
            return new ReplyResult(Texts::get('greeting'));
        }

        if ($tokens !== [] && count($tokens) <= 4 && array_intersect($tokens, self::THANKS)) {
            return new ReplyResult(Texts::get('thanks'));
        }

        return $this->fromKnowledge($tokens, $chunks);
    }
    public function wantsHuman(string $question): bool
    {
        $text = $this->normalize($question);

        return $this->asksForHuman($text, $text === '' ? [] : explode(' ', $text));
    }

    public function asksAboutOrder(string $question): bool
    {
        $text = $this->normalize($question);

        return $this->containsAny($text, self::ORDER_PHRASES)
            || preg_match('/\b(track|check)\b.{0,20}\b(order|parcel|package)\b/u', $text) === 1
            || preg_match('/\bwhere\b.{0,15}\bmy\b.{0,10}\b(order|parcel|package)\b/u', $text) === 1
            || preg_match('/\b(order|parcel|package)\s+(number\s+|no\s+)?\d{3,}\b/u', $text) === 1;
    }
    private function asksForHuman(string $text, array $tokens): bool
    {
        return (bool) array_intersect($tokens, self::HUMAN_WORDS)
            || $this->containsAny($text, self::HUMAN_PHRASES);
    }

    private function humanReply(Chatbot $bot): ReplyResult
    {
        if (! $bot->human_handoff_enabled) {
            return new ReplyResult(Texts::get('human_off'));
        }

        return new ReplyResult(Texts::get('human_ok'), handoff: true);
    }

    private function orderReply(Chatbot $bot): ReplyResult
    {
        // Shopify/WooCommerce jurne tak status khud nahi dekha ja sakta, jhoot nahi bolna
        $text = Texts::get('order');

        if ($bot->human_handoff_enabled) {
            $text .= Texts::get('ask_human');
        }

        return new ReplyResult($text);
    }

    private function fromKnowledge(array $tokens, array $chunks): ?ReplyResult
    {
        if (empty($chunks)) {
            return null;
        }

        $wanted = $this->contentTokens($tokens);

        // Har chunk ka har jumla, sawal ke alfaaz se mila kar dekhte hain
        $candidates = [];
        foreach ($chunks as $rank => $chunk) {
            foreach ($this->sentences($chunk['text']) as $order => $sentence) {
                $words = array_map([$this, 'stem'], explode(' ', $this->normalize($sentence)));
                $candidates[] = [
                    'overlap'  => count(array_intersect($wanted, $words)),
                    'rank'     => $rank,
                    'order'    => $order,
                    'sentence' => $sentence,
                ];
            }
        }

        usort($candidates, fn ($a, $b) => [$b['overlap'], $a['rank'], $a['order']] <=> [$a['overlap'], $b['rank'], $b['order']]);

        $best = $candidates[0] ?? null;

        if (! $best) {
            return null;
        }

        if ($best['overlap'] === 0) {
            // Koi lafz nahi mila: sirf tab jawab do jab search ka score kaafi oncha ho
            $strong = (float) config('services.ai.rule_strong_score', 0.85);

            if (($chunks[0]['score'] ?? 0) < $strong) {
                return null;
            }

            $picked = array_slice(array_column(
                array_filter($candidates, fn ($c) => $c['rank'] === 0),
                'sentence'
            ), 0, 2);
        } else {
            $top = array_filter($candidates, fn ($c) => $c['overlap'] === $best['overlap']);
            $top = array_slice(array_values($top), 0, 2);
            $picked = array_column($top, 'sentence');
        }

        return new ReplyResult(Texts::get('from_knowledge') . Str::limit(implode(' ', $picked), 600));
    }

    private function sentences(string $text): array
    {
        return array_values(array_filter(array_map(
            'trim',
            preg_split('/(?<=[.!?])\s+|\n+/u', trim($text), -1, PREG_SPLIT_NO_EMPTY)
        )));
    }

    private function contentTokens(array $tokens): array
    {
        $kept = array_filter(
            $tokens,
            fn ($t) => mb_strlen($t) >= 2 && ! in_array($t, self::STOPWORDS, true)
        );

        return array_values(array_map([$this, 'stem'], $kept));
    }

    /** Halka sa stemming: days/day, takes/take, returned/return, deliveries/delivery */
    private function stem(string $w): string
    {
        $len = mb_strlen($w);

        if ($len > 4 && str_ends_with($w, 'ies')) {
            return mb_substr($w, 0, -3) . 'y';
        }

        if ($len > 5 && str_ends_with($w, 'ing')) {
            return mb_substr($w, 0, -3);
        }

        if ($len > 5 && str_ends_with($w, 'ed')) {
            return mb_substr($w, 0, -2);
        }

        if ($len > 3 && str_ends_with($w, 's') && ! str_ends_with($w, 'ss')) {
            return mb_substr($w, 0, -1);
        }

        return $w;
    }

    private function isGreeting(array $tokens): bool
    {
        if ($tokens === [] || count($tokens) > 4) {
            return false;
        }

        foreach ($tokens as $t) {
            if (in_array($t, self::GREETINGS, true)) {
                continue;
            }

            // salam ki alag alag spellings: salam, aslam, asalam, assalam, salaam, slam...
            if (preg_match('/^a?s{1,2}a?l+a+m/u', $t)) {
                continue;
            }

            return false;
        }

        return true;
    }

    private function containsAny(string $text, array $phrases): bool
    {
        foreach ($phrases as $p) {
            if (str_contains($text, $p)) {
                return true;
            }
        }

        return false;
    }

    private function normalize(string $s): string
    {
        $s = mb_strtolower($s);
        $s = preg_replace('/[^\p{L}\p{N}\s]+/u', ' ', $s);

        return trim(preg_replace('/\s+/u', ' ', $s));
    }
}