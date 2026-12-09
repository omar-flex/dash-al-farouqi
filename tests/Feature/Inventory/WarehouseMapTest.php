<?php

namespace Tests\Feature\Inventory;

use App\Models\EnterRequestStatus;
use App\Models\OutboundStatus;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class WarehouseMapTest extends TestCase
{
    use RefreshDatabase;

    public function test_map_reports_ledger_balances_and_capped_occupancy_per_line(): void
    {
        $this->signInForReport();
        $ids = $this->seedWarehouse();

        $response = $this->getJson(route('dashboard.warehouse-map.data'))->assertOk();

        // Draft inbound, draft outbound and fully released stock are ignored; the stale
        // remaining_quantity column (999) is never trusted.
        $response->assertJsonPath('summary', [
            'warehouses' => 2,
            'capacity' => 158,
            'occupied' => 48,   // 38 in the shared line + the over-full line capped at its capacity of 10
            'volume' => 88,
            'quantity' => 29,
            'items' => 3,
            'lines_total' => 4,
            'lines_used' => 2,
            'lines_over' => 1,
            'products' => 2,
            'customers' => 2,
        ]);

        $warehouses = $response->json('warehouses');
        $this->assertSame(['W-01', 'W-02'], array_column($warehouses, 'code'));
        $this->assertSame([], $warehouses[1]['locations']);

        // Natural order (L2 before L10), sides taken from the location position.
        $locations = $warehouses[0]['locations'];
        $this->assertSame(['L2', 'L10', 'R1'], array_column($locations, 'code'));
        $this->assertSame(['L', 'L', 'R'], array_column($locations, 'side'));
        $this->assertSame(['C1', 'C2'], array_column($locations[0]['lines'], 'code'));

        $this->assertEquals([
            'id' => $ids['shared_line'], 'code' => 'C1', 'name' => null, 'category' => 'dry', 'capacity' => 64,
            'in_scope' => true, 'items' => 2, 'products' => 2, 'quantity' => 19, 'volume' => 38,
        ], $locations[0]['lines'][0]);
        $this->assertSame(0, $locations[0]['lines'][1]['items']);
        $this->assertEquals(50, $locations[2]['lines'][0]['volume']);
        $this->assertSame(1, $warehouses[0]['lines_over']);
    }

    public function test_filters_scope_the_stock_and_the_capacity(): void
    {
        $this->signInForReport();
        $ids = $this->seedWarehouse();
        $summary = fn (array $filters) => $this->getJson(route('dashboard.warehouse-map.data', $filters))->assertOk()->json('summary');

        $customer = $summary(['customer_id' => $ids['customer']]);
        $this->assertEquals([25, 2, 1, 1], [$customer['quantity'], $customer['items'], $customer['products'], $customer['customers']]);

        $this->getJson(route('dashboard.warehouse-map.data', ['product_id' => $ids['other_product']]))
            ->assertOk()
            ->assertJsonPath('summary.quantity', 4)
            ->assertJsonPath('product', ['id' => $ids['other_product'], 'text' => 'Cable drum']);

        // Free text matches the barcode, the batch and the inbound number, and treats % literally.
        $this->assertEquals(25, $summary(['q' => 'ABC'])['quantity']);
        $this->assertEquals(4, $summary(['q' => 'IN-OTHER'])['quantity']);
        $this->assertEquals(10, $summary(['q' => 'LOT-OVER'])['quantity']);
        $this->assertEquals(0, $summary(['q' => '%'])['quantity']);

        // A storage type keeps every line on the map but only counts its own lines.
        $cold = $this->getJson(route('dashboard.warehouse-map.data', ['category_id' => $ids['cold']]))->assertOk();
        $cold->assertJsonPath('summary.lines_total', 1)
            ->assertJsonPath('summary.capacity', 64)
            ->assertJsonPath('summary.quantity', 0)
            ->assertJsonPath('warehouses.0.locations.0.lines.0.in_scope', false)
            ->assertJsonPath('warehouses.0.locations.0.lines.1.in_scope', true);

        $empty = $summary(['warehouse_id' => $ids['empty_warehouse']]);
        $this->assertEquals([1, 0, 0], [$empty['warehouses'], $empty['lines_total'], $empty['quantity']]);

        $this->getJson(route('dashboard.warehouse-map.data', ['customer_id' => 999999]))
            ->assertUnprocessable()->assertJsonValidationErrors('customer_id');
    }

    public function test_line_lists_its_stock_and_the_product_picker_only_offers_stock_on_hand(): void
    {
        $this->signInForReport();
        $ids = $this->seedWarehouse();

        $line = $this->getJson(route('dashboard.warehouse-map.line', $ids['shared_line']))
            ->assertOk()
            ->assertJsonPath('total', 2)
            ->assertJsonPath('next_page', null);

        $this->assertEquals([
            'product' => 'Control panel', 'barcode' => 'ABC-1', 'unit' => 'Pallet', 'customer' => 'First customer',
            'inbound' => 'IN-FIRST', 'inbound_date' => '2026-03-01', 'batch' => 'LOT-01', 'level' => '2', 'pallet' => '7',
            'received' => 20, 'on_hand' => 15, 'volume' => 30,
        ], collect($line->json('items.0'))->except('id')->all());
        // No warehouse CPM recorded, so the declared CPM is used for the volume.
        $this->assertEquals([4, 8], [$line->json('items.1.on_hand'), $line->json('items.1.volume')]);

        $this->getJson(route('dashboard.warehouse-map.line', [$ids['shared_line'], 'customer_id' => $ids['other_customer']]))
            ->assertOk()
            ->assertJsonPath('total', 1)
            ->assertJsonPath('items.0.inbound', 'IN-OTHER');

        $products = fn (array $filters) => array_column(
            $this->getJson(route('dashboard.warehouse-map.products', $filters))->assertOk()->json('results'),
            'text',
        );
        // "Released part" has no balance left, so it is never offered.
        $this->assertSame(['Cable drum', 'Control panel · ABC-1'], $products([]));
        $this->assertSame(['Control panel · ABC-1'], $products(['customer_id' => $ids['customer']]));
        $this->assertSame(['Cable drum'], $products(['q' => 'drum']));
    }

    public function test_dashboard_shows_the_map_only_with_the_report_permission(): void
    {
        $this->get(route('dashboard.warehouse-map.data'))->assertRedirect(route('login'));

        $ids = $this->seedWarehouse();

        $this->actingAs(User::factory()->create());
        $this->getJson(route('dashboard.warehouse-map.data'))->assertForbidden();
        $this->getJson(route('dashboard.warehouse-map.products'))->assertForbidden();
        $this->getJson(route('dashboard.warehouse-map.line', $ids['shared_line']))->assertForbidden();
        $this->get(route('dashboard'))->assertOk()->assertDontSee('id="warehouse-map"', false);

        $customer = User::factory()->create();
        $customer->assignRole(Role::findOrCreate('customer'));
        $this->actingAs($customer)->get(route('dashboard'))->assertOk()->assertDontSee('id="warehouse-map"', false);

        $this->signInForReport();
        $response = $this->get(route('dashboard'))
            ->assertOk()
            ->assertSee('id="warehouse-map"', false)
            ->assertSee('Warehouse map')
            ->assertSee('assets/js/custom/apps/warehouse-map/warehouse-map.js', false)
            ->assertSee('First customer')
            ->assertDontSee('Idle customer');

        $this->assertSame(['W-01', 'W-02'], $response->viewData('warehouseMap')['warehouses']->pluck('code')->all());
    }

    private function signInForReport(): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::findOrCreate('warehouses_report'));
        $this->actingAs($user);
    }

    /** @return array<string, int> */
    private function seedWarehouse(): array
    {
        foreach ([EnterRequestStatus::DRAFT, EnterRequestStatus::VALIDATION, EnterRequestStatus::APPROVED] as $status) {
            DB::table('enter_request_statuses')->insert(['id' => $status, 'name' => 'Inbound '.$status]);
        }
        foreach ([OutboundStatus::DRAFT, OutboundStatus::APPROVED] as $status) {
            DB::table('outbound_statuses')->insert(['id' => $status, 'name' => 'Outbound '.$status]);
        }

        $dry = DB::table('storage_categories')->insertGetId(['name' => 'dry']);
        $cold = DB::table('storage_categories')->insertGetId(['name' => 'cold']);
        $emptyWarehouse = DB::table('warehouses')->insertGetId(['code' => 'W-02', 'name' => 'Empty hall']);
        $warehouse = DB::table('warehouses')->insertGetId(['code' => 'W-01', 'name' => 'Main hall']);

        $location = fn (string $code, string $side) => DB::table('warehouse_locations')
            ->insertGetId(['code' => $code, 'position' => $side, 'warehouse_id' => $warehouse]);
        $line = fn (int $location, string $code, float $capacity, int $category) => DB::table('location_lines')
            ->insertGetId(['code' => $code, 'capacity' => $capacity, 'category_id' => $category, 'location_id' => $location]);

        $far = $location('L10', 'L');
        $near = $location('L2', 'L');
        $right = $location('R1', 'R');
        $line($far, 'C1', 20, $dry);
        $coldLine = $line($near, 'C2', 64, $cold);
        $sharedLine = $line($near, 'C1', 64, $dry);
        $smallLine = $line($right, 'C1', 10, $dry);

        $unit = DB::table('unit_measures')->insertGetId(['name' => 'Pallet']);
        $product = DB::table('products')->insertGetId(['name' => 'Control panel', 'barcode' => 'ABC-1', 'unit_measure_id' => $unit]);
        $otherProduct = DB::table('products')->insertGetId(['name' => 'Cable drum']);
        $releasedProduct = DB::table('products')->insertGetId(['name' => 'Released part']);
        $customer = DB::table('customers')->insertGetId(['name' => 'First customer']);
        $otherCustomer = DB::table('customers')->insertGetId(['name' => 'Second customer']);
        DB::table('customers')->insert(['name' => 'Idle customer']);

        $first = $this->stock($product, $customer, $sharedLine, 'IN-FIRST', 20, ['cpm' => 10, 'cpm_capacity' => 40, 'level' => '2', 'pallet' => '7']);
        $this->outbound($first, 5);
        $this->outbound($first, 9, OutboundStatus::DRAFT);
        $this->stock($otherProduct, $otherCustomer, $sharedLine, 'IN-OTHER', 4, ['cpm' => 8], EnterRequestStatus::VALIDATION);
        $this->stock($product, $customer, $smallLine, 'IN-OVER', 10, ['cpm_capacity' => 50, 'batch_number' => 'LOT-OVER']);
        $this->stock($product, $customer, $coldLine, 'IN-DRAFT', 90, ['cpm_capacity' => 90], EnterRequestStatus::DRAFT);
        $this->outbound($this->stock($releasedProduct, $customer, $coldLine, 'IN-RELEASED', 6, ['cpm_capacity' => 6]), 6);

        return [
            'warehouse' => $warehouse,
            'empty_warehouse' => $emptyWarehouse,
            'shared_line' => $sharedLine,
            'cold' => $cold,
            'customer' => $customer,
            'other_customer' => $otherCustomer,
            'product' => $product,
            'other_product' => $otherProduct,
        ];
    }

    private function stock(int $product, int $customer, int $line, string $reference, float $quantity, array $attributes = [], int $status = EnterRequestStatus::APPROVED): int
    {
        $inbound = DB::table('enter_requests')->insertGetId([
            'date' => '2026-03-01', 'bound_number' => $reference, 'status_id' => $status, 'customer_id' => $customer,
        ]);

        return DB::table('warehouse_items')->insertGetId($attributes + [
            'product_id' => $product, 'enter_request_id' => $inbound, 'location_line_id' => $line,
            'quantity' => $quantity, 'remaining_quantity' => 999, 'batch_number' => 'LOT-01',
        ]);
    }

    private function outbound(int $stock, float $quantity, int $status = OutboundStatus::APPROVED): void
    {
        $outbound = DB::table('outbounds')->insertGetId([
            'enter_request_id' => DB::table('warehouse_items')->where('id', $stock)->value('enter_request_id'),
            'date' => '2026-03-10', 'status_id' => $status,
        ]);
        DB::table('outbound_warehouse_items')->insert(['outbound_id' => $outbound, 'warehouse_item_id' => $stock, 'quantity' => $quantity]);
    }
}
