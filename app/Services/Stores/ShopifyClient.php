<?php

namespace App\Services\Stores;

use App\Models\Store;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;
use Illuminate\Support\Carbon;

class ShopifyClient implements StoreClient, ListsOrders
{
    private const LABELS = [
        'unfulfilled'         => 'Being prepared',
        'open'                => 'Being prepared',
        'in_progress'         => 'Being prepared',
        'pending_fulfillment' => 'Being prepared',
        'scheduled'           => 'Scheduled',
        'on_hold'             => 'On hold',
        'partially_fulfilled' => 'Partly shipped',
        'fulfilled'           => 'Shipped',
        'restocked'           => 'Returned',
        'cancelled'           => 'Cancelled',
    ];

    private string $host;
    private array $cred;

    public function __construct(private Store $store)
    {
        $this->host = strtolower((string) parse_url((string) $store->store_url, PHP_URL_HOST));
        $this->cred = $store->credentials ?? [];

        $hasToken = ! empty($this->cred['access_token']);
        $hasPair  = ! empty($this->cred['client_id']) && ! empty($this->cred['client_secret']);

        if (! $hasToken && ! $hasPair) {
            throw new StoreException('The Shopify keys are missing. Edit the store and add the Client ID and Client secret.');
        }

        if (! str_ends_with($this->host, '.myshopify.com')) {
            throw new StoreException('The store address must end with .myshopify.com.');
        }
    }

    public function test(): array
    {
        $data = $this->graphql('{ shop { name } }');

        return ['name' => $data['shop']['name'] ?? $this->host];
    }

    public function findOrder(string $number): ?array
    {
        $id = ltrim(trim($number), '#');

        if (! ctype_digit($id)) {
            return null;
        }

        $warning = null;

        try {
            $data = $this->graphql($this->orderQuery(true), ['q' => "name:#{$id}"]);
        } catch (StoreException $e) {
            if ($e->reason !== 'access_denied') {
                throw $e;
            }

            // Email ki ijazat nahi mili: baaqi maloomat phir bhi dikhate hain
            $data = $this->graphql($this->orderQuery(false), ['q' => "name:#{$id}"]);
            $warning = 'Shopify did not share the customer email with this app, so customers cannot be verified by email yet.';
        }

        // Search kai milte julte orders la sakta hai, is liye number se exact milate hain
        $node = collect($data['orders']['nodes'] ?? [])
            ->first(fn ($n) => preg_replace('/\D/', '', (string) ($n['name'] ?? '')) === $id);

        if (! $node) {
            return null;
        }

        $fulfil = strtolower((string) ($node['displayFulfillmentStatus'] ?? 'unfulfilled'));
        $status = ! empty($node['cancelledAt']) ? 'cancelled' : $fulfil;

        $tracking = [];
        foreach ($node['fulfillments'] ?? [] as $f) {
            foreach ($f['trackingInfo'] ?? [] as $t) {
                $tracking[] = [
                    'company' => $t['company'] ?? null,
                    'number'  => $t['number'] ?? null,
                    'url'     => $t['url'] ?? null,
                ];
            }
        }

        return [
            'number'       => (string) $node['name'],
            'status'       => $status,
            'status_label' => self::LABELS[$status] ?? ucfirst(str_replace('_', ' ', $status)),
            'payment'      => strtolower((string) ($node['displayFinancialStatus'] ?? '')),
            'total'        => $node['totalPriceSet']['shopMoney']['amount'] ?? null,
            'currency'     => $node['totalPriceSet']['shopMoney']['currencyCode'] ?? null,
            'placed_at'    => $node['createdAt'] ?? null,
            'email'        => $node['email'] ?? null,
            'items'        => array_map(
                fn ($i) => ['name' => (string) ($i['name'] ?? ''), 'quantity' => (int) ($i['quantity'] ?? 1)],
                (array) ($node['lineItems']['nodes'] ?? [])
            ),
            'tracking'     => $tracking,
            'warning'      => $warning,
        ];
    }
    public function listOrders(?Carbon $since = null): iterable
    {
        $search = $since ? "updated_at:>'" . $since->copy()->utc()->format('Y-m-d\TH:i:s\Z') . "'" : null;
        $cursor = null;
        $withEmail = true;

        // Ek dafa mein zyada se zyada 80 pages (2000 orders)
        for ($page = 1; $page <= 80; $page++) {
            $variables = ['q' => $search, 'after' => $cursor];

            try {
                $data = $this->graphql($this->listQuery($withEmail), $variables);
            } catch (StoreException $e) {
                if (! $withEmail || $e->reason !== 'access_denied') {
                    throw $e;
                }

                // Email ki ijazat nahi: orders email ke baghair le aate hain
                $withEmail = false;
                $data = $this->graphql($this->listQuery(false), $variables);
            }

            foreach ($data['orders']['nodes'] ?? [] as $n) {
                $status = ! empty($n['cancelledAt'])
                    ? 'cancelled'
                    : strtolower((string) ($n['displayFulfillmentStatus'] ?? 'unfulfilled'));

                yield [
                    'external_id'    => (string) $n['id'],
                    'number'         => (string) $n['name'],
                    'status'         => $status,
                    'status_label'   => self::LABELS[$status] ?? ucfirst(str_replace('_', ' ', $status)),
                    'payment'        => strtolower((string) ($n['displayFinancialStatus'] ?? '')),
                    'total'          => $n['totalPriceSet']['shopMoney']['amount'] ?? null,
                    'currency'       => $n['totalPriceSet']['shopMoney']['currencyCode'] ?? null,
                    'customer_name'  => null,
                    'customer_email' => $n['email'] ?? null,
                    'items'          => array_map(
                        fn ($i) => ['name' => (string) ($i['name'] ?? ''), 'quantity' => (int) ($i['quantity'] ?? 1)],
                        (array) ($n['lineItems']['nodes'] ?? [])
                    ),
                    'placed_at'      => $n['createdAt'] ?? null,
                ];
            }

            if (empty($data['orders']['pageInfo']['hasNextPage'])) {
                break;
            }

            $cursor = $data['orders']['pageInfo']['endCursor'];
        }
    }

