<?php

namespace App\Services\ManifestAuthorization;

use App\Models\EnterRequest;
use App\Models\EnterRequestStatus;
use App\Models\Outbound;
use App\Models\OutboundStatus;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Facades\DB;

/**
 * Bulk approval for manifest authorization: a record waiting for authorization
 * is approved when its manifest figures (packages, total cost, gross and net
 * weight) equal the figures the system recorded on its product lines.
 *
 * Packages must match to the stored precision; cost and weights may differ
 * only by floating point noise left over from summing many lines.
 */
class MatchingManifestApproval
{
    private const QUANTITY_TOLERANCE = 0.0005;

    private const AMOUNT_TOLERANCE = 0.01;

    private const CHUNK_SIZE = 500;

    /** @return array{waiting: int, matching: int} */
    public function inboundCounts(?int $customerId): array
    {
        return [
            'waiting' => $this->waitingInbounds($customerId)->count(),
            'matching' => $this->matchingInbounds($customerId)->count(),
        ];
    }

    /** @return array{waiting: int, matching: int} */
    public function outboundCounts(?int $customerId): array
    {
        return [
            'waiting' => $this->waitingOutbounds($customerId)->count(),
            'matching' => $this->matchingOutbounds($customerId)->count(),
        ];
    }

    /**
     * Approve every matching inbound. The invoicing date is kept when one was
     * already entered, otherwise it becomes the date the goods entered the warehouse.
     *
     * @return int number of inbounds approved
     */
    public function approveInbounds(?int $customerId): int
    {
        return DB::transaction(function () use ($customerId): int {
            // Lock the waiting inbounds first so nobody edits or approves them meanwhile.
            $this->waitingInbounds($customerId)->lockForUpdate()->pluck('enter_requests.id');
            $ids = $this->matchingInbounds($customerId)->pluck('enter_requests.id');

            $approved = 0;
            foreach ($ids->chunk(self::CHUNK_SIZE) as $chunk) {
                $query = EnterRequest::query()
                    ->whereIntegerInRaw('id', $chunk->all())
                    ->where('status_id', EnterRequestStatus::AUTHORIZATION);
                $grammar = $query->getQuery()->getGrammar();

                $approved += $query->update([
                    'status_id' => EnterRequestStatus::APPROVED,
                    'invoicing_date' => DB::raw('COALESCE('.$grammar->wrap('invoicing_date').', '.$grammar->wrap('date').')'),
                ]);
            }

            return $approved;
        });
    }

    /** @return int number of outbounds approved */
    public function approveOutbounds(?int $customerId): int
    {
        return DB::transaction(function () use ($customerId): int {
            $this->waitingOutbounds($customerId)->lockForUpdate()->pluck('outbounds.id');
            $ids = $this->matchingOutbounds($customerId)->pluck('outbounds.id');

            $approved = 0;
            foreach ($ids->chunk(self::CHUNK_SIZE) as $chunk) {
                $approved += Outbound::query()
                    ->whereIntegerInRaw('id', $chunk->all())
                    ->where('status_id', OutboundStatus::AUTHORIZATION)
                    ->update(['status_id' => OutboundStatus::APPROVED]);
            }

            return $approved;
        });
    }

    public function waitingInbounds(?int $customerId): Builder
    {
        return EnterRequest::query()
            ->where('enter_requests.status_id', EnterRequestStatus::AUTHORIZATION)
            ->when($customerId, fn (Builder $query) => $query->where('enter_requests.customer_id', $customerId));
    }

    public function matchingInbounds(?int $customerId): Builder
    {
        $systemTotals = DB::table('warehouse_items')
            ->selectRaw('enter_request_id, SUM(quantity) AS quantity_total, SUM(custom_value) AS cost_total, SUM(gross_weight) AS gross_total, SUM(net_weight) AS net_total')
            ->groupBy('enter_request_id');

        $query = $this->waitingInbounds($customerId)
            // Inner join: an inbound without product lines never matches.
            ->joinSub($systemTotals, 'system_totals', 'system_totals.enter_request_id', '=', 'enter_requests.id')
            // Approval needs an invoicing date, taken from the entry date when missing.
            ->where(fn (Builder $dates) => $dates
                ->whereNotNull('enter_requests.invoicing_date')
                ->orWhereNotNull('enter_requests.date'));

        return $this->whereFiguresMatch($query, 'enter_requests');
    }

    public function waitingOutbounds(?int $customerId): Builder
    {
        // Same customer filter as the authorization list: the customer of the primary inbound
        // (every inbound of one outbound belongs to the same customer).
        return Outbound::query()
            ->where('outbounds.status_id', OutboundStatus::AUTHORIZATION)
            ->when($customerId, fn (Builder $query) => $query->whereIn(
                'outbounds.enter_request_id',
                EnterRequest::query()->select('id')->where('customer_id', $customerId),
            ));
    }

    public function matchingOutbounds(?int $customerId): Builder
    {
        $systemTotals = DB::table('outbound_warehouse_items')
            ->selectRaw('outbound_id, SUM(quantity) AS quantity_total, SUM(custom_value) AS cost_total, SUM(gross_weight) AS gross_total, SUM(net_weight) AS net_total')
            ->groupBy('outbound_id');

        $query = $this->waitingOutbounds($customerId)
            ->joinSub($systemTotals, 'system_totals', 'system_totals.outbound_id', '=', 'outbounds.id');

        return $this->whereFiguresMatch($query, 'outbounds');
    }

    private function whereFiguresMatch(Builder $query, string $table): Builder
    {
        $figures = [
            ['quantity_packages', 'quantity_total', self::QUANTITY_TOLERANCE],
            ['total_cost', 'cost_total', self::AMOUNT_TOLERANCE],
            ['gross_weight', 'gross_total', self::AMOUNT_TOLERANCE],
            ['net_weight', 'net_total', self::AMOUNT_TOLERANCE],
        ];

        foreach ($figures as [$manifestColumn, $systemColumn, $tolerance]) {
            // The tolerance is written as a numeric literal: a bound value arrives as text,
            // and SQLite orders every number before any text, so "< ?" would always be true.
            $query->whereRaw(sprintf(
                'ABS(COALESCE(%s.%s, 0) - COALESCE(system_totals.%s, 0)) < %F',
                $table,
                $manifestColumn,
                $systemColumn,
                $tolerance,
            ));
        }

        return $query;
    }
}
