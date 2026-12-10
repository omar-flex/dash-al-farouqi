<?php

namespace App\Http\Controllers\WarehouseManagement;

use App\DataTables\WarehouseManagement\WarehousesDataTable;
use App\Http\Controllers\Controller;
use App\Http\Requests\WarehouseManagement\WarehouseRequest;
use App\Models\Customer;
use App\Models\EnterRequest;
use App\Models\EnterRequestStatus;
use App\Models\Product;
use App\Models\Warehouse;
use App\Models\WarehouseItems;
use App\Models\WarehouseReportTemplate;
use App\Services\Inventory\InventoryBalanceCalculator;
use App\Services\Reports\WarehouseReportColumns;
use Illuminate\Support\Facades\DB;

class WarehouseController extends Controller
{
    public function __construct()
    {
        $this->formId = 'formPartner';
        $this->resource = 'warehouses';
    }

    public function index(WarehousesDataTable $dataTable)
    {
        if (! auth()->user()->can('list_'.$this->resource)) {
            abort(403);
        }

        $payload = (object) [
            'title' => __('Warehouses'),
            'sub_title' => __('Warehouse'),
            'tableId' => 'warehouses-table',
            'formId' => $this->formId,
            'resource' => $this->resource,
        ];

        return $dataTable->render('pages.apps.warehouse-management.warehouse.list', compact('payload'));
    }

    public function report()
    {
        if (! auth()->user()->can('warehouses_report')) {
            abort(403);
        }

        $customers = Customer::with(['Inbounds' => function ($query) {
            $query->whereIntegerInRaw('status_id', [EnterRequestStatus::VALIDATION, EnterRequestStatus::AUTHORIZATION, EnterRequestStatus::APPROVED]);
        }])->get(['id', 'name']);

        $officialTotals = app(InventoryBalanceCalculator::class)->officialTotalsQuery();
        $availableItems = WarehouseItems::query()
            ->leftJoinSub($officialTotals, 'official_totals', function ($join) {
                $join->on('official_totals.warehouse_item_id', '=', 'warehouse_items.id');
            })
            ->whereRaw('COALESCE(warehouse_items.quantity, 0) - COALESCE(official_totals.quantity, 0) > 0')
            ->get(['warehouse_items.product_id', 'warehouse_items.enter_request_id']);

        $products = Product::whereIntegerInRaw('id', $availableItems->pluck('product_id')->filter()->unique()->all())
            ->get(['id', 'name']);

        $enterRequests = EnterRequest::whereIntegerInRaw('id', $availableItems->pluck('enter_request_id')->filter()->unique()->all())
            ->get(['id', 'bound_number']);

        $warehouses = Warehouse::get(['id', 'code']);

        $reportColumns = WarehouseReportColumns::all();
        $reportColumnGroups = WarehouseReportColumns::groups();
        $reportTemplates = WarehouseReportTemplate::query()
            ->where('user_id', auth()->id())
            ->orderBy('name')
            ->get(['id', 'name', 'columns']);

        return view('pages.reports.list', compact(
            'customers', 'warehouses', 'products', 'enterRequests',
            'reportColumns', 'reportColumnGroups', 'reportTemplates'
        ));
    }

