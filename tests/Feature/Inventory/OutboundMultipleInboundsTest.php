<?php

namespace Tests\Feature\Inventory;

use App\Models\EnterRequest;
use App\Models\Outbound;
use App\Models\OutboundCar;
use App\Models\OutboundStatus;
use App\Models\OutboundWarehouseItems;
use App\Models\WarehouseItems;
use App\Services\Inventory\OutboundInventoryService;
use Illuminate\Auth\GenericUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;
use Tests\TestCase;

/**
 * One outbound declaration releasing stock from several inbound declarations.
 */
class OutboundMultipleInboundsTest extends TestCase
{
    private const CUSTOMER = 1;

    private const OTHER_CUSTOMER = 2;

    protected function setUp(): void
    {
        parent::setUp();

        $this->createSchema();
        Storage::fake('public');
        $this->actingAs(new MultipleInboundsUser(['id' => 1, 'name' => 'Operations']));

        // Inbounds 10 and 11 belong to the same customer, 12 to another one.
        DB::table('enter_requests')->insert([
            ['id' => 10, 'bound_number' => 'IN-10', 'customer_id' => self::CUSTOMER, 'gross_weight' => 1000, 'cpm' => 10, 'cpm_weight_ration' => 0.01, 'cpm_weight_ration_wh' => 0.02],
            ['id' => 11, 'bound_number' => 'IN-11', 'customer_id' => self::CUSTOMER, 'gross_weight' => 3000, 'cpm' => 90, 'cpm_weight_ration' => 0.03, 'cpm_weight_ration_wh' => 0.04],
            ['id' => 12, 'bound_number' => 'IN-12', 'customer_id' => self::OTHER_CUSTOMER, 'gross_weight' => 500, 'cpm' => 5, 'cpm_weight_ration' => 0.01, 'cpm_weight_ration_wh' => 0.01],
        ]);
    }

    public function test_an_outbound_is_stored_against_several_inbounds_of_one_customer(): void
    {
        $response = $this->postJson(route('operation-management.outbounds.store'), $this->formData([
            'enter_request_ids' => [11, 10],
            'gross_weight' => 200,
        ]));

        $response->assertOk()->assertJsonPath('status', 200);

        $outbound = Outbound::query()->firstOrFail();
        $this->assertSame(11, (int) $outbound->enter_request_id, 'The first selected inbound is the primary one.');
        $this->assertSame([11, 10], $outbound->enterRequestIds());
        $this->assertSame(['IN-11', 'IN-10'], $outbound->EnterRequests->pluck('bound_number')->all());
        // Combined CPM per kilogram of both inbounds: (10 + 90) / (1000 + 3000) * 200 = 5.
        $this->assertSame(5.0, (float) $outbound->cpm_result);
        // The outbound is found through either of its inbounds, and not through an unrelated one.
        foreach ([10 => 1, 11 => 1, 12 => 0] as $inboundId => $expected) {
            $this->assertSame($expected, Outbound::query()
                ->whereHasInbound(fn ($inbounds) => $inbounds->where('linked_inbound.id', $inboundId))
                ->count());
        }
    }

    public function test_a_single_inbound_keeps_the_original_cpm_result(): void
    {
        $this->postJson(route('operation-management.outbounds.store'), $this->formData([
            'enter_request_ids' => [11],
            'gross_weight' => 100,
        ]))->assertJsonPath('status', 200);

        $outbound = Outbound::query()->firstOrFail();
        $this->assertSame([11], $outbound->enterRequestIds());
        // 90 / 3000 * 100 = 3, exactly as before several inbounds were supported.
        $this->assertSame(3.0, (float) $outbound->cpm_result);
    }

    public function test_the_old_single_inbound_field_is_still_accepted(): void
    {
        $data = $this->formData();
        unset($data['enter_request_ids']);
        $data['enter_request_id'] = 10;

        $this->postJson(route('operation-management.outbounds.store'), $data)->assertJsonPath('status', 200);

        $this->assertSame([10], Outbound::query()->firstOrFail()->enterRequestIds());
    }

