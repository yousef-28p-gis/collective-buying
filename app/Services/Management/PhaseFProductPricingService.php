<?php

namespace App\Services\Management;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Auth;
use Illuminate\Validation\ValidationException;
use Illuminate\Support\Str;
use RuntimeException;

class PhaseFProductPricingService
{
    private function columns(string $table): array
    {
        if (!Schema::hasTable($table)) {
            throw new RuntimeException("الجدول {$table} غير موجود.");
        }

        return Schema::getColumnListing($table);
    }

    private function firstColumn(array $columns, array $candidates): ?string
    {
        foreach ($candidates as $candidate) {
            if (in_array($candidate, $columns, true)) {
                return $candidate;
            }
        }

        return null;
    }

    private function product(int $productId): object
    {
        $columns = $this->columns('collective_products');

        $product = DB::table('collective_products')
            ->where('id', $productId)
            ->first();

        if (!$product) {
            throw ValidationException::withMessages([
                'product_id' => 'المنتج غير موجود.',
            ]);
        }

        $userId = Auth::id();

        if (!$userId) {
            abort(401);
        }

        // المسؤولون المخولون يستطيعون إدارة جميع المنتجات.
        if (
            Auth::user()?->hasRole('super_admin') ||
            Auth::user()?->hasRole('manager') ||
            Auth::user()?->can('products.manage')
        ) {
            return $product;
        }

        // المورد يستطيع إدارة منتجاته فقط.
        $supplierColumn = $this->firstColumn($columns, [
            'supplier_id',
            'supplier_profile_id',
        ]);

        if (!$supplierColumn) {
            abort(403, 'تعذر التحقق من ملكية المنتج.');
        }

        $supplierId = null;

        if (Schema::hasTable('supplier_profiles')) {
            $supplierColumns = $this->columns('supplier_profiles');

            $ownerColumn = $this->firstColumn($supplierColumns, [
                'user_id',
                'owner_id',
            ]);

            if ($ownerColumn) {
                $supplier = DB::table('supplier_profiles')
                    ->where($ownerColumn, $userId)
                    ->first();

                $supplierId = $supplier?->id;
            }
        }

        if (!$supplierId || (int) $product->{$supplierColumn} !== (int) $supplierId) {
            abort(403, 'لا تملك صلاحية إدارة أسعار هذا المنتج.');
        }

        return $product;
    }

    public function history(int $productId): array
    {
        $this->product($productId);

        $columns = $this->columns('product_prices');

        $productColumn = $this->firstColumn($columns, ['product_id']);

        if (!$productColumn) {
            throw new RuntimeException('جدول الأسعار لا يحتوي على product_id.');
        }

        return DB::table('product_prices')
            ->where($productColumn, $productId)
            ->orderByDesc('id')
            ->limit(200)
            ->get()
            ->map(fn ($row) => (array) $row)
            ->all();
    }