    public function reportDisclosure()
    {
        if (! auth()->user()->can('warehouses_report')) {
            abort(403);
        }

        $fromDate = request('from_date', now()->startOfYear()->format('Y-m-d'));
        $toDate = request('to_date', now()->format('Y-m-d'));

        $outboundTotals = DB::table('outbound_warehouse_items')
            ->join('outbounds', 'outbounds.id', '=', 'outbound_warehouse_items.outbound_id')
            ->whereIntegerInRaw('outbounds.status_id', InventoryBalanceCalculator::OFFICIAL_STATUSES)
            ->where('outbounds.date', '<=', $toDate)
            ->groupBy('outbound_warehouse_items.warehouse_item_id')
            ->select('outbound_warehouse_items.warehouse_item_id')
            ->selectRaw('SUM(COALESCE(outbound_warehouse_items.quantity, 0)) as outbound_quantity')
            ->selectRaw('SUM(COALESCE(outbound_warehouse_items.custom_value, 0)) as outbound_custom_value')
            ->selectRaw('SUM(COALESCE(outbound_warehouse_items.gross_weight, 0)) as outbound_gross_weight')
            ->selectRaw('SUM(COALESCE(outbound_warehouse_items.net_weight, 0)) as outbound_net_weight')
            ->selectRaw('SUM(COALESCE(outbound_warehouse_items.other_quantity, 0)) as outbound_other_quantity')
            ->selectRaw('MAX(outbounds.date) as last_outbound_date');

        $items = WarehouseItems::query()
            ->join('enter_requests', 'enter_requests.id', '=', 'warehouse_items.enter_request_id')
            ->join('customers', 'customers.id', '=', 'enter_requests.customer_id')
            ->join('products', 'products.id', '=', 'warehouse_items.product_id')
            ->leftJoin('unit_measures as item_unit', 'item_unit.id', '=', 'products.unit_measure_id')
            ->leftJoin('location_lines as item_line', 'item_line.id', '=', 'warehouse_items.location_line_id')
            ->leftJoin('warehouse_locations as item_location', 'item_location.id', '=', 'item_line.location_id')
            ->leftJoin('warehouses as item_warehouse', 'item_warehouse.id', '=', 'item_location.warehouse_id')
            ->leftJoin('countries as origin_country', 'origin_country.id', '=', 'enter_requests.country_id')
            ->leftJoin('clearance_companies as clearance_company', 'clearance_company.id', '=', 'enter_requests.clearance_company_id')
            ->leftJoinSub($outboundTotals, 'outbound_totals', function ($join) {
                $join->on('outbound_totals.warehouse_item_id', '=', 'warehouse_items.id');
            })
            ->whereIntegerInRaw('enter_requests.status_id', [
                EnterRequestStatus::VALIDATION,
                EnterRequestStatus::AUTHORIZATION,
                EnterRequestStatus::APPROVED,
            ])
            ->whereBetween('enter_requests.date', [$fromDate, $toDate])
            ->when(request('customer_id'), function ($query, $customerId) {
                $query->where('enter_requests.customer_id', $customerId);
            })
            ->when(request('product_id'), function ($query, $productId) {
                $query->where('warehouse_items.product_id', $productId);
            })
            ->when(request('enter_request_id'), function ($query, $enterRequestId) {
                $query->where('warehouse_items.enter_request_id', $enterRequestId);
            })
            ->when(request('warehouse_id'), function ($query, $warehouseId) {
                $query->whereExists(function ($locationQuery) use ($warehouseId) {
                    $locationQuery->selectRaw('1')
                        ->from('location_lines')
                        ->join('warehouse_locations', 'warehouse_locations.id', '=', 'location_lines.location_id')
                        ->whereColumn('location_lines.id', 'warehouse_items.location_line_id')
                        ->where('warehouse_locations.warehouse_id', $warehouseId);
                });
            })
            ->whereRaw('(COALESCE(warehouse_items.quantity, 0) - COALESCE(outbound_totals.outbound_quantity, 0)) <> 0')
            ->orderBy('enter_requests.date')
            ->orderBy('enter_requests.id')
            ->orderBy('warehouse_items.id')
            ->get([
                'warehouse_items.id',
                'warehouse_items.quantity',
                'warehouse_items.custom_value',
                'warehouse_items.gross_weight',
                'warehouse_items.net_weight',
                'warehouse_items.other_quantity',
                'warehouse_items.cpm',
                'warehouse_items.custom_tariff_code',
                'warehouse_items.level',
                'warehouse_items.pallet',
                'warehouse_items.batch_number',
                'customers.id as customer_id',
                'customers.name as customer_name',
                'customers.tax_number as customer_tax_number',
                'products.name as product_name',
                'products.barcode as product_barcode',
                'item_unit.name as unit_measure',
                'item_warehouse.code as warehouse_code',
                'item_location.code as location_code',
                'item_line.code as line_code',
                'origin_country.name as country_name',
                'clearance_company.name as clearance_company_name',
                'enter_requests.manifest_date',
                'enter_requests.id as enter_request_id',
                'enter_requests.bound_number',
                'enter_requests.date as inbound_date',
                'enter_requests.manifest_bound_number',
                'enter_requests.manifest_type_number',
                'enter_requests.manifest_year',
                'enter_requests.customs_entry_center',
                DB::raw('COALESCE(warehouse_items.quantity, 0) - COALESCE(outbound_totals.outbound_quantity, 0) as remaining_quantity'),
                DB::raw($this->remainingShareSql('custom_value').' as remaining_custom_value'),
                DB::raw($this->remainingShareSql('gross_weight').' as remaining_gross_weight'),
                DB::raw($this->remainingShareSql('net_weight').' as remaining_net_weight'),
                DB::raw('CASE WHEN warehouse_items.other_quantity IS NULL THEN NULL '
                    .'ELSE warehouse_items.other_quantity - COALESCE(outbound_totals.outbound_other_quantity, 0) END as remaining_other_quantity'),
                DB::raw('COALESCE(outbound_totals.outbound_quantity, 0) as outbound_quantity'),
                DB::raw('outbound_totals.last_outbound_date'),
            ]);

        // Same "WH-location-line-level-pallet" format the outbound screens use.
        $items->each(function ($item) {
            $item->location = collect([
                $item->warehouse_code,
                $item->location_code,
                $item->line_code,
                $item->level,
                $item->pallet,
            ])->filter(fn ($value) => $value !== null && $value !== '')->implode('-');
        });

        $columns = WarehouseReportColumns::resolve(request('columns'));
        $columnDefinitions = WarehouseReportColumns::all();

        $customerGroups = $items
            ->groupBy('customer_id')
            ->map(function ($customerItems) {
                $customer = $customerItems->first();

                $totals = collect(WarehouseReportColumns::totalled())
                    ->mapWithKeys(fn (string $key) => [$key => $customerItems->sum($key)])
                    ->all();

                return (object) [
                    'id' => $customer->customer_id,
                    'name' => $customer->customer_name,
                    'tax_number' => $customer->customer_tax_number,
                    'items' => $customerItems,
                    'totals' => $totals,
                ];
            })
            ->values();

        $warehouse = null;
        if (request('warehouse_id')) {
            $warehouse = Warehouse::firstWhere('id', request('warehouse_id'));
        }

        return view('pages.reports.warehouse-disclosure', compact(
            'customerGroups', 'fromDate', 'toDate', 'warehouse', 'columns', 'columnDefinitions'
        ));
    }

