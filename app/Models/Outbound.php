<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class Outbound extends Model
{
    public const ENTER_REQUEST_PIVOT = 'outbound_enter_request';

    protected $guarded = [];

    /** The primary (first selected) inbound. Use EnterRequests() for all of them. */
    public function EnterRequest()
    {
        return $this->belongsTo(EnterRequest::class);
    }

    /** Every inbound this outbound releases stock from, in the order they were selected. */
    public function EnterRequests()
    {
        return $this->belongsToMany(EnterRequest::class, self::ENTER_REQUEST_PIVOT)
            ->withTimestamps()
            ->orderBy(self::ENTER_REQUEST_PIVOT.'.id');
    }

    /**
     * Limit to outbounds linked to at least one inbound matching the constraint.
     * Inside the constraint the inbound table is aliased `linked_inbound`.
     */
    public function scopeWhereHasInbound($query, \Closure $constraint)
    {
        return $query->whereExists(function ($inbounds) use ($constraint): void {
            $inbounds->selectRaw('1')
                ->from(self::ENTER_REQUEST_PIVOT.' as inbound_link')
                ->join('enter_requests as linked_inbound', 'linked_inbound.id', '=', 'inbound_link.enter_request_id')
                ->whereColumn('inbound_link.outbound_id', 'outbounds.id');

            $constraint($inbounds);
        });
    }

    /**
     * IDs of every inbound of this outbound, primary first.
     *
     * The primary column is merged in so an outbound without link rows still
     * resolves to its single inbound.
     *
     * @return list<int>
     */
    public function enterRequestIds(): array
    {
        $linked = $this->exists
            ? DB::table(self::ENTER_REQUEST_PIVOT)
                ->where('outbound_id', $this->getKey())
                ->orderBy('id')
                ->pluck('enter_request_id')
                ->all()
            : [];

        $ids = array_merge([$this->enter_request_id], $linked);

        return array_values(array_unique(array_map('intval', array_filter($ids))));
    }

    /**
     * Every inbound of this outbound as models, primary first.
     *
     * @return \Illuminate\Database\Eloquent\Collection<int, EnterRequest>
     */
    public function inbounds()
    {
        $ids = $this->enterRequestIds();

        return EnterRequest::query()
            ->whereKey($ids)
            ->with('Customer', 'Company', 'Country', 'Warehouse')
            ->get()
            ->sortBy(fn (EnterRequest $inbound) => array_search($inbound->id, $ids, true))
            ->values();
    }

    /**
     * Link this outbound to exactly these inbounds. The current primary inbound
     * stays primary while it is still selected; otherwise the first one takes over.
     */
    public function syncEnterRequests(array $enterRequestIds): void
    {
        $ids = array_values(array_unique(array_map('intval', $enterRequestIds)));
        $now = now();

        DB::table(self::ENTER_REQUEST_PIVOT)
            ->where('outbound_id', $this->getKey())
            ->whereNotIn('enter_request_id', $ids)
            ->delete();

        $existing = DB::table(self::ENTER_REQUEST_PIVOT)
            ->where('outbound_id', $this->getKey())
            ->pluck('enter_request_id')
            ->map(fn ($id): int => (int) $id)
            ->all();

        foreach ($ids as $id) {
            if (! in_array($id, $existing, true)) {
                DB::table(self::ENTER_REQUEST_PIVOT)->insert([
                    'outbound_id' => $this->getKey(),
                    'enter_request_id' => $id,
                    'created_at' => $now,
                    'updated_at' => $now,
                ]);
            }
        }

        $primary = in_array((int) $this->enter_request_id, $ids, true)
            ? (int) $this->enter_request_id
            : ($ids[0] ?? null);

        if ((int) $this->enter_request_id !== (int) $primary) {
            $this->forceFill(['enter_request_id' => $primary])->save();
        }
    }

    public function Warehouse()
    {
        return $this->belongsTo(Warehouse::class);
    }

    public function Country()
    {
        return $this->belongsTo(Country::class);
    }

    public function Status()
    {
        return $this->belongsTo(OutboundStatus::class, 'status_id');
    }

    public function Files()
    {
        return $this->hasMany(OutboundFile::class);
    }

    public function Customer()
    {
        return $this->hasOneThrough(Customer::class, EnterRequest::class);
    }

    public function Cars()
    {
        return $this->hasMany(OutboundCar::class, 'outbound_id', 'id');
    }

    public function OutboundWarehouseItems()
    {
        return $this->hasMany(OutboundWarehouseItems::class, 'outbound_id', 'id');
    }
}
