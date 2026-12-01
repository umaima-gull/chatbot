<?php

namespace App\Services\Stores;

use App\Models\Store;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Throwable;
use Illuminate\Support\Carbon;

class WooCommerceClient implements StoreClient, ListsOrders
{
    private const LABELS = [
        'pending'        => 'Waiting for payment',
        'processing'     => 'Being prepared',
        'on-hold'        => 'On hold',
        'completed'      => 'Completed',
        'cancelled'      => 'Cancelled',
        'refunded'       => 'Refunded',
        'failed'         => 'Payment failed',
        'checkout-draft' => 'Draft',
    ];

    private string $base;
    private string $key;
    private string $secret;

    public function __construct(Store $store)
    {
        $c = $store->credentials ?? [];

        $this->base   = rtrim((string) $store->store_url, '/');
        $this->key    = (string) ($c['consumer_key'] ?? '');
        $this->secret = (string) ($c['consumer_secret'] ?? '');

        if ($this->key === '' || $this->secret === '') {
            throw new StoreException('The WooCommerce keys are missing. Edit the store and add both keys.');
        }
    }

    public function test(): array
    {
        $response = $this->request('/wp-json/wc/v3/orders', ['per_page' => 1]);

        if ($response->status() === 404) {
            throw new StoreException('WooCommerce was not found at this address. Make sure the WooCommerce plugin is installed and active, and that Settings > Permalinks is set to "Post name".');
        }

        if (! $response->successful()) {
            throw new StoreException('WooCommerce returned an unexpected answer (error ' . $response->status() . ').', 502);
        }

        return ['name' => $this->siteName()];
    }

    public function findOrder(string $number): ?array
    {
        $id = ltrim(trim($number), '#');

        // WooCommerce mein order number aam taur par order ID hi hota hai
        if (! ctype_digit($id)) {
            return null;
        }

        $response = $this->request('/wp-json/wc/v3/orders/' . $id);

        if ($response->status() === 404) {
            return null;
        }

        if (! $response->successful()) {
            throw new StoreException('WooCommerce returned an unexpected answer (error ' . $response->status() . ').', 502);
        }

        $o = (array) $response->json();
        $status = (string) ($o['status'] ?? 'unknown');

        return [
            'number'       => '#' . ($o['number'] ?? $id),
            'status'       => $status,
            'status_label' => self::LABELS[$status] ?? ucfirst(str_replace('-', ' ', $status)),
            'payment'      => ! empty($o['date_paid']) ? 'paid' : 'unpaid',
            'total'        => $o['total'] ?? null,
            'currency'     => $o['currency'] ?? null,
            'placed_at'    => ! empty($o['date_created_gmt']) ? $o['date_created_gmt'] . 'Z' : null,
            'email'        => $o['billing']['email'] ?? null,
            'items'        => array_map(
                fn ($i) => ['name' => (string) ($i['name'] ?? ''), 'quantity' => (int) ($i['quantity'] ?? 1)],
                (array) ($o['line_items'] ?? [])
            ),
            'tracking'     => [],
            'warning'      => null,
        ];
    }
    public function listOrders(?Carbon $since = null): iterable
    {
        // Ek dafa mein zyada se zyada 20 pages (2000 orders)
        for ($page = 1; $page <= 20; $page++) {
            $query = ['per_page' => 100, 'page' => $page, 'orderby' => 'date', 'order' => 'desc'];

            if ($since) {
                $query['modified_after'] = $since->copy()->utc()->format('Y-m-d\TH:i:s');
                $query['dates_are_gmt'] = 'true';
            }

            $response = $this->request('/wp-json/wc/v3/orders', $query);

            if (! $response->successful() || ! is_array($response->json())) {
                throw new StoreException('WooCommerce returned an unexpected answer (error ' . $response->status() . ').', 502);
            }

            $orders = $response->json();

            foreach ($orders as $o) {
                $status = (string) ($o['status'] ?? 'unknown');
                $name = trim(($o['billing']['first_name'] ?? '') . ' ' . ($o['billing']['last_name'] ?? ''));

                yield [
                    'external_id'    => (string) $o['id'],
                    'number'         => '#' . ($o['number'] ?? $o['id']),
                    'status'         => $status,
                    'status_label'   => self::LABELS[$status] ?? ucfirst(str_replace('-', ' ', $status)),
                    'payment'        => ! empty($o['date_paid']) ? 'paid' : 'unpaid',
                    'total'          => $o['total'] ?? null,
                    'currency'       => $o['currency'] ?? null,
                    'customer_name'  => $name !== '' ? $name : null,
                    'customer_email' => ($o['billing']['email'] ?? '') ?: null,
                    'items'          => array_map(
                        fn ($i) => ['name' => (string) ($i['name'] ?? ''), 'quantity' => (int) ($i['quantity'] ?? 1)],
                        (array) ($o['line_items'] ?? [])
                    ),
                    'placed_at'      => ! empty($o['date_created_gmt']) ? $o['date_created_gmt'] . 'Z' : null,
                ];
            }

            if (count($orders) < 100) {
                break;
            }
        }
    }
    private function siteName(): string
    {
        try {
            $name = Http::acceptJson()->timeout(10)->withOptions(['allow_redirects' => false])
                ->get($this->base . '/wp-json')->json('name');
        } catch (Throwable) {
            $name = null;
        }

        return is_string($name) && $name !== ''
            ? Str::limit($name, 100)
            : (string) parse_url($this->base, PHP_URL_HOST);
    }