    public function create()
    {
        if (! auth()->user()->can('add_'.$this->resource)) {
            abort(403);
        }

        $payload = (object) ['formId' => $this->formId];

        return view('pages.apps.warehouse-management.warehouse.create', compact('payload'));
    }

    public function store(WarehouseRequest $request)
    {
        if (! auth()->user()->can('add_'.$this->resource)) {
            abort(403);
        }

        $data['name'] = $request->warehouse_name;
        $data['code'] = $request->code;
        $data['is_active'] = $request->is_active ? 1 : 0;

        Warehouse::create($data);

        return response()->json(['message' => __('Added Successfully'), 'status' => 200]);
    }

    public function edit(Warehouse $warehouse)
    {
        if (! auth()->user()->can('edit_'.$this->resource)) {
            abort(403);
        }

        $payload = (object) ['formId' => $this->formId];

        return view('pages.apps.warehouse-management.warehouse.create', compact('payload', 'warehouse'));
    }

    public function update(WarehouseRequest $request, Warehouse $warehouse)
    {
        if (! auth()->user()->can('edit_'.$this->resource)) {
            abort(403);
        }

        $data['name'] = $request->warehouse_name;
        $data['code'] = $request->code;
        $data['is_active'] = $request->is_active ? 1 : 0;

        $warehouse->update($data);

        return response()->json(['message' => __('Update Successfully'), 'status' => 200]);
    }

    public function destroy(Warehouse $warehouse)
    {
        if (! auth()->user()->can('delete_'.$this->resource)) {
            abort(403);
        }

        $warehouse->delete();
    }

    /**
     * Value or weight still in the warehouse for a stock item: the item's share
     * for the quantity that remains (unit value at inbound x remaining quantity).
     *
     * Subtracting the values typed on exit declarations instead drove balances
     * negative whenever a declaration listed more than the inbound share while
     * goods were still in stock. A stock item without quantity keeps the old
     * subtraction, since it has no unit value.
     */
    private function remainingShareSql(string $column): string
    {
        $remainingQuantity = 'COALESCE(warehouse_items.quantity, 0) - COALESCE(outbound_totals.outbound_quantity, 0)';

        return 'CASE WHEN COALESCE(warehouse_items.quantity, 0) > 0'
            ." THEN COALESCE(warehouse_items.{$column}, 0) * ({$remainingQuantity}) / warehouse_items.quantity"
            ." ELSE COALESCE(warehouse_items.{$column}, 0) - COALESCE(outbound_totals.outbound_{$column}, 0) END";
    }
}
