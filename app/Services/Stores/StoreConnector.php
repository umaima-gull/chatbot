<?php

namespace App\Services\Stores;

use App\Models\Store;
use Closure;

class StoreConnector
{
    /** Tests mein asli DNS ki jagah apna jawab dene ke liye */
    public static ?Closure $resolver = null;

    public static function for(Store $store): StoreClient
    {
        self::assertSafeHost($store);

        return match ($store->platform) {
            'shopify'     => new ShopifyClient($store),
            'woocommerce' => new WooCommerceClient($store),
                        'custom'      => new CustomClient($store),
            default       => throw new StoreException('Connecting to this type of store is not available yet.'),
        };
    }

    private static function assertSafeHost(Store $store): void
    {
        // Local development (LaraStack ka WordPress) ke liye koi rok nahi
        if (app()->environment('local')) {
            return;
        }

        $host = (string) parse_url((string) $store->store_url, PHP_URL_HOST);
        $ips  = $host === '' ? [] : ((self::$resolver ?? 'gethostbynamel')($host) ?: []);

        if ($ips === []) {
            throw new StoreException('Could not find that website. Check the address.', 502);
        }

        foreach ($ips as $ip) {
            if (! filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
                throw new StoreException('This address points to a private network and cannot be used.');
            }
        }
    }
}