    private function request(string $path, array $query = []): Response
    {
        $url  = $this->base . $path;
        $http = Http::acceptJson()->timeout(15)->withOptions(['allow_redirects' => false]);

        try {
            // HTTPS par Basic Auth, HTTP par WooCommerce sirf OAuth 1.0a maanta hai
            $response = str_starts_with($this->base, 'https://')
                ? $http->withBasicAuth($this->key, $this->secret)->get($url, $query)
                : $http->get($url, $this->signed('GET', $url, $query));
        } catch (ConnectionException) {
            throw new StoreException('Could not reach the store. Check the address and that the site is running.', 502);
        }

        $status = $response->status();

        if ($status >= 300 && $status < 400) {
            throw new StoreException('The store address redirects somewhere else. Use its final address, for example the https:// version.');
        }

        if ($status === 401 || $status === 403) {
            $why = $response->json('message');

            throw new StoreException(
                'WooCommerce rejected the keys. Check that they are correct and have Read permission.'
                . (is_string($why) && $why !== '' ? ' (' . Str::limit($why, 160) . ')' : '')
            );
        }

        if ($status >= 500) {
            throw new StoreException('The store had an internal error (' . $status . '). Please try again.', 502);
        }

        return $response;
    }

    /** OAuth 1.0a (one-legged) signature, jaisa WooCommerce ke docs mein hai */
    private function signed(string $method, string $url, array $query): array
    {
        $params = $query + [
            'oauth_consumer_key'     => $this->key,
            'oauth_timestamp'        => (string) time(),
            'oauth_nonce'            => bin2hex(random_bytes(12)),
            'oauth_signature_method' => 'HMAC-SHA256',
        ];

        $encoded = [];
        foreach ($params as $k => $v) {
            $encoded[rawurlencode((string) $k)] = rawurlencode((string) $v);
        }
        ksort($encoded, SORT_STRING);

        $pairs = [];
        foreach ($encoded as $k => $v) {
            $pairs[] = $k . '=' . $v;
        }

        $base = strtoupper($method) . '&' . rawurlencode($url) . '&' . rawurlencode(implode('&', $pairs));

        $params['oauth_signature'] = base64_encode(
            hash_hmac('sha256', $base, rawurlencode($this->secret) . '&', true)
        );

        return $params;
    }
}