    public function test_inbounds_of_different_customers_cannot_share_an_outbound(): void
    {
        $response = $this->postJson(route('operation-management.outbounds.store'), $this->formData([
            'enter_request_ids' => [10, 12],
        ]));

        $response->assertJsonPath('status', 422);
        $this->assertArrayHasKey('enter_request_ids', $response->json('errors'));
        $this->assertSame(0, Outbound::query()->count());
        $this->assertSame(0, DB::table('outbound_enter_request')->count());
    }

    public function test_at_least_one_inbound_is_required_and_duplicates_are_rejected(): void
    {
        $this->postJson(route('operation-management.outbounds.store'), $this->formData(['enter_request_ids' => []]))
            ->assertJsonPath('status', 422);
        $this->postJson(route('operation-management.outbounds.store'), $this->formData(['enter_request_ids' => [10, 10]]))
            ->assertJsonPath('status', 422);
        $this->postJson(route('operation-management.outbounds.store'), $this->formData(['enter_request_ids' => [10, 999]]))
            ->assertJsonPath('status', 422);

        $this->assertSame(0, Outbound::query()->count());
    }

    public function test_stock_from_every_linked_inbound_can_be_released_and_balances_follow(): void
    {
        [$outbound, $car] = $this->outboundWithCar([10, 11], quantityPackages: 30);
        $firstStock = $this->warehouseItem(inbound: 10, quantity: 100);
        $secondStock = $this->warehouseItem(inbound: 11, quantity: 50);
        $foreignStock = $this->warehouseItem(inbound: 12, quantity: 70);

        $service = $this->app->make(OutboundInventoryService::class);

        $selectable = $service->selectableWarehouseItems($outbound);
        $this->assertSame([$firstStock->id, $secondStock->id], $selectable->pluck('id')->all());
        $this->assertSame(['IN-10', 'IN-11'], $selectable->map(fn ($item) => $item->EnterRequest->bound_number)->all());

        $service->sync($outbound, [
            ['warehouse_item_id' => $firstStock->id, 'outbound_car_id' => $car->id, 'quantity' => 20],
            ['warehouse_item_id' => $secondStock->id, 'outbound_car_id' => $car->id, 'quantity' => 10],
        ], 'submit');

        $this->assertSame(OutboundStatus::VALIDATION, (int) $outbound->fresh()->status_id);
        $this->assertSame(80.0, (float) $firstStock->fresh()->remaining_quantity);
        $this->assertSame(40.0, (float) $secondStock->fresh()->remaining_quantity);
        $this->assertSame(70.0, (float) $foreignStock->fresh()->remaining_quantity);
    }

    public function test_stock_of_an_inbound_that_is_not_linked_is_rejected(): void
    {
        [$outbound, $car] = $this->outboundWithCar([10, 11], quantityPackages: 5);
        $foreignStock = $this->warehouseItem(inbound: 12, quantity: 70);

        try {
            $this->app->make(OutboundInventoryService::class)->sync($outbound, [
                ['warehouse_item_id' => $foreignStock->id, 'outbound_car_id' => $car->id, 'quantity' => 5],
            ], 'submit');
            $this->fail('Stock from an unlinked inbound must be rejected.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items.0.warehouse_item_id', $exception->errors());
        }

        $this->assertSame(0, OutboundWarehouseItems::query()->count());
        $this->assertSame(70.0, (float) $foreignStock->fresh()->remaining_quantity);
    }

    public function test_two_outbounds_cannot_over_release_stock_they_share_through_different_inbound_sets(): void
    {
        $stock = $this->warehouseItem(inbound: 11, quantity: 10);
        [$first, $firstCar] = $this->outboundWithCar([10, 11], quantityPackages: 8);
        [$second, $secondCar] = $this->outboundWithCar([11], quantityPackages: 8);
        $service = $this->app->make(OutboundInventoryService::class);

        $service->sync($first, [
            ['warehouse_item_id' => $stock->id, 'outbound_car_id' => $firstCar->id, 'quantity' => 8],
        ], 'submit');

        try {
            $service->sync($second, [
                ['warehouse_item_id' => $stock->id, 'outbound_car_id' => $secondCar->id, 'quantity' => 8],
            ], 'submit');
            $this->fail('The second outbound must not release more than what is left.');
        } catch (ValidationException $exception) {
            $this->assertArrayHasKey('items.0.quantity', $exception->errors());
        }

        $this->assertSame(2.0, (float) $stock->fresh()->remaining_quantity);
    }

