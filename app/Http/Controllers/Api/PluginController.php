<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Business;
use App\Models\Chatbot;
use App\Models\Order;
use App\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

// Website ka plugin yahan se connect hota hai aur orders bhejta hai
class PluginController extends Controller
{
    public function connect(Request $request): JsonResponse
    {
        $data = $request->validate([
            'code'     => ['required', 'string', 'max:20'],
            'site_url' => ['required', 'url', 'max:255'],
        ]);

        $store = Store::withoutGlobalScopes()
            ->where('platform', 'website')
            ->where('connect_code', Str::upper(trim($data['code'])))
            ->first();

        if (! $store) {
            return response()->json(['message' => 'This connect code is not valid or was already used.'], 422);
        }

        if ($this->host($data['site_url']) !== $this->host((string) $store->store_url)) {
            return response()->json(['message' => 'This code belongs to a different website address.'], 422);
        }

        if (! Business::find($store->business_id)?->hasAccess()) {
            return response()->json(['message' => 'This account is not active.'], 402);
        }

        $token = Str::random(64);

        // Code ek hi dafa chalta hai; token sirf hash ki shakal mein save hota hai
        $store->update([
            'plugin_token_hash'   => hash('sha256', $token),
            'connect_code'        => null,
            'plugin_connected_at' => now(),
            'status'              => 'connected',
            'last_error'          => null,
        ]);

        $bot = Chatbot::withoutGlobalScopes()
            ->where('business_id', $store->business_id)
            ->where('is_enabled', true)
            ->orderByRaw('store_id = ? desc', [$store->id])
            ->first();

        return response()->json([
            'token'      => $token,
            'widget_url' => url('/widget.js'),
            'public_key' => $bot?->public_key,
        ]);
    }

    public function ping(Request $request): JsonResponse
    {
        $store = $this->storeFromToken($request);

        return $store
            ? response()->json(['ok' => true, 'name' => $store->name])
            : response()->json(['message' => 'Not connected.'], 401);
    }

    public function orders(Request $request): JsonResponse
    {
        $store = $this->storeFromToken($request);

        if (! $store) {
            return response()->json(['message' => 'Not connected.'], 401);
        }

        $data = $request->validate([
            'orders'                    => ['present', 'array', 'max:100'],
            'orders.*.external_id'      => ['required', 'string', 'max:100'],
            'orders.*.number'           => ['required', 'string', 'max:50'],
            'orders.*.status'           => ['required', 'string', 'max:50'],
            'orders.*.status_label'     => ['nullable', 'string', 'max:100'],
            'orders.*.payment'          => ['nullable', 'string', 'max:50'],
            'orders.*.total'            => ['nullable', 'numeric'],
            'orders.*.currency'         => ['nullable', 'string', 'max:8'],
            'orders.*.customer_name'    => ['nullable', 'string', 'max:255'],
            'orders.*.customer_email'   => ['nullable', 'string', 'max:255'],
            'orders.*.items'            => ['nullable', 'array', 'max:50'],
            'orders.*.items.*.name'     => ['required', 'string', 'max:255'],
            'orders.*.items.*.quantity' => ['nullable', 'integer', 'min:0', 'max:100000'],
            'orders.*.placed_at'        => ['nullable', 'date'],
            'deleted'                   => ['nullable', 'array', 'max:100'],
            'deleted.*'                 => ['string', 'max:100'],
        ]);

        foreach ($data['orders'] as $o) {
            Order::withoutGlobalScopes()->updateOrCreate(
                ['store_id' => $store->id, 'external_id' => $o['external_id']],
                [
                    'business_id'    => $store->business_id,
                    'number'         => $o['number'],
                    'status'         => $o['status'],
                    'status_label'   => $o['status_label'] ?? ucfirst(str_replace(['_', '-'], ' ', $o['status'])),
                    'payment'        => $o['payment'] ?? null,
                    'total'          => $o['total'] ?? null,
                    'currency'       => $o['currency'] ?? null,
                    'customer_name'  => $o['customer_name'] ?? null,
                    'customer_email' => $o['customer_email'] ?? null,
                    'items'          => array_map(
                        fn ($i) => ['name' => $i['name'], 'quantity' => (int) ($i['quantity'] ?? 1)],
                        $o['items'] ?? []
                    ),
                    'placed_at'      => ! empty($o['placed_at']) ? Carbon::parse($o['placed_at'])->utc() : null,
                ]
            );
        }

        if (! empty($data['deleted'])) {
            Order::withoutGlobalScopes()
                ->where('store_id', $store->id)
                ->whereIn('external_id', $data['deleted'])
                ->delete();
        }

        $store->update(['last_synced_at' => now(), 'status' => 'connected', 'last_error' => null]);

        return response()->json(['saved' => count($data['orders'])]);
    }

    private function storeFromToken(Request $request): ?Store
    {
        $token = $request->bearerToken();

        if (! $token) {
            return null;
        }

        $store = Store::withoutGlobalScopes()
            ->where('platform', 'website')
            ->where('plugin_token_hash', hash('sha256', $token))
            ->first();

        return $store && Business::find($store->business_id)?->hasAccess() ? $store : null;
    }

    private function host(string $url): string
    {
        return preg_replace('/^www\./', '', strtolower((string) parse_url($url, PHP_URL_HOST)));
    }
}