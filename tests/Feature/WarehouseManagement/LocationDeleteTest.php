<?php

namespace Tests\Feature\WarehouseManagement;

use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Spatie\Permission\Models\Permission;
use Tests\TestCase;

class LocationDeleteTest extends TestCase
{
    use RefreshDatabase;

    public function test_deleting_a_location_removes_the_location_not_the_warehouse_with_the_same_id(): void
    {
        $this->signInWithPermission('delete_locations');
        $warehouse = DB::table('warehouses')->insertGetId(['code' => 'A1', 'name' => 'Hall A1']);
        $location = $this->location($warehouse, 'R1');
        $line = $this->line($location);
        $otherLocation = $this->location($warehouse, 'R2');

        // Same id on purpose: the old code bound the route to Warehouse and deleted it.
        $this->assertSame($warehouse, $location);

        $this->deleteJson(route('warehouse-management.locations.destroy', $location))->assertOk();

        $this->assertDatabaseHas('warehouses', ['id' => $warehouse]);
        $this->assertDatabaseMissing('warehouse_locations', ['id' => $location]);
        $this->assertDatabaseMissing('location_lines', ['id' => $line]);
        $this->assertDatabaseHas('warehouse_locations', ['id' => $otherLocation]);
    }

    public function test_a_location_with_stock_on_its_lines_cannot_be_deleted(): void
    {
        $this->signInWithPermission('delete_locations');
        $warehouse = DB::table('warehouses')->insertGetId(['code' => 'A1', 'name' => 'Hall A1']);
        $location = $this->location($warehouse, 'R1');
        $line = $this->line($location);
        $stock = DB::table('warehouse_items')->insertGetId(['location_line_id' => $line, 'quantity' => 5]);

        $this->deleteJson(route('warehouse-management.locations.destroy', $location))
            ->assertStatus(422)
            ->assertJsonPath('message', 'This location cannot be deleted because stock is recorded on its lines.');

        $this->assertDatabaseHas('warehouse_locations', ['id' => $location]);
        $this->assertDatabaseHas('location_lines', ['id' => $line]);
        $this->assertDatabaseHas('warehouse_items', ['id' => $stock, 'location_line_id' => $line]);
    }

    public function test_deleting_a_location_requires_permission(): void
    {
        $this->signInWithPermission('list_locations');
        $warehouse = DB::table('warehouses')->insertGetId(['code' => 'A1', 'name' => 'Hall A1']);
        $location = $this->location($warehouse, 'R1');

        $this->deleteJson(route('warehouse-management.locations.destroy', $location))->assertForbidden();

        $this->assertDatabaseHas('warehouse_locations', ['id' => $location]);
    }

    private function signInWithPermission(string $permission): void
    {
        $user = User::factory()->create();
        $user->givePermissionTo(Permission::findOrCreate($permission));
        $this->actingAs($user);
    }

    private function location(int $warehouse, string $code): int
    {
        return DB::table('warehouse_locations')->insertGetId([
            'code' => $code, 'name' => 'Location '.$code, 'position' => 'R', 'warehouse_id' => $warehouse,
        ]);
    }

    private function line(int $location): int
    {
        return DB::table('location_lines')->insertGetId(['code' => 'C1', 'capacity' => 10, 'location_id' => $location]);
    }
}
