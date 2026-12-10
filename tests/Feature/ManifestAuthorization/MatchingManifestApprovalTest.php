<?php

namespace Tests\Feature\ManifestAuthorization;

use App\Models\EnterRequestStatus;
use App\Models\OutboundStatus;
use App\Services\ManifestAuthorization\MatchingManifestApproval;
use Illuminate\Auth\GenericUser;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Spatie\Permission\Middleware\RoleMiddleware;
use Tests\TestCase;

class MatchingManifestApprovalTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Schema::create('enter_requests', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('customer_id')->nullable();
            $table->unsignedTinyInteger('status_id');
            $table->decimal('quantity_packages', 12, 3)->nullable();
            $table->double('total_cost')->nullable();
            $table->double('gross_weight')->nullable();
            $table->double('net_weight')->nullable();
            $table->date('date')->nullable();
            $table->date('invoicing_date')->nullable();
            $table->timestamps();
        });
        Schema::create('warehouse_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('enter_request_id');
            $table->decimal('quantity', 12, 3)->default(0);
            $table->double('custom_value')->nullable();
            $table->double('gross_weight')->nullable();
            $table->double('net_weight')->nullable();
        });
        Schema::create('outbounds', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('enter_request_id')->nullable();
            $table->unsignedTinyInteger('status_id');
            $table->decimal('quantity_packages', 12, 3)->nullable();
            $table->double('total_cost')->nullable();
            $table->double('gross_weight')->nullable();
            $table->double('net_weight')->nullable();
            $table->timestamps();
        });
        Schema::create('outbound_warehouse_items', function (Blueprint $table) {
            $table->id();
            $table->unsignedBigInteger('outbound_id');
            $table->decimal('quantity', 12, 3)->default(0);
            $table->double('custom_value')->nullable();
            $table->double('gross_weight')->nullable();
            $table->double('net_weight')->nullable();
        });
    }

    public function test_only_waiting_inbounds_with_equal_figures_are_approved(): void
    {
        $matching = $this->inbound(['quantity_packages' => 10, 'total_cost' => 1000, 'gross_weight' => 500, 'net_weight' => 450, 'date' => '2026-12-01']);
        $this->inboundLine($matching, 4, 400, 200, 180);
        $this->inboundLine($matching, 6, 600, 300, 270);

        // Float noise from summing lines still counts as equal.
        $noise = $this->inbound(['quantity_packages' => 9, 'total_cost' => 9463, 'gross_weight' => 255, 'net_weight' => 255, 'date' => '2026-12-02']);
        $this->inboundLine($noise, 9, 9462.9997, 254.999999, 254.999999);

        $costDiffers = $this->inbound(['quantity_packages' => 1, 'total_cost' => 783, 'gross_weight' => 149, 'net_weight' => 122, 'date' => '2026-12-03']);
        $this->inboundLine($costDiffers, 1, 782.65, 149, 122);

        $packagesDiffer = $this->inbound(['quantity_packages' => 5, 'total_cost' => 100, 'gross_weight' => 10, 'net_weight' => 10, 'date' => '2026-12-03']);
        $this->inboundLine($packagesDiffer, 4, 100, 10, 10);

        $noLines = $this->inbound(['quantity_packages' => 0, 'total_cost' => 0, 'gross_weight' => 0, 'net_weight' => 0, 'date' => '2026-12-03']);

        $notWaiting = $this->inbound(['status_id' => EnterRequestStatus::VALIDATION, 'quantity_packages' => 1, 'total_cost' => 1, 'gross_weight' => 1, 'net_weight' => 1, 'date' => '2026-12-03']);
        $this->inboundLine($notWaiting, 1, 1, 1, 1);

        $service = app(MatchingManifestApproval::class);
        $this->assertSame(['waiting' => 5, 'matching' => 2], $service->inboundCounts(null));

        $this->assertSame(2, $service->approveInbounds(null));

        $this->assertStatuses('enter_requests', [
            $matching => EnterRequestStatus::APPROVED,
            $noise => EnterRequestStatus::APPROVED,
            $costDiffers => EnterRequestStatus::AUTHORIZATION,
            $packagesDiffer => EnterRequestStatus::AUTHORIZATION,
            $noLines => EnterRequestStatus::AUTHORIZATION,
            $notWaiting => EnterRequestStatus::VALIDATION,
        ]);
    }

    public function test_bulk_approval_sets_the_invoicing_date_to_the_entry_date_unless_one_was_entered(): void
    {
        $withoutInvoicingDate = $this->inbound(['quantity_packages' => 1, 'total_cost' => 1, 'gross_weight' => 1, 'net_weight' => 1, 'date' => '2026-11-20']);
        $this->inboundLine($withoutInvoicingDate, 1, 1, 1, 1);
        $withInvoicingDate = $this->inbound(['quantity_packages' => 1, 'total_cost' => 1, 'gross_weight' => 1, 'net_weight' => 1, 'date' => '2026-11-20', 'invoicing_date' => '2026-11-25']);
        $this->inboundLine($withInvoicingDate, 1, 1, 1, 1);
        $withoutAnyDate = $this->inbound(['quantity_packages' => 1, 'total_cost' => 1, 'gross_weight' => 1, 'net_weight' => 1]);
        $this->inboundLine($withoutAnyDate, 1, 1, 1, 1);

        $this->assertSame(2, app(MatchingManifestApproval::class)->approveInbounds(null));

        $this->assertSame('2026-11-20', DB::table('enter_requests')->where('id', $withoutInvoicingDate)->value('invoicing_date'));
        $this->assertSame('2026-11-25', DB::table('enter_requests')->where('id', $withInvoicingDate)->value('invoicing_date'));
        // Without any date it is left for a person to approve.
        $this->assertSame(EnterRequestStatus::AUTHORIZATION, (int) DB::table('enter_requests')->where('id', $withoutAnyDate)->value('status_id'));
    }

    public function test_only_waiting_outbounds_with_equal_figures_are_approved(): void
    {
        $inbound = $this->inbound(['status_id' => EnterRequestStatus::APPROVED]);

        $matching = $this->outbound($inbound, ['quantity_packages' => 18, 'total_cost' => 14212, 'gross_weight' => 437, 'net_weight' => 437]);
        $this->outboundLine($matching, 10, 10000, 300, 300);
        $this->outboundLine($matching, 8, 4212, 137, 137);

        $weightDiffers = $this->outbound($inbound, ['quantity_packages' => 1, 'total_cost' => 10, 'gross_weight' => 20, 'net_weight' => 20]);
        $this->outboundLine($weightDiffers, 1, 10, 19, 20);

        $noLines = $this->outbound($inbound, ['quantity_packages' => 0, 'total_cost' => 0, 'gross_weight' => 0, 'net_weight' => 0]);

        $needsRevision = $this->outbound($inbound, ['status_id' => OutboundStatus::NEED_REVISION, 'quantity_packages' => 1, 'total_cost' => 1, 'gross_weight' => 1, 'net_weight' => 1]);
        $this->outboundLine($needsRevision, 1, 1, 1, 1);

        $service = app(MatchingManifestApproval::class);
        $this->assertSame(['waiting' => 3, 'matching' => 1], $service->outboundCounts(null));
        $this->assertSame(1, $service->approveOutbounds(null));

        $this->assertStatuses('outbounds', [
            $matching => OutboundStatus::APPROVED,
            $weightDiffers => OutboundStatus::AUTHORIZATION,
            $noLines => OutboundStatus::AUTHORIZATION,
            $needsRevision => OutboundStatus::NEED_REVISION,
        ]);
    }

    public function test_the_customer_filter_limits_what_is_approved(): void
    {
        $first = $this->inbound(['customer_id' => 1, 'quantity_packages' => 1, 'total_cost' => 1, 'gross_weight' => 1, 'net_weight' => 1, 'date' => '2026-12-01']);
        $this->inboundLine($first, 1, 1, 1, 1);
        $second = $this->inbound(['customer_id' => 2, 'quantity_packages' => 1, 'total_cost' => 1, 'gross_weight' => 1, 'net_weight' => 1, 'date' => '2026-12-01']);
        $this->inboundLine($second, 1, 1, 1, 1);

        $firstOutbound = $this->outbound($first, ['quantity_packages' => 1, 'total_cost' => 1, 'gross_weight' => 1, 'net_weight' => 1]);
        $this->outboundLine($firstOutbound, 1, 1, 1, 1);
        $secondOutbound = $this->outbound($second, ['quantity_packages' => 1, 'total_cost' => 1, 'gross_weight' => 1, 'net_weight' => 1]);
        $this->outboundLine($secondOutbound, 1, 1, 1, 1);

        $service = app(MatchingManifestApproval::class);
        $this->assertSame(['waiting' => 1, 'matching' => 1], $service->inboundCounts(2));
        $this->assertSame(1, $service->approveInbounds(2));
        $this->assertSame(1, $service->approveOutbounds(2));

        $this->assertStatuses('enter_requests', [
            $first => EnterRequestStatus::AUTHORIZATION,
            $second => EnterRequestStatus::APPROVED,
        ]);
        $this->assertStatuses('outbounds', [
            $firstOutbound => OutboundStatus::AUTHORIZATION,
            $secondOutbound => OutboundStatus::APPROVED,
        ]);
    }

    public function test_the_bulk_endpoints_report_counts_and_approve(): void
    {
        $this->withoutMiddleware(RoleMiddleware::class);
        $this->actingAs(new GenericUser(['id' => 1]));

        $inbound = $this->inbound(['quantity_packages' => 2, 'total_cost' => 5, 'gross_weight' => 5, 'net_weight' => 5, 'date' => '2026-12-01']);
        $this->inboundLine($inbound, 2, 5, 5, 5);
        $outbound = $this->outbound($inbound, ['quantity_packages' => 1, 'total_cost' => 2, 'gross_weight' => 2, 'net_weight' => 2]);
        $this->outboundLine($outbound, 1, 2, 2, 2);

        $this->getJson(route('manifest-authorizations.inbounds.matching'))
            ->assertOk()->assertExactJson(['waiting' => 1, 'matching' => 1]);
        $this->postJson(route('manifest-authorizations.inbounds.approve-matching'))
            ->assertOk()->assertJsonPath('approved', 1)->assertJsonPath('waiting', 0);

        $this->getJson(route('manifest-authorizations.outbounds.matching', ['customer_id' => 99]))
            ->assertOk()->assertExactJson(['waiting' => 0, 'matching' => 0]);
        $this->postJson(route('manifest-authorizations.outbounds.approve-matching'))
            ->assertOk()->assertJsonPath('approved', 1)->assertJsonPath('waiting', 0);

        $this->getJson(route('manifest-authorizations.inbounds.matching', ['customer_id' => 'abc']))
            ->assertStatus(422);
    }

    public function test_single_approval_defaults_the_invoicing_date_to_the_entry_date(): void
    {
        $this->withoutMiddleware(RoleMiddleware::class);
        $this->actingAs(new GenericUser(['id' => 1]));

        $inbound = $this->inbound(['date' => '2026-12-06']);
        $chosenDate = $this->inbound(['date' => '2026-12-06']);
        $noDate = $this->inbound();

        $this->put(route('manifest-authorizations.inbounds.update', $inbound), ['button_clicked' => 'btn-approval', 'invoicing_date' => ''])
            ->assertOk()->assertJsonPath('status', 200);
        $this->put(route('manifest-authorizations.inbounds.update', $chosenDate), ['button_clicked' => 'btn-approval', 'invoicing_date' => '2026-12-09'])
            ->assertOk()->assertJsonPath('status', 200);
        $this->putJson(route('manifest-authorizations.inbounds.update', $noDate), ['button_clicked' => 'btn-approval'])
            ->assertStatus(422)->assertJsonValidationErrors('invoicing_date');

        $this->assertSame('2026-12-06', DB::table('enter_requests')->where('id', $inbound)->value('invoicing_date'));
        $this->assertSame('2026-12-09', DB::table('enter_requests')->where('id', $chosenDate)->value('invoicing_date'));
        $this->assertStatuses('enter_requests', [
            $inbound => EnterRequestStatus::APPROVED,
            $chosenDate => EnterRequestStatus::APPROVED,
            $noDate => EnterRequestStatus::AUTHORIZATION,
        ]);
    }

    private function inbound(array $attributes = []): int
    {
        return DB::table('enter_requests')->insertGetId($attributes + [
            'customer_id' => 1,
            'status_id' => EnterRequestStatus::AUTHORIZATION,
        ]);
    }

    private function inboundLine(int $inboundId, float $quantity, float $cost, float $gross, float $net): void
    {
        DB::table('warehouse_items')->insert([
            'enter_request_id' => $inboundId, 'quantity' => $quantity,
            'custom_value' => $cost, 'gross_weight' => $gross, 'net_weight' => $net,
        ]);
    }

    private function outbound(int $inboundId, array $attributes = []): int
    {
        return DB::table('outbounds')->insertGetId($attributes + [
            'enter_request_id' => $inboundId,
            'status_id' => OutboundStatus::AUTHORIZATION,
        ]);
    }

    private function outboundLine(int $outboundId, float $quantity, float $cost, float $gross, float $net): void
    {
        DB::table('outbound_warehouse_items')->insert([
            'outbound_id' => $outboundId, 'quantity' => $quantity,
            'custom_value' => $cost, 'gross_weight' => $gross, 'net_weight' => $net,
        ]);
    }

    /** @param array<int, int> $expected id => status */
    private function assertStatuses(string $table, array $expected): void
    {
        $actual = DB::table($table)->whereIn('id', array_keys($expected))->pluck('status_id', 'id')
            ->map(fn ($status) => (int) $status)->all();
        ksort($actual);
        ksort($expected);

        $this->assertSame($expected, $actual);
    }
}