    public function setPrice(
        int $productId,
        float $price,
        string $currency,
        ?string $effectiveFrom = null
    ): array {
        if ($price <= 0 || !is_finite($price)) {
            throw ValidationException::withMessages([
                'price' => 'يجب أن يكون السعر أكبر من صفر.',
            ]);
        }

        $currency = strtoupper(trim($currency));

        if (!in_array($currency, ['ILS', 'USD', 'JOD', 'EUR'], true)) {
            throw ValidationException::withMessages([
                'currency' => 'العملة غير مدعومة.',
            ]);
        }

        return DB::transaction(function () use (
            $productId,
            $price,
            $currency,
            $effectiveFrom
        ) {
            $this->product($productId);

            $columns = $this->columns('product_prices');

            $productColumn = $this->firstColumn($columns, ['product_id']);
            $priceColumn = $this->firstColumn($columns, [
                'price',
                'unit_price',
                'amount',
            ]);
            $currencyColumn = $this->firstColumn($columns, ['currency']);

            if (!$productColumn || !$priceColumn) {
                throw new RuntimeException(
                    'تعذر تحديد أعمدة المنتج والسعر في جدول product_prices.'
                );
            }

            $now = now();
            $data = [
                $productColumn => $productId,
                $priceColumn => number_format($price, 4, '.', ''),
            ];

            if ($currencyColumn) {
                $data[$currencyColumn] = $currency;
            }

            $fromColumn = $this->firstColumn($columns, [
                'effective_from',
                'starts_at',
                'valid_from',
            ]);

            if ($fromColumn) {
                $data[$fromColumn] = $effectiveFrom
                    ? \Illuminate\Support\Carbon::parse($effectiveFrom)
                    : $now;
            }

            $statusColumn = $this->firstColumn($columns, ['status']);

            if ($statusColumn) {
                $data[$statusColumn] = 'active';
            }

            $activeColumn = $this->firstColumn($columns, [
                'is_active',
                'active',
            ]);

            if ($activeColumn) {
                $data[$activeColumn] = true;
            }

            $createdByColumn = $this->firstColumn($columns, [
                'created_by',
                'user_id',
                'created_by_user_id',
            ]);

            if ($createdByColumn) {
                $data[$createdByColumn] = Auth::id();
            }

            if (in_array('created_at', $columns, true)) {
                $data['created_at'] = $now;
            }

            if (in_array('updated_at', $columns, true)) {
                $data['updated_at'] = $now;
            }

            // إغلاق السعر السابق دون حذفه، للمحافظة على التاريخ.
            $endColumn = $this->firstColumn($columns, [
                'effective_until',
                'ends_at',
                'valid_until',
            ]);

            $oldQuery = DB::table('product_prices')
                ->where($productColumn, $productId);

            if ($statusColumn) {
                $oldQuery->where($statusColumn, 'active');
            } elseif ($activeColumn) {
                $oldQuery->where($activeColumn, true);
            }

            $oldPrices = $oldQuery->get();

            foreach ($oldPrices as $oldPrice) {
                $oldId = $oldPrice->id ?? null;

                if (!$oldId) {
                    continue;
                }

                $update = [];

                if ($endColumn) {
                    $update[$endColumn] = $now;
                }

                if ($statusColumn) {
                    $update[$statusColumn] = 'expired';
                }

                if ($activeColumn) {
                    $update[$activeColumn] = false;
                }

                if (in_array('updated_at', $columns, true)) {
                    $update['updated_at'] = $now;
                }

                if ($update) {
                    DB::table('product_prices')->where('id', $oldId)->update($update);
                }
            }

            $id = DB::table('product_prices')->insertGetId($data);

            // تسجيل العملية في سجل التدقيق إن كان متاحاً.
            if (Schema::hasTable('audit_logs')) {
                $auditColumns = $this->columns('audit_logs');

                $audit = [];

                if (in_array('actor_id', $auditColumns, true)) {
                    $audit['actor_id'] = Auth::id();
                }

                if (in_array('event', $auditColumns, true)) {
                    $audit['event'] = 'product_price_changed';
                }

                if (in_array('auditable_type', $auditColumns, true)) {
                    $audit['auditable_type'] = 'product_price';
                }

                if (in_array('auditable_id', $auditColumns, true)) {
                    $audit['auditable_id'] = $id;
                }

                if (in_array('new_values', $auditColumns, true)) {
                    $audit['new_values'] = json_encode([
                        'product_id' => $productId,
                        'price' => $price,
                        'currency' => $currency,
                    ], JSON_UNESCAPED_UNICODE);
                }

                if (in_array('created_at', $auditColumns, true)) {
                    $audit['created_at'] = $now;
                }

                if ($audit) {
                    DB::table('audit_logs')->insert($audit);
                }
            }

            return [
                'id' => $id,
                'product_id' => $productId,
                'price' => $price,
                'currency' => $currency,
                'created_at' => $now->toDateTimeString(),
            ];
        });
    }
}
