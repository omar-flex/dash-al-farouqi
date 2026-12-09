<?php

namespace App\Http\Controllers;

use App\Models\EnterRequest;
use App\Models\EnterRequestStatus;
use App\Models\Outbound;
use App\Models\OutboundStatus;
use App\Models\StorageCategory;
use App\Models\Warehouse;
use App\Services\Inventory\WarehouseMapReport;
use Illuminate\Support\Facades\Auth;

class DashboardController extends Controller
{
    public function index(WarehouseMapReport $warehouseMapReport)
    {

        if (Auth::user()->hasRole('customer')) {
            $enterRequestCount = EnterRequest::where('customer_id', Auth::user()->customer?->id)
                ->where('status_id', EnterRequestStatus::APPROVED)
                ->count();

            $outboundCount = Outbound::where('customer_id', Auth::user()->customer?->id)
                ->where('enter_requests.customer_id', Auth::user()->customer?->id)
                ->where('outbounds.status_id', OutboundStatus::APPROVED)
                ->leftJoin('enter_requests', 'enter_requests.id', '=', 'outbounds.enter_request_id')
                ->count();

            return view('pages.dashboards.index', compact('enterRequestCount', 'outboundCount'));
        }

        // The map shows every customer's stock, so it follows the warehouse report permission.
        $warehouseMap = Auth::user()->can('warehouses_report') ? [
            'warehouses' => Warehouse::get(['id', 'code'])->sortBy('code', SORT_NATURAL | SORT_FLAG_CASE)->values(),
            'customers' => $warehouseMapReport->customers(),
            'categories' => StorageCategory::orderBy('name')->get(['id', 'name']),
        ] : null;

        return view('pages.dashboards.index', compact('warehouseMap'));
    }
}
