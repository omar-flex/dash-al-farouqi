<?php

namespace Tests\Feature;

use App\Models\WarehouseReportTemplate;
use Illuminate\Auth\GenericUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Tests\TestCase;

class WarehouseReportTemplateTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name')->nullable();
        });
        DB::table('users')->insert([
            ['id' => 1, 'name' => 'First'],
            ['id' => 2, 'name' => 'Second'],
        ]);

        (require database_path('migrations/2026_12_09_000000_create_warehouse_report_templates_table.php'))->up();
    }

    public function test_it_saves_a_template_in_report_column_order(): void
    {
        $this->actingAs(new TemplateReportUser(['id' => 1]));

        $response = $this->postJson(route('warehouses.report.templates.store'), [
            'name' => '  Stock with locations ',
            'columns' => ['other_quantity', 'location', 'bound_number'],
        ]);

        $response->assertOk()
            ->assertJsonPath('template.name', 'Stock with locations')
            ->assertJsonPath('template.columns', ['bound_number', 'location', 'other_quantity']);

        $this->assertSame(1, WarehouseReportTemplate::where('user_id', 1)->count());
    }

    public function test_saving_the_same_name_replaces_the_columns(): void
    {
        $this->actingAs(new TemplateReportUser(['id' => 1]));

        $this->postJson(route('warehouses.report.templates.store'), [
            'name' => 'Daily', 'columns' => ['bound_number'],
        ])->assertOk();
        $this->postJson(route('warehouses.report.templates.store'), [
            'name' => 'Daily', 'columns' => ['location'],
        ])->assertOk();

        $templates = WarehouseReportTemplate::where('user_id', 1)->get();
        $this->assertCount(1, $templates);
        $this->assertSame(['location'], $templates->first()->columns);
    }

    public function test_it_rejects_unknown_columns_and_empty_input(): void
    {
        $this->actingAs(new TemplateReportUser(['id' => 1]));

        $this->postJson(route('warehouses.report.templates.store'), [
            'name' => 'Bad', 'columns' => ['location', 'not_a_column'],
        ])->assertStatus(422)->assertJsonValidationErrors('columns.1');

        $this->postJson(route('warehouses.report.templates.store'), [
            'name' => '', 'columns' => [],
        ])->assertStatus(422)->assertJsonValidationErrors(['name', 'columns']);

        $this->assertSame(0, WarehouseReportTemplate::count());
    }

    public function test_users_can_only_delete_their_own_templates(): void
    {
        $mine = WarehouseReportTemplate::create(['user_id' => 1, 'name' => 'Mine', 'columns' => ['location']]);
        $theirs = WarehouseReportTemplate::create(['user_id' => 2, 'name' => 'Theirs', 'columns' => ['location']]);

        $this->actingAs(new TemplateReportUser(['id' => 1]));

        $this->deleteJson(route('warehouses.report.templates.destroy', $theirs))->assertNotFound();
        $this->deleteJson(route('warehouses.report.templates.destroy', $mine))->assertOk();

        $this->assertSame(['Theirs'], WarehouseReportTemplate::pluck('name')->all());
    }

    public function test_templates_need_the_report_permission(): void
    {
        $this->actingAs(new TemplateReportUser(['id' => 1], canSeeReport: false));

        $this->postJson(route('warehouses.report.templates.store'), [
            'name' => 'Daily', 'columns' => ['location'],
        ])->assertForbidden();
    }
}

class TemplateReportUser extends GenericUser
{
    public function __construct(array $attributes, private readonly bool $canSeeReport = true)
    {
        parent::__construct($attributes);
    }

    public function can($abilities, $arguments = []): bool
    {
        return $this->canSeeReport;
    }
}
