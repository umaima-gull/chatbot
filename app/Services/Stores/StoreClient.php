<?php

namespace App\Services\Stores;

interface StoreClient
{
    /** Chabiyan sahi hain ya nahi. Dukaan ka naam wapas karta hai, warna StoreException phenkta hai. */
    public function test(): array;

    /**
     * Order number se order. Na mile to null.
     * Shakal: number, status, status_label, payment, total, currency, placed_at, email, items, tracking, warning
     */
    public function findOrder(string $number): ?array;
}