    public function test_an_inbound_can_be_added_later_but_one_with_release_lines_cannot_be_removed(): void
    {
        [$outbound, $car] = $this->outboundWithCar([10], quantityPackages: 5);
        $stock = $this->warehouseItem(inbound: 10, quantity: 100);
        OutboundWarehouseItems::query()->create([
            'outbound_id' => $outbound->id,
            'outbound_car_id' => $car->id,
            'warehouse_item_id' => $stock->id,
            'quantity' => 5,
        ]);

        // Adding inbound 11 is fine.
        $this->putJson(route('operation-management.outbounds.update', $outbound), $this->formData([
            'enter_request_ids' => [10, 11],
            'quantity_packages' => 5,
        ]))->assertOk()->assertJsonPath('status', 200);
        $this->assertSame([10, 11], $outbound->fresh()->enterRequestIds());

        // Dropping inbound 10 is not: a release line uses its stock.
        $response = $this->putJson(route('operation-management.outbounds.update', $outbound), $this->formData([
            'enter_request_ids' => [11],
            'quantity_packages' => 5,
        ]));
        $response->assertStatus(422)->assertJsonValidationErrors('enter_request_ids');
        $this->assertSame([10, 11], $outbound->fresh()->enterRequestIds());
        $this->assertSame(10, (int) $outbound->fresh()->enter_request_id);

        // Dropping inbound 11, which has no lines, is fine again.
        $this->putJson(route('operation-management.outbounds.update', $outbound), $this->formData([
            'enter_request_ids' => [10],
            'quantity_packages' => 5,
        ]))->assertOk()->assertJsonPath('status', 200);
        $this->assertSame([10], $outbound->fresh()->enterRequestIds());
    }

    public function test_the_primary_inbound_moves_on_when_it_is_removed(): void
    {
        [$outbound] = $this->outboundWithCar([10, 11], quantityPackages: 5);

        $this->putJson(route('operation-management.outbounds.update', $outbound), $this->formData([
            'enter_request_ids' => [11],
            'quantity_packages' => 5,
        ]))->assertOk()->assertJsonPath('status', 200);

        $this->assertSame(11, (int) $outbound->fresh()->enter_request_id);
        $this->assertSame([11], $outbound->fresh()->enterRequestIds());
    }

    public function test_validation_values_take_the_cpm_ratio_of_each_lines_own_inbound(): void
    {
        [$outbound, $car] = $this->outboundWithCar([10, 11], quantityPackages: 30);
        $outbound->update([
            'status_id' => OutboundStatus::VALIDATION,
            'total_cost' => 300,
            'gross_weight' => 300,
            'net_weight' => 250,
        ]);
        $firstLine = OutboundWarehouseItems::query()->create([
            'outbound_id' => $outbound->id,
            'outbound_car_id' => $car->id,
            'warehouse_item_id' => $this->warehouseItem(inbound: 10, quantity: 100)->id,
            'quantity' => 20,
        ]);
        $secondLine = OutboundWarehouseItems::query()->create([
            'outbound_id' => $outbound->id,
            'outbound_car_id' => $car->id,
            'warehouse_item_id' => $this->warehouseItem(inbound: 11, quantity: 50)->id,
            'quantity' => 10,
        ]);

        $this->postJson(route('operation-management.outbounds.validations.store', $outbound->id), [
            'items_id' => [$firstLine->id, $secondLine->id],
            'custom_values' => [100, 200],
            'gross_weights' => [100, 200],
            'net_weights' => [100, 150],
            'button_clicked' => 'btn-submit',
        ])->assertOk()->assertJsonPath('status', 200);

        // Inbound 10 ratios are 0.01 / 0.02, inbound 11 ratios are 0.03 / 0.04.
        $this->assertEqualsWithDelta(1.0, (float) $firstLine->fresh()->cpm, 0.0001);
        $this->assertEqualsWithDelta(2.0, (float) $firstLine->fresh()->cpm_capacity, 0.0001);
        $this->assertEqualsWithDelta(6.0, (float) $secondLine->fresh()->cpm, 0.0001);
        $this->assertEqualsWithDelta(8.0, (float) $secondLine->fresh()->cpm_capacity, 0.0001);
        $this->assertSame(OutboundStatus::AUTHORIZATION, (int) $outbound->fresh()->status_id);
    }

