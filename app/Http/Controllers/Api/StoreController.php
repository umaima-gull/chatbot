<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Validation\Rule;

class StoreController extends Controller
{
    private const CREDENTIAL_FIELDS = [
        'shopify'     => ['access_token'],
        'woocommerce' => ['consumer_key', 'consumer_secret'],
        'custom'      => ['api_key', 'webhook_secret'],
    ];

    public function index(): JsonResponse
    {
        return response()->json(
            Store::latest()->get()->map(fn (Store $s) => $this->present($s))->values()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $platform = $request->validate([
            'platform' => ['required', Rule::in(array_keys(self::CREDENTIAL_FIELDS))],
        ])['platform'];

        $data = $request->validate(array_merge([
            'name'      => ['required', 'string', 'max:100'],
            'store_url' => $this->urlRules($platform, true),
        ], $this->credentialRules($platform, true)));

        $store = Store::create([
            'platform'    => $platform,
            'name'        => $data['name'],
            'store_url'   => rtrim($data['store_url'], '/'),
            'credentials' => $this->pickCredentials($platform, $data['credentials'] ?? []),
            'status'      => 'pending',
        ]);

        return response()->json($this->present($store), 201);
    }

    public function update(Request $request, int $id): JsonResponse
    {
        $store = Store::findOrFail($id); // dusre business ka 404
        $platform = $store->platform;    // platform badla nahi ja sakta, credentials ki shakal alag hoti hai

        $data = $request->validate(array_merge([
            'name'      => ['sometimes', 'string', 'max:100'],
            'store_url' => $this->urlRules($platform, false),
        ], $this->credentialRules($platform, false)));

        $attrs = Arr::only($data, ['name', 'store_url']);

        if (isset($attrs['store_url'])) {
            $attrs['store_url'] = rtrim($attrs['store_url'], '/');
        }

        // Sirf wahi keys badalti hain jo bheji gayi hon, baaqi purani rehti hain
        if (! empty($data['credentials'])) {
            $incoming = $this->pickCredentials($platform, $data['credentials']);

            if ($incoming !== []) {
                $attrs['credentials'] = array_merge($store->credentials ?? [], $incoming);
            }
        }

        // Chabi ya URL badli to pehle wala "connected" bharosa khatam
        $urlChanged = isset($attrs['store_url']) && $attrs['store_url'] !== $store->store_url;
        if (isset($attrs['credentials']) || $urlChanged) {
            $attrs['status'] = 'pending';
        }

        $store->update($attrs);

        return response()->json($this->present($store->fresh()));
    }

    public function destroy(int $id): JsonResponse
    {
        Store::findOrFail($id)->delete();

        return response()->json(['message' => 'Store delete ho gaya.']);
    }

    private function present(Store $store): array
    {
        // credentials model mein hidden hain; yahan sirf keys ke naam dikhate hain, values kabhi nahi
        return array_merge($store->toArray(), [
            'credentials_set' => array_keys($store->credentials ?? []),
        ]);
    }

    private function pickCredentials(string $platform, array $input): array
    {
        $picked = Arr::only($input, self::CREDENTIAL_FIELDS[$platform]);

        return array_filter($picked, fn ($v) => is_string($v) && $v !== '');
    }

    private function credentialRules(string $platform, bool $creating): array
    {
        $needed = $creating && $platform !== 'custom';

        $rules = ['credentials' => [$needed ? 'required' : 'sometimes', 'array']];

        foreach (self::CREDENTIAL_FIELDS[$platform] as $field) {
            $rules["credentials.$field"] = $needed
                ? ['required', 'string', 'max:255']
                : ['sometimes', 'nullable', 'string', 'max:255'];
        }

        return $rules;
    }

    private function urlRules(string $platform, bool $creating): array
    {
        return [
            $creating ? 'required' : 'sometimes',
            'string',
            'max:255',
            'url:https',
            function (string $attribute, mixed $value, \Closure $fail) use ($platform) {
                $host = strtolower((string) parse_url($value, PHP_URL_HOST));

                if (! $this->isPublicHost($host)) {
                    $fail('Store ka URL public internet ka https address hona chahiye.');

                    return;
                }

                if ($platform === 'shopify' && ! str_ends_with($host, '.myshopify.com')) {
                    $fail('Shopify store ka URL "xxxx.myshopify.com" wala hona chahiye.');
                }
            },
        ];
    }

    private function isPublicHost(string $host): bool
    {
        if ($host === '' || $host === 'localhost'
            || str_ends_with($host, '.localhost')
            || str_ends_with($host, '.local')
            || str_ends_with($host, '.internal')) {
            return false;
        }

        $ip = trim($host, '[]');

        if (filter_var($ip, FILTER_VALIDATE_IP)) {
            return (bool) filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
        }

        return str_contains($host, '.');
    }
}