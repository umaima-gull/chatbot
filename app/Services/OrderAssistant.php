<?php

namespace App\Services;

use App\Models\Chatbot;
use App\Models\Conversation;
use App\Models\Store;
use App\Services\Replies\ReplyResult;
use App\Services\Replies\RuleBasedReplyEngine;
use App\Services\Replies\Texts;
use App\Services\Stores\StoreConnector;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\RateLimiter;
use Throwable;
use App\Models\Order;
class OrderAssistant
{
        private const PLATFORMS = ['shopify', 'woocommerce', 'custom', 'website'];

    public function __construct(private RuleBasedReplyEngine $rules) {}

    /** null = ye order wala sawal nahi, aam chatbot jawab de */
    public function handle(Conversation $conversation, Chatbot $bot, string $body): ?ReplyResult
    {
        $key = 'order-flow:' . $conversation->id;

        // Human maangna hamesha pehle
        if ($this->rules->wantsHuman($body)) {
            Cache::forget($key);

            return null;
        }

        $state = Cache::get($key);
        $asks  = $this->rules->asksAboutOrder($body);

        if (! $asks && $state === null) {
            return null;
        }

        $store = $this->storeFor($conversation, $bot);

        if (! $store) {
            return null;
        }

        $email  = $this->findEmail($body);
        $number = $this->findNumber($email ? str_replace($email, ' ', $body) : $body);

        // Beech mein customer ne koi aur sawal pooch liya
        if (! $asks && ! $email && ! $number) {
            return null;
        }

        $number = $number ?? $state['number'] ?? null;
        $email  = $email ?? $state['email'] ?? null;

        if (! $number || ! $email) {
            Cache::put($key, ['number' => $number, 'email' => $email], now()->addMinutes(15));

            return new ReplyResult(Texts::get(match (true) {
                ! $number && ! $email => 'order_need_both',
                ! $number             => 'order_need_number',
                default               => 'order_need_email',
            }));
        }

        return $this->lookup($key, $conversation, $bot, $store, $number, $email);
    }

    private function lookup(
        string $key,
        Conversation $conversation,
        Chatbot $bot,
        Store $store,
        string $number,
        string $email
    ): ReplyResult {
        // Koi andaze se email na dhoond sake, is liye ghalat koshishon ki hadd
        $byChat  = 'order-fail:chat:' . $conversation->id;
        $byOrder = 'order-fail:store:' . $store->id . ':' . $number;

        if (RateLimiter::tooManyAttempts($byChat, 5) || RateLimiter::tooManyAttempts($byOrder, 10)) {
            Cache::forget($key);

            return $this->withHumanOffer('order_too_many', $bot);
        }

        try {
            $order = $this->findOrder($store, $number);
        } catch (Throwable $e) {
            report($e);
            Cache::forget($key);

            return $this->withHumanOffer('order_unavailable', $bot);
        }

        // Store ne email nahi di to pehchan mumkin nahi
        if ($order && empty($order['email'])) {
            Cache::forget($key);

            return $this->withHumanOffer('order_unavailable', $bot);
        }

        // "Order nahi mila" aur "email ghalat" ka jawab ek jaisa, taake kuch zahir na ho
        if (! $order || ! hash_equals(mb_strtolower(trim($order['email'])), mb_strtolower($email))) {
            RateLimiter::hit($byChat, 3600);
            RateLimiter::hit($byOrder, 3600);
            Cache::put($key, ['number' => null, 'email' => null], now()->addMinutes(15));

            return new ReplyResult(Texts::get('order_no_match'));
        }

        Cache::forget($key);

        return new ReplyResult($this->describe($order));
    }

        private function storeFor(Conversation $conversation, Chatbot $bot): ?Store
    {
        // Queue mein login user nahi, is liye business_id khud lagate hain
        $query = Store::withoutGlobalScopes()
            ->where('business_id', $conversation->business_id)
            ->whereIn('platform', self::PLATFORMS)
            ->where('status', 'connected')
            // Website store ke orders sirf plugin se aate hain
            ->where(fn ($q) => $q->where('platform', '!=', 'website')->orWhereNotNull('plugin_connected_at'));

        if ($bot->store_id) {
            return $query->whereKey($bot->store_id)->first();
        }

        // Chatbot kisi store se juda nahi: sirf tab chuno jab ek hi store ho
        $stores = $query->limit(2)->get();

        return $stores->count() === 1 ? $stores->first() : null;
    }

    /** Website store ke orders Replio ki apni table se, baqi stores ke orders un ki API se */
    private function findOrder(Store $store, string $number): ?array
    {
        if ($store->platform !== 'website') {
            return StoreConnector::for($store)->findOrder($number);
        }

        $order = Order::withoutGlobalScopes()
            ->where('store_id', $store->id)
            ->where('number', ltrim($number, '#'))
            ->first();

        if (! $order) {
            return null;
        }

        $items = is_array($order->items) ? $order->items : (json_decode((string) $order->items, true) ?: []);

        return [
            'number'       => $order->number,
            'status_label' => $order->status_label ?: $order->status,
            'email'        => $order->customer_email,
            'placed_at'    => $order->placed_at,
            'items'        => $items,
            'total'        => $order->total,
            'currency'     => $order->currency,
            'payment'      => $order->payment,
        ];
    }

    private function findEmail(string $text): ?string
    {
        if (! preg_match('/[A-Z0-9._%+\-]+@[A-Z0-9.\-]+\.[A-Z]{2,}/i', $text, $m)) {
            return null;
        }

        return $m[0];
    }

    private function findNumber(string $text): ?string
    {
        $patterns = [
            '/#\s*(\d{1,15})\b/',
            '/\border\s*(?:number|no\.?|id)?\s*(?:is\s*)?[:\-]?\s*(\d{1,15})\b/i',
            '/^\s*(\d{1,15})\s*[.!]?\s*$/',
            '/\b(\d{3,15})\b/',
        ];

        foreach ($patterns as $pattern) {
            if (preg_match($pattern, $text, $m)) {
                return $m[1];
            }
        }

        return null;
    }

    private function describe(array $order): string
    {
        $lines = ["Order {$order['number']}: {$order['status_label']}."];

        if (! empty($order['placed_at'])) {
            $lines[] = 'Placed on ' . Carbon::parse($order['placed_at'])->format('j M Y') . '.';
        }

        if (! empty($order['items'])) {
            $items = array_map(fn ($i) => "{$i['quantity']} x {$i['name']}", array_slice($order['items'], 0, 5));
            $more = count($order['items']) > 5 ? ' and more' : '';
            $lines[] = 'Items: ' . implode(', ', $items) . $more . '.';
        }

        if (isset($order['total'])) {
            $payment = ! empty($order['payment']) ? ' (' . str_replace('_', ' ', $order['payment']) . ')' : '';
            $lines[] = trim("Total: {$order['total']} {$order['currency']}") . $payment . '.';
        }

        foreach (array_slice($order['tracking'] ?? [], 0, 3) as $t) {
            $info = trim(implode(' ', array_filter([$t['company'] ?? null, $t['number'] ?? null, $t['url'] ?? null])));

            if ($info !== '') {
                $lines[] = 'Tracking: ' . $info;
            }
        }

        return implode("\n", $lines);
    }

    private function withHumanOffer(string $textKey, Chatbot $bot): ReplyResult
    {
        $text = Texts::get($textKey);

        if ($bot->human_handoff_enabled) {
            $text .= Texts::get('ask_human');
        }

        return new ReplyResult($text);
    }
}