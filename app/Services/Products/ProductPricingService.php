<?php

namespace App\Services\Products;

use App\Models\CollectiveProduct;
use App\Models\ProductPrice;
use Illuminate\Support\Facades\DB;
use InvalidArgumentException;

class ProductPricingService
{
    public function setPrice(
        int $productId,
        string $price,
        string $currency = 'ILS',
        int $minimumQuantity = 1,
        ?int $actorId = null,
        ?string $reason = null
    ): ProductPrice {
        if (!is_numeric($price) || (float) $price <= 0) {
            throw new InvalidArgumentException('Price must be positive.');
        }

        if (!preg_match('/^[A-Z]{3}$/', $currency)) {
            throw new InvalidArgumentException('Invalid currency.');
        }

        if ($minimumQuantity < 1) {
            throw new InvalidArgumentException('Minimum quantity must be positive.');
        }

        return DB::transaction(function () use (
            $productId,
            $price,
            $currency,
            $minimumQuantity,
            $actorId,
            $reason
        ) {
            $product = CollectiveProduct::query()
                ->lockForUpdate()
                ->findOrFail($productId);

            $now = now();

            ProductPrice::query()
                ->where('product_id', $product->id)
                ->whereNull('effective_until')
                ->where('effective_from', '<=', $now)
                ->update(['effective_until' => $now]);

            return ProductPrice::create([
                'product_id' => $product->id,
                'unit_price' => $price,
                'currency' => $currency,
                'minimum_quantity' => $minimumQuantity,
                'effective_from' => $now,
                'created_by' => $actorId,
                'change_reason' => $reason,
            ]);
        });
    }

    public function currentPrice(int $productId): ?ProductPrice
    {
        return ProductPrice::query()
            ->where('product_id', $productId)
            ->where('effective_from', '<=', now())
            ->where(function ($query) {
                $query->whereNull('effective_until')
                    ->orWhere('effective_until', '>', now());
            })
            ->orderByDesc('effective_from')
            ->first();
    }
}