    private function listQuery(bool $withEmail): string
    {
        $email = $withEmail ? 'email' : '';

        return <<<GQL
        query (\$q: String, \$after: String) {
          orders(first: 25, after: \$after, query: \$q, sortKey: CREATED_AT, reverse: true) {
            pageInfo { hasNextPage endCursor }
            nodes {
              id
              name
              createdAt
              cancelledAt
              {$email}
              displayFinancialStatus
              displayFulfillmentStatus
              totalPriceSet { shopMoney { amount currencyCode } }
              lineItems(first: 10) { nodes { name quantity } }
            }
          }
        }
        GQL;
    }
    private function orderQuery(bool $withEmail): string
    {
        $email = $withEmail ? 'email' : '';

        return <<<GQL
        query (\$q: String!) {
          orders(first: 5, query: \$q) {
            nodes {
              name
              createdAt
              cancelledAt
              {$email}
              displayFinancialStatus
              displayFulfillmentStatus
              totalPriceSet { shopMoney { amount currencyCode } }
              lineItems(first: 20) { nodes { name quantity } }
              fulfillments(first: 5) { trackingInfo { company number url } }
            }
          }
        }
        GQL;
    }

    private function http(): PendingRequest
    {
        return Http::acceptJson()->timeout(15)->withOptions(['allow_redirects' => false]);
    }

    private function token(bool $fresh = false): string
    {
        if (! empty($this->cred['access_token'])) {
            return (string) $this->cred['access_token'];
        }

        $key = 'shopify-token:' . $this->store->id . ':'
            . substr(hash('sha256', $this->cred['client_id'] . '|' . $this->cred['client_secret']), 0, 16);

        if ($fresh) {
            Cache::forget($key);
        }

        if ($cached = Cache::get($key)) {
            return (string) $cached;
        }

        try {
            $r = $this->http()->asForm()->post("https://{$this->host}/admin/oauth/access_token", [
                'client_id'     => $this->cred['client_id'],
                'client_secret' => $this->cred['client_secret'],
                'grant_type'    => 'client_credentials',
            ]);
        } catch (ConnectionException) {
            throw new StoreException('Could not reach Shopify. Please try again.', 502);
        }

        if (! $r->successful() || empty($r->json('access_token'))) {
            throw new StoreException($this->tokenProblem($r));
        }

        // Token 24 ghante chalta hai; thora pehle naya le lete hain
        $expires = (int) ($r->json('expires_in') ?: 3600);
        Cache::put($key, $r->json('access_token'), now()->addSeconds(max(60, $expires - 300)));

        return (string) $r->json('access_token');
    }

    private function tokenProblem(Response $r): string
    {
        $error = (string) $r->json('error');

        if ($error === 'shop_not_permitted') {
            return 'Shopify does not allow this connection. The app and the store must belong to the same Shopify organization, and the app must be installed on the store.';
        }

        if ($error === 'invalid_client' || in_array($r->status(), [400, 401, 403], true)) {
            return 'Shopify rejected the Client ID or Client secret.';
        }

        return 'Shopify did not give an access token (error ' . $r->status() . ').';
    }

    private function graphql(string $query, array $variables = [], bool $retry = true): array
    {
        try {
            $r = $this->http()->asJson()
                ->withHeaders(['X-Shopify-Access-Token' => $this->token(! $retry)])
                ->post(
                    "https://{$this->host}/admin/api/" . config('services.shopify.api_version') . '/graphql.json',
                    ['query' => $query, 'variables' => (object) $variables]
                );
        } catch (ConnectionException) {
            throw new StoreException('Could not reach Shopify. Please try again.', 502);
        }

        $status = $r->status();

        if ($status === 401) {
            // Token ki meyaad khatam ho gayi ho to ek baar naya le kar dobara koshish
            if ($retry && empty($this->cred['access_token'])) {
                return $this->graphql($query, $variables, false);
            }

            throw new StoreException('Shopify rejected the access token. Check the keys, and that the app is installed on this store.');
        }

        if ($status === 403) {
            throw new StoreException('Shopify blocked the request. Check that the app has the read_orders access scope.');
        }

        if ($status === 404) {
            throw new StoreException('Shopify could not find this store. Check the .myshopify.com address.');
        }

        if (! $r->successful()) {
            throw new StoreException('Shopify returned an error (' . $status . ').', 502);
        }

        $errors = $r->json('errors');

        if (is_array($errors) && $errors !== []) {
            foreach ($errors as $e) {
                if (($e['extensions']['code'] ?? null) === 'ACCESS_DENIED') {
                    throw new StoreException(
                        'Shopify did not allow this app to read that data. In the Dev Dashboard, add the read_orders scope, release a new version and re-install the app. ('
                        . Str::limit((string) ($e['message'] ?? ''), 160) . ')',
                        422,
                        'access_denied'
                    );
                }
            }

            throw new StoreException('Shopify returned an error: ' . Str::limit((string) ($errors[0]['message'] ?? 'unknown'), 200), 502);
        }

        if (is_string($errors) && $errors !== '') {
            throw new StoreException('Shopify returned an error: ' . Str::limit($errors, 200), 502);
        }

        return (array) ($r->json('data') ?? []);
    }
}