    public function test_deleting_the_outbound_restores_every_balance_and_removes_its_links(): void
    {
        [$outbound, $car] = $this->outboundWithCar([10, 11], quantityPackages: 30);
        $firstStock = $this->warehouseItem(inbound: 10, quantity: 100);
        $secondStock = $this->warehouseItem(inbound: 11, quantity: 50);
        $service = $this->app->make(OutboundInventoryService::class);

        $service->sync($outbound, [
            ['warehouse_item_id' => $firstStock->id, 'outbound_car_id' => $car->id, 'quantity' => 20],
            ['warehouse_item_id' => $secondStock->id, 'outbound_car_id' => $car->id, 'quantity' => 10],
        ], 'submit');

        $service->deleteOutbound($outbound->fresh());

        $this->assertSame(100.0, (float) $firstStock->fresh()->remaining_quantity);
        $this->assertSame(50.0, (float) $secondStock->fresh()->remaining_quantity);
        $this->assertSame(0, DB::table('outbound_enter_request')->count());
        $this->assertSame(0, Outbound::query()->count());
    }

    public function test_an_inbound_counts_every_outbound_it_is_part_of(): void
    {
        $this->outboundWithCar([10, 11], quantityPackages: 5);
        $this->outboundWithCar([11], quantityPackages: 5);

        $this->assertSame(1, EnterRequest::query()->findOrFail(10)->Outbounds()->count());
        $this->assertSame(2, EnterRequest::query()->findOrFail(11)->Outbounds()->count());
        $this->assertSame(0, EnterRequest::query()->findOrFail(12)->Outbounds()->count());
        $this->assertSame(2, (int) EnterRequest::query()->withCount('Outbounds')->findOrFail(11)->outbounds_count);
    }

    /** @param array<string, mixed> $overrides */
    private function formData(array $overrides = []): array
    {
        return array_merge([
            'enter_request_ids' => [10],
            'manifest_outbound_number' => 555,
            'manifest_type_number' => 4,
            'customs_entry_center' => 211,
            'manifest_year' => 2026,
            'quantity_packages' => 30,
            'manifest_date' => '2026-12-01',
            'date' => '2026-12-02',
            'quantity_car' => 1,
            'general_description_goods' => 'Goods',
            'total_cost' => 300,
            'gross_weight' => 300,
            'net_weight' => 250,
            'files' => [UploadedFile::fake()->create('manifest.pdf', 10, 'application/pdf')],
            'button_clicked' => 'btn-submit',
        ], $overrides);
    }

    /**
     * @param  list<int>  $inboundIds
     * @return array{Outbound, OutboundCar}
     */
    private function outboundWithCar(array $inboundIds, float $quantityPackages): array
    {
        $outbound = Outbound::query()->create([
            'status_id' => OutboundStatus::WH_RELEASE_PRODUCT,
            'enter_request_id' => $inboundIds[0],
            'quantity_packages' => $quantityPackages,
            'quantity_car' => 1,
        ]);
        $outbound->syncEnterRequests($inboundIds);

        $car = OutboundCar::query()->create([
            'outbound_id' => $outbound->id,
            'number' => 'CAR-'.$outbound->id,
        ]);

        return [$outbound, $car];
    }

    private function warehouseItem(int $inbound, float $quantity): WarehouseItems
    {
        return WarehouseItems::query()->create([
            'quantity' => $quantity,
            'remaining_quantity' => $quantity,
            'is_status' => true,
            'enter_request_id' => $inbound,
            'custom_value' => 1000,
            'gross_weight' => 500,
            'net_weight' => 450,
            'cpm' => 20,
            'cpm_capacity' => 10,
        ]);
    }

