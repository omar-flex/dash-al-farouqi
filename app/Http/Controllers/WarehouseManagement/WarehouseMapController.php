<?php

namespace App\Http\Controllers\WarehouseManagement;

use App\Http\Controllers\Controller;
use App\Models\LocationLine;
use App\Services\Inventory\WarehouseMapReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class WarehouseMapController extends Controller
{
    public function data(Request $request, WarehouseMapReport $report): JsonResponse
    {
        $filters = $this->filters($request);

        $product = isset($filters['product_id'])
            ? DB::table('products')->where('id', $filters['product_id'])->first(['id', 'name', 'barcode'])
            : null;

        return response()->json($report->overview($filters) + [
            // Lets the product picker show a product that was preselected through the URL.
            'product' => $product ? ['id' => (int) $product->id, 'text' => WarehouseMapReport::productLabel($product)] : null,
        ]);
    }

    public function line(Request $request, LocationLine $line, WarehouseMapReport $report): JsonResponse
    {
        $filters = $this->filters($request);
        unset($filters['warehouse_id']);

        $items = $report->lineItems($line->id, $filters)->paginate(50);

        return response()->json([
            'items' => collect($items->items())->map(fn (object $item): array => [
                'id' => (int) $item->id,
                'product' => $item->product,
                'barcode' => $item->barcode,
                'unit' => $item->unit,
                'customer' => $item->customer,
                'inbound' => $item->inbound,
                'inbound_date' => $item->inbound_date,
                'batch' => $item->batch,
                'level' => $item->level,
                'pallet' => $item->pallet,
                'received' => WarehouseMapReport::number($item->received),
                'on_hand' => WarehouseMapReport::number($item->on_hand),
                'volume' => WarehouseMapReport::number($item->volume),
            ])->all(),
            'total' => $items->total(),
            'next_page' => $items->hasMorePages() ? $items->currentPage() + 1 : null,
        ]);
    }

    public function products(Request $request, WarehouseMapReport $report): JsonResponse
    {
        $filters = $this->filters($request);

        $products = $report->products($filters, (string) ($filters['q'] ?? ''))
            ->simplePaginate(25, ['id', 'name', 'barcode']);

        return response()->json([
            'results' => collect($products->items())->map(fn (object $product): array => [
                'id' => (int) $product->id,
                'text' => WarehouseMapReport::productLabel($product),
            ])->all(),
            'pagination' => ['more' => $products->hasMorePages()],
        ]);
    }

    /** @return array{warehouse_id?: int, customer_id?: int, product_id?: int, category_id?: int, q?: string} */
    private function filters(Request $request): array
    {
        abort_unless($request->user()->can('warehouses_report'), 403);

        $filters = array_filter($request->validate([
            'warehouse_id' => ['nullable', 'integer', 'exists:warehouses,id'],
            'customer_id' => ['nullable', 'integer', 'exists:customers,id'],
            'product_id' => ['nullable', 'integer', 'exists:products,id'],
            'category_id' => ['nullable', 'integer', 'exists:storage_categories,id'],
            'q' => ['nullable', 'string', 'max:100'],
        ]), 'filled');

        foreach (array_diff(array_keys($filters), ['q']) as $key) {
            $filters[$key] = (int) $filters[$key];
        }

        return $filters;
    }
}
