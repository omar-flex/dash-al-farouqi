<?php

namespace App\Services\Inventory;

use App\Models\EnterRequestStatus;
use Illuminate\Database\Query\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Feeds the dashboard warehouse map: what is on hand in every location line,
 * and how much of each line's capacity that stock takes up.
 */
class WarehouseMapReport
{
    /** Inbound states whose stock counts as official inventory (the traceability report uses the same set). */
    public const INBOUND_STATUSES = [
        EnterRequestStatus::VALIDATION,
        EnterRequestStatus::AUTHORIZATION,
        EnterRequestStatus::NEED_REVISION,
        EnterRequestStatus::APPROVED,
    ];

    /** Quantity still on hand, derived from the outbound ledger rather than the cached remaining_quantity column. */
    private const ON_HAND = '(COALESCE(stock.quantity, 0) - COALESCE(released.quantity, 0))';

    /** Volume the on-hand quantity occupies: the item's warehouse CPM, prorated the way outbound movements are. */
    private const VOLUME = '(COALESCE(stock.cpm_capacity, stock.cpm, 0) * '.self::ON_HAND.' / NULLIF(stock.quantity, 0))';

    public function __construct(private readonly InventoryBalanceCalculator $balances) {}

    /**
     * Stock rows with a positive on-hand balance that match the filters.
     *
     * @param  array{warehouse_id?: int, customer_id?: int, product_id?: int, category_id?: int, q?: string}  $filters
     */
    public function stock(array $filters = []): Builder
    {
        $term = trim((string) ($filters['q'] ?? ''));

        return DB::table('warehouse_items as stock')
            ->join('enter_requests as inbound', 'inbound.id', '=', 'stock.enter_request_id')
            ->join('location_lines as line', 'line.id', '=', 'stock.location_line_id')
            ->join('warehouse_locations as location', 'location.id', '=', 'line.location_id')
            ->leftJoin('products as product', 'product.id', '=', 'stock.product_id')
            ->leftJoinSub($this->balances->officialTotalsQuery(), 'released', function ($join): void {
                $join->on('released.warehouse_item_id', '=', 'stock.id');
            })
            ->whereIntegerInRaw('inbound.status_id', self::INBOUND_STATUSES)
            ->whereRaw(self::ON_HAND.' > 0.0005')
            ->when($filters['warehouse_id'] ?? null, fn (Builder $query, $id) => $query->where('location.warehouse_id', $id))
            ->when($filters['customer_id'] ?? null, fn (Builder $query, $id) => $query->where('inbound.customer_id', $id))
            ->when($filters['product_id'] ?? null, fn (Builder $query, $id) => $query->where('stock.product_id', $id))
            ->when($filters['category_id'] ?? null, fn (Builder $query, $id) => $query->where('line.category_id', $id))
            ->when($term !== '', function (Builder $query) use ($term): void {
                $pattern = self::likePattern($term);
                $query->where(function (Builder $match) use ($pattern): void {
                    foreach (['product.name', 'product.barcode', 'stock.batch_number', 'inbound.bound_number'] as $column) {
                        $match->orWhereRaw("$column LIKE ? ESCAPE '!'", [$pattern]);
                    }
                });
            });
    }

    /**
     * Every warehouse in scope with its locations and lines, each line carrying
     * the matching stock it holds, plus totals for the whole selection.
     *
     * @return array{summary: array<string, int|float>, warehouses: list<array<string, mixed>>}
     */
    public function overview(array $filters = []): array
    {
        $usage = $this->stock($filters)
            ->groupBy('stock.location_line_id')
            ->selectRaw('stock.location_line_id as line_id, COUNT(*) as items, COUNT(DISTINCT stock.product_id) as products')
            ->selectRaw('SUM('.self::ON_HAND.') as quantity, SUM('.self::VOLUME.') as volume')
            ->get()
            ->keyBy('line_id');

        $lines = DB::table('location_lines as line')
            ->join('warehouse_locations as location', 'location.id', '=', 'line.location_id')
            ->leftJoin('storage_categories as category', 'category.id', '=', 'line.category_id')
            ->when($filters['warehouse_id'] ?? null, fn (Builder $query, $id) => $query->where('location.warehouse_id', $id))
            ->get(['line.id', 'line.name', 'line.code', 'line.capacity', 'line.category_id', 'line.location_id', 'category.name as category'])
            ->groupBy('location_id');

        $locations = DB::table('warehouse_locations')
            ->when($filters['warehouse_id'] ?? null, fn (Builder $query, $id) => $query->where('warehouse_id', $id))
            ->get(['id', 'name', 'code', 'position', 'warehouse_id'])
            ->groupBy('warehouse_id');

        $categoryId = $filters['category_id'] ?? null;

        $warehouses = DB::table('warehouses')
            ->when($filters['warehouse_id'] ?? null, fn (Builder $query, $id) => $query->where('id', $id))
            ->get(['id', 'name', 'code', 'is_active'])
            ->sortBy('code', SORT_NATURAL | SORT_FLAG_CASE)
            ->map(function (object $warehouse) use ($locations, $lines, $usage, $categoryId): array {
                $warehouseLocations = self::sorted($locations->get($warehouse->id))
                    ->map(fn (object $location): array => [
                        'id' => (int) $location->id,
                        'code' => $location->code,
                        'name' => $location->name,
                        'side' => strtoupper(trim((string) $location->position)) === 'R' ? 'R' : 'L',
                        'lines' => self::sorted($lines->get($location->id))
                            ->map(fn (object $line): array => self::line($line, $usage->get($line->id), $categoryId))
                            ->all(),
                    ])
                    ->all();

                return [
                    'id' => (int) $warehouse->id,
                    'code' => $warehouse->code,
                    'name' => $warehouse->name,
                    'is_active' => (bool) $warehouse->is_active,
                    ...self::totals(array_merge(...array_column($warehouseLocations, 'lines'))),
                    'locations' => $warehouseLocations,
                ];
            })
            ->values();

        $distinct = $this->stock($filters)
            ->selectRaw('COUNT(DISTINCT stock.product_id) as products, COUNT(DISTINCT inbound.customer_id) as customers')
            ->first();

        $summary = ['warehouses' => $warehouses->count()];
        foreach (['capacity', 'occupied', 'volume', 'quantity', 'items', 'lines_total', 'lines_used', 'lines_over'] as $key) {
            $summary[$key] = self::number($warehouses->sum($key));
        }
        $summary['products'] = (int) ($distinct->products ?? 0);
        $summary['customers'] = (int) ($distinct->customers ?? 0);

        return ['summary' => $summary, 'warehouses' => $warehouses->all()];
    }

