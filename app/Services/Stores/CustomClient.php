<?php

namespace App\Services\Stores;

use App\Models\Store;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Str;

class CustomClient implements StoreClient
{
    private string $base;
    private string $key;

    public function __construct(Store $store)
    {
        $this->base = rtrim((string) $store->store_url, '/');
        $this->key  = (string) (($store->credentials ?? [])['api_key'] ?? '');

        if ($this->key === '') {
            throw new StoreException('The API key is missing. Edit the store and add the same key your website uses.');
        }
    }

    public function test(): array
    {
        $response = $this->request('/api/replio/ping');

        if ($response->status() === 404) {
            throw new StoreException('The Replio API was not found on this website. Check the address and the website routes.');
        }

        $name = $response->json('name');

        if (! $response->successful() || ! is_string($name)) {
            throw new StoreException('The website returned an unexpected answer (error ' . $response->status() . ').', 502);
        }

        return ['name' => Str::limit($name, 100)];
    }

    public function findOrder(string $number): ?array
    {
        $id = ltrim(trim($number), '#');

        if (! ctype_digit($id)) {
            return null;
        }

        $response = $this->request('/api/replio/orders/' . $id);

        if ($response->status() === 404) {
            return null;
        }

        $o = $response->json();

        if (! $response->successful() || ! is_array($o) || empty($o['status'])) {
            throw new StoreException('The website returned an unexpected answer (error ' . $response->status() . ').', 502);
        }

        $status = (string) $o['status'];

        return [
            'number'       => '#' . ltrim((string) ($o['number'] ?? $id), '#'),
            'status'       => $status,
            'status_label' => (string) ($o['status_label'] ?? ucfirst(str_replace(['_', '-'], ' ', $status))),
            'payment'      => (string) ($o['payment'] ?? ''),
            'total'        => $o['total'] ?? null,
            'currency'     => (string) ($o['currency'] ?? ''),
            'placed_at'    => $o['placed_at'] ?? null,
            'email'        => $o['email'] ?? null,
            'items'        => array_map(
                fn ($i) => ['name' => (string) ($i['name'] ?? ''), 'quantity' => (int) ($i['quantity'] ?? 1)],
                array_values((array) ($o['items'] ?? []))
            ),
            'tracking'     => array_values((array) ($o['tracking'] ?? [])),
            'warning'      => null,
        ];
    }

    private function request(string $path): Response
    {
        try {
            $response = Http::acceptJson()
                ->timeout(15)
                ->withOptions(['allow_redirects' => false])
                ->withHeaders(['X-Replio-Key' => $this->key])
                ->get($this->base . $path);
        } catch (ConnectionException) {
            throw new StoreException('Could not reach the website. Check the address and that it is running.', 502);
        }

        $status = $response->status();

        if ($status >= 300 && $status < 400) {
            throw new StoreException('The website address redirects somewhere else. Use its final address.');
        }

        if ($status === 401 || $status === 403) {
            throw new StoreException('The website rejected the API key. Use the same key in both places.');
        }

        return $response;
    }
}