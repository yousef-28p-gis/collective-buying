<?php

namespace Tests\Feature\CollectiveOrders;

use App\Models\BuyingGroup;
use App\Models\BuyingGroupMember;
use App\Models\CollectiveOrder;
use App\Models\CollectiveProduct;
use App\Models\SupplierProfile;
use App\Models\User;
use App\Services\CollectiveOrders\CollectiveOrderGenerationService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use InvalidArgumentException;
use Tests\TestCase;

class CollectiveOrderGenerationTest extends TestCase
{
    use RefreshDatabase;

    private function createCompletedGroup(): BuyingGroup
    {
        $supplierUser = User::factory()->create();

        $supplier = SupplierProfile::create([
            'user_id' => $supplierUser->id,
            'business_name' => 'Test Supplier',
            'business_type' => 'company',
            'city' => 'Nablus',
            'business_address' => 'Test address',
            'status' => 'approved',
        ]);

        $creator = User::factory()->create();

        $product = CollectiveProduct::create([
            'supplier_id' => $supplier->id,
            'sku' => 'TEST-' . uniqid(),
            'name' => 'Test Product',
            'slug' => 'test-product-' . uniqid(),
            'unit' => 'piece',
            'unit_size' => 1,
            'currency' => 'ILS',
            'minimum_order_quantity' => 1,
            'status' => 'active',
        ]);

        $group = BuyingGroup::create([
            'product_id' => $product->id,
            'created_by' => $creator->id,
            'group_code' => 'TEST-' . strtoupper(uniqid()),
            'title' => 'Test Group',
            'unit_price' => '12.5000',
            'currency' => 'ILS',
            'minimum_quantity' => 5,
            'target_quantity' => 10,
            'maximum_quantity' => 20,
            'reserved_quantity' => 7,
            'starts_at' => now()->subDay(),
            'ends_at' => now()->subHour(),
            'status' => 'completed',
            'closed_at' => now(),
        ]);

        foreach ([3, 4] as $quantity) {
            BuyingGroupMember::create([
                'buying_group_id' => $group->id,
                'user_id' => User::factory()->create()->id,
                'quantity' => $quantity,
                'status' => 'reserved',
                'joined_at' => now()->subDay(),
            ]);
        }

        return $group;
    }

    public function test_generates_one_order_for_each_reserved_member(): void
    {
        $group = $this->createCompletedGroup();

        $result = app(CollectiveOrderGenerationService::class)
            ->generateForCompletedGroup($group->id);

        $this->assertSame(2, $result['created']);
        $this->assertSame(0, $result['existing']);

        $this->assertSame(
            2,
            CollectiveOrder::where('buying_group_id', $group->id)->count()
        );
    }

    public function test_generation_is_idempotent(): void
    {
        $group = $this->createCompletedGroup();

        $service = app(CollectiveOrderGenerationService::class);

        $first = $service->generateForCompletedGroup($group->id);
        $second = $service->generateForCompletedGroup($group->id);

        $this->assertSame(2, $first['created']);
        $this->assertSame(0, $second['created']);
        $this->assertSame(2, $second['existing']);

        $this->assertSame(
            2,
            CollectiveOrder::where('buying_group_id', $group->id)->count()
        );
    }

    public function test_order_amount_uses_group_price_snapshot(): void
    {
        $group = $this->createCompletedGroup();

        app(CollectiveOrderGenerationService::class)
            ->generateForCompletedGroup($group->id);

        $order = CollectiveOrder::where('buying_group_id', $group->id)
            ->orderBy('id')
            ->firstOrFail();

        $this->assertSame('12.5000', $order->unit_price);
        $this->assertSame('37.5000', $order->total);
        $this->assertSame('ILS', $order->currency);
        $this->assertSame('pending_payment', $order->status);

        $this->assertDatabaseHas('collective_order_items', [
            'collective_order_id' => $order->id,
            'quantity' => 3,
            'unit_price' => '12.5000',
            'line_total' => '37.5000',
        ]);
    }

    public function test_does_not_generate_orders_for_open_group(): void
    {
        $group = $this->createCompletedGroup();
        $group->update(['status' => 'open']);

        $this->expectException(InvalidArgumentException::class);

        app(CollectiveOrderGenerationService::class)
            ->generateForCompletedGroup($group->id);
    }

    public function test_does_not_generate_orders_when_reservations_are_insufficient(): void
    {
        $group = $this->createCompletedGroup();

        $group->update([
            'minimum_quantity' => 100,
            'reserved_quantity' => 7,
        ]);

        $this->expectException(InvalidArgumentException::class);

        app(CollectiveOrderGenerationService::class)
            ->generateForCompletedGroup($group->id);
    }
}