    private function createSchema(): void
    {
        Schema::create('enter_requests', function (Blueprint $table): void {
            $table->id();
            $table->string('bound_number')->nullable();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedBigInteger('clearance_company_id')->nullable();
            $table->unsignedBigInteger('country_id')->nullable();
            $table->unsignedBigInteger('warehouse_id')->nullable();
            $table->decimal('gross_weight', 18, 3)->nullable();
            $table->decimal('cpm', 18, 3)->nullable();
            $table->decimal('cpm_weight_ration', 18, 6)->nullable();
            $table->decimal('cpm_weight_ration_wh', 18, 6)->nullable();
            $table->timestamps();
        });

        Schema::create('outbounds', function (Blueprint $table): void {
            $table->id();
            $table->string('outbound_number')->nullable();
            $table->string('manifest_outbound_number')->nullable();
            $table->string('manifest_type_number')->nullable();
            $table->string('customs_entry_center')->nullable();
            $table->string('manifest_year')->nullable();
            $table->date('date')->nullable();
            $table->date('manifest_date')->nullable();
            $table->integer('quantity_car')->nullable();
            $table->decimal('quantity_packages', 18, 3)->nullable();
            $table->text('general_description_goods')->nullable();
            $table->text('notes')->nullable();
            $table->decimal('gross_weight', 18, 3)->nullable();
            $table->decimal('net_weight', 18, 3)->nullable();
            $table->decimal('cpm_result', 18, 3)->nullable();
            $table->decimal('total_cost', 18, 3)->nullable();
            $table->unsignedBigInteger('status_id')->nullable();
            $table->unsignedBigInteger('enter_request_id')->nullable();
            $table->boolean('customs_department_representative')->default(false);
            $table->boolean('scanning_archiving')->default(false);
            $table->boolean('clearance_company_representative')->default(false);
            $table->timestamps();
        });

        Schema::create('outbound_enter_request', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('outbound_id');
            $table->unsignedBigInteger('enter_request_id');
            $table->timestamps();
            $table->unique(['outbound_id', 'enter_request_id']);
        });

        Schema::create('warehouse_items', function (Blueprint $table): void {
            $table->id();
            $table->decimal('quantity', 18, 3);
            $table->decimal('remaining_quantity', 18, 3)->nullable();
            $table->decimal('other_quantity', 18, 3)->nullable();
            $table->decimal('remaining_other_quantity', 18, 3)->nullable();
            $table->boolean('is_status')->default(true);
            $table->unsignedBigInteger('enter_request_id')->nullable();
            $table->unsignedBigInteger('location_line_id')->nullable();
            $table->unsignedBigInteger('product_id')->nullable();
            $table->string('level')->nullable();
            $table->string('pallet')->nullable();
            $table->decimal('custom_value', 18, 3)->nullable();
            $table->decimal('gross_weight', 18, 3)->nullable();
            $table->decimal('net_weight', 18, 3)->nullable();
            $table->decimal('cpm', 18, 3)->nullable();
            $table->decimal('cpm_capacity', 18, 3)->nullable();
            $table->timestamps();
        });

        Schema::create('outbound_cars', function (Blueprint $table): void {
            $table->id();
            $table->unsignedBigInteger('outbound_id')->nullable();
            $table->string('number')->nullable();
            $table->string('seal_number')->nullable();
            $table->timestamps();
        });

        Schema::create('outbound_warehouse_items', function (Blueprint $table): void {
            $table->id();
            $table->decimal('quantity', 18, 3)->nullable();
            $table->decimal('other_quantity', 18, 3)->nullable();
            $table->string('location')->nullable();
            $table->decimal('custom_value', 18, 3)->nullable();
            $table->decimal('gross_weight', 18, 3)->nullable();
            $table->decimal('net_weight', 18, 3)->nullable();
            $table->decimal('cpm', 18, 6)->nullable();
            $table->decimal('cpm_capacity', 18, 6)->nullable();
            $table->boolean('is_status')->default(false);
            $table->unsignedBigInteger('warehouse_item_id')->nullable();
            $table->unsignedBigInteger('outbound_id')->nullable();
            $table->unsignedBigInteger('outbound_car_id')->nullable();
            $table->timestamps();
        });

        Schema::create('outbound_files', function (Blueprint $table): void {
            $table->id();
            $table->string('filename')->nullable();
            $table->string('path')->nullable();
            $table->string('extension')->nullable();
            $table->unsignedBigInteger('outbound_id')->nullable();
            $table->unsignedBigInteger('user_id')->nullable();
            $table->timestamps();
        });
    }
}

class MultipleInboundsUser extends GenericUser
{
    public function can($abilities, $arguments = []): bool
    {
        return true;
    }
}
