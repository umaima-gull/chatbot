<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Jobs\SyncStoreOrdersJob;
use App\Models\Order;
use App\Models\Store;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class OrderController extends Controller
{
    private const PLATFORMS = ['shopify', 'woocommerce'];

    public function index(Request $request): JsonResponse
    {
        $data = $request->validate([
            'search'   => ['nullable', 'string', 'max:100'],
            'store_id' => ['nullable', 'integer'],
        ]);

        // BusinessScope ki wajah se sirf apne business ke orders aate hain
        $query = Order::with('store:id,name,platform');

        if (! empty($data['store_id'])) {
            $query->where('store_id', $data['store_id']);
        }

        if (! empty($data['search'])) {
            $like = '%' . addcslashes($data['search'], '%_\\') . '%';

            $query->where(fn ($q) => $q->where('number', 'like', $like)
                ->orWhere('customer_name', 'like', $like)
                ->orWhere('customer_email', 'like', $like));
        }

        return response()->json([
            'orders' => $query->orderByDesc('placed_at')->orderByDesc('id')->paginate(20),
                       'stores' => Store::whereIn('platform', [...self::PLATFORMS, 'website'])
                ->get(['id', 'name', 'platform', 'status', 'last_synced_at', 'last_error']),
        ]);
    }

    public function sync(): JsonResponse
    {
        $ids = Store::whereIn('platform', self::PLATFORMS)->where('status', 'connected')->pluck('id');

        if ($ids->isEmpty()) {
            return response()->json(['message' => 'Connect a store first on the Stores page.'], 422);
        }

        $ids->each(fn ($id) => SyncStoreOrdersJob::dispatch($id));

        return response()->json(['stores' => $ids->count()], 202);
    }
}