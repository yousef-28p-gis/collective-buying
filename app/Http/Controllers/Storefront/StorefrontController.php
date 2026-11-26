<?php

namespace App\Http\Controllers\Storefront;

use App\Http\Controllers\Controller;
use App\Models\BuyingGroup;
use App\Models\CollectiveProduct;
use App\Models\ProductCategory;
use Illuminate\Support\Facades\Schema;

class StorefrontController extends Controller
{
    public function index()
    {
        $categories = collect();
        $products = collect();
        $groups = collect();

        if (Schema::hasTable('product_categories')) {
            $categories = ProductCategory::query()
                ->where('is_active', true)
                ->whereNull('parent_id')
                ->withCount([
                    'products' => fn ($query) =>
                        $query->where('status', 'active')
                ])
                ->orderBy('sort_order')
                ->orderBy('name')
                ->limit(8)
                ->get();
        }

        if (Schema::hasTable('collective_products')) {
            $products = CollectiveProduct::query()
                ->where('status', 'active')
                ->with([
                    'category',
                    'prices' => fn ($query) => $query
                        ->where('effective_from', '<=', now())
                        ->where(function ($q) {
                            $q->whereNull('effective_until')
                                ->orWhere('effective_until', '>', now());
                        })
                        ->orderByDesc('effective_from'),
                ])
                ->orderByDesc('created_at')
                ->limit(8)
                ->get();
        }

        if (Schema::hasTable('buying_groups')) {
            $groups = BuyingGroup::query()
                ->whereIn('status', ['open', 'active'])
                ->where('starts_at', '<=', now())
                ->where('ends_at', '>', now())
                ->with([
                    'product.category',
                ])
                ->withCount([
                    'members' => fn ($query) =>
                        $query->where('status', 'reserved')
                ])
                ->orderBy('ends_at')
                ->limit(6)
                ->get();
        }

        return view('storefront.home', [
            'categories' => $categories,
            'products' => $products,
            'groups' => $groups,
            'stats' => [
                'products' => $products->count(),
                'groups' => $groups->count(),
                'categories' => $categories->count(),
            ],
        ]);
    }
}