    /** The individual stock rows held in one line, largest balance first. */
    public function lineItems(int $lineId, array $filters = []): Builder
    {
        return $this->stock($filters)
            ->where('stock.location_line_id', $lineId)
            ->leftJoin('customers as customer', 'customer.id', '=', 'inbound.customer_id')
            ->leftJoin('unit_measures as unit', 'unit.id', '=', 'product.unit_measure_id')
            ->select([
                'stock.id',
                'product.name as product',
                'product.barcode',
                'unit.name as unit',
                'customer.name as customer',
                'inbound.bound_number as inbound',
                'inbound.date as inbound_date',
                'stock.batch_number as batch',
                'stock.level',
                'stock.pallet',
                'stock.quantity as received',
            ])
            ->selectRaw(self::ON_HAND.' as on_hand, '.self::VOLUME.' as volume')
            ->orderByRaw(self::ON_HAND.' DESC')
            ->orderBy('stock.id');
    }

    /** Products that currently have stock on hand within the other filters, for the product picker. */
    public function products(array $filters, string $term = ''): Builder
    {
        unset($filters['product_id'], $filters['q']);
        $pattern = self::likePattern($term);

        return DB::table('products')
            ->whereIn('id', $this->stock($filters)->select('stock.product_id'))
            ->where(function (Builder $match) use ($pattern): void {
                $match->whereRaw("name LIKE ? ESCAPE '!'", [$pattern])
                    ->orWhereRaw("barcode LIKE ? ESCAPE '!'", [$pattern]);
            })
            ->orderBy('name')
            ->orderBy('id');
    }

    /** Customers that currently have stock on hand, for the customer picker. */
    public function customers(): Collection
    {
        return DB::table('customers')
            ->whereIn('id', $this->stock()->select('inbound.customer_id'))
            ->orderBy('name')
            ->get(['id', 'name']);
    }

    public static function productLabel(object $product): string
    {
        return implode(' · ', array_filter([$product->name, $product->barcode], 'filled')) ?: '#'.$product->id;
    }

    public static function number(mixed $value): int|float
    {
        $rounded = round((float) $value, 3);

        return $rounded == (int) $rounded ? (int) $rounded : $rounded;
    }

    private static function line(object $line, ?object $usage, ?int $categoryId): array
    {
        return [
            'id' => (int) $line->id,
            'code' => $line->code,
            'name' => $line->name,
            'category' => $line->category,
            'capacity' => self::number($line->capacity),
            // A line outside the storage-type filter keeps its place on the map but is left out of the totals.
            'in_scope' => $categoryId === null || (int) $line->category_id === $categoryId,
            'items' => (int) ($usage->items ?? 0),
            'products' => (int) ($usage->products ?? 0),
            'quantity' => self::number($usage->quantity ?? 0),
            'volume' => self::number($usage->volume ?? 0),
        ];
    }

    /**
     * Occupancy is capped at each line's capacity so a line whose recorded volume
     * exceeds it cannot hide free space elsewhere; those lines are counted in lines_over.
     *
     * @param  list<array<string, mixed>>  $lines
     */
    private static function totals(array $lines): array
    {
        $lines = collect($lines)->where('in_scope', true);

        return [
            'capacity' => self::number($lines->sum('capacity')),
            'occupied' => self::number($lines->sum(fn (array $line) => min($line['volume'], $line['capacity']))),
            'volume' => self::number($lines->sum('volume')),
            'quantity' => self::number($lines->sum('quantity')),
            'items' => $lines->sum('items'),
            'lines_total' => $lines->count(),
            'lines_used' => $lines->where('items', '>', 0)->count(),
            'lines_over' => $lines->filter(fn (array $line) => $line['volume'] > $line['capacity'] + 0.0005)->count(),
        ];
    }

    private static function sorted(?Collection $rows): Collection
    {
        return ($rows ?? collect())->sortBy('code', SORT_NATURAL | SORT_FLAG_CASE)->values();
    }

    private static function likePattern(string $term): string
    {
        return '%'.str_replace(['!', '%', '_'], ['!!', '!%', '!_'], $term).'%';
    }
}
