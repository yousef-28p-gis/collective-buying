<?php

namespace App\Services\Products;

use App\Models\CollectiveProduct;
use App\Models\ProductCategory;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;
use InvalidArgumentException;

class ProductCatalogService
{
    public function createCategory(array $data): ProductCategory
    {
        $name = trim((string) ($data['name'] ?? ''));

        if ($name === '') {
            throw new InvalidArgumentException('Category name is required.');
        }

        return ProductCategory::create([
            'parent_id' => $data['parent_id'] ?? null,
            'name' => $name,
            'slug' => $data['slug'] ?? Str::slug($name) . '-' . Str::lower(Str::random(6)),
            'description' => $data['description'] ?? null,
            'is_active' => true,
        ]);
    }

    public function createProduct(array $data): CollectiveProduct
    {
        if (empty($data['supplier_id']) ||
            empty($data['sku']) ||
            empty($data['name'])) {
            throw new InvalidArgumentException('Supplier, SKU and name are required.');
        }

        return DB::transaction(function () use ($data) {
            return CollectiveProduct::create([
                'category_id' => $data['category_id'] ?? null,
                'supplier_id' => $data['supplier_id'],
                'sku' => $data['sku'],
                'name' => $data['name'],
                'slug' => $data['slug'] ??
                    Str::slug($data['name']) . '-' . Str::lower(Str::random(6)),
                'description' => $data['description'] ?? null,
                'unit' => $data['unit'] ?? 'piece',
                'unit_size' => $data['unit_size'] ?? 1,
                'currency' => $data['currency'] ?? 'ILS',
                'minimum_order_quantity' => $data['minimum_order_quantity'] ?? 1,
                'maximum_order_quantity' => $data['maximum_order_quantity'] ?? null,
                'specifications' => $data['specifications'] ?? [],
                'status' => 'draft',
            ]);
        });
    }

    public function publish(int $productId): CollectiveProduct
    {
        return DB::transaction(function () use ($productId) {
            $product = CollectiveProduct::query()
                ->lockForUpdate()
                ->findOrFail($productId);

            if ($product->supplier?->status !== 'approved') {
                throw new InvalidArgumentException(
                    'Only approved suppliers can publish products.'
                );
            }

            if (!$product->prices()->whereNull('effective_until')->exists()) {
                throw new InvalidArgumentException(
                    'An active price is required before publication.'
                );
            }

            $product->status = 'active';
            $product->save();

            return $product->refresh();
        });
    }
}
