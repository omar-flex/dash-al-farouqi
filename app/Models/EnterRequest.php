<?php

namespace App\Models;

use Arr;
use Illuminate\Database\Eloquent\Model;

class EnterRequest extends Model
{
    protected $guarded = [];

    public function Customer()
    {
        return $this->belongsTo(Customer::class);
    }

    public function Company()
    {
        return $this->belongsTo(ClearanceCompany::class, 'clearance_company_id', 'id');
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
        return $this->belongsTo(EnterRequestStatus::class, 'status_id');
    }

    public function Cars()
    {
        return $this->hasMany(EnterRequestCar::class);
    }

    public function Files()
    {
        return $this->hasMany(EnterRequestFile::class);
    }

    public function WarehouseItems()
    {
        return $this->hasMany(WarehouseItems::class, 'enter_request_id')
            ->when(request()->routeIs('warehouses.report.products'), function ($query) {
                $query->when(request('warehouse_id'), function ($query) {
                    return $query->whereHas('LocationLine.Location', function ($query) {
                        $query->where('warehouse_id', request('warehouse_id'));
                    });
                })->when(request('product_id'), function ($query) {
                    return $query->where('product_id', request('product_id'));
                })->when(request('enter_request_id'), function ($query) {
                    return $query->where('enter_request_id', request('enter_request_id'));
                });
            });
    }

    /** Every outbound that releases stock from this inbound, alone or together with other inbounds. */
    public function Outbounds()
    {
        return $this->belongsToMany(Outbound::class, Outbound::ENTER_REQUEST_PIVOT);
    }

    public function LastOutbound()
    {
        return $this->Outbounds()
            ->orderBy('date', 'desc')
            ->whereIn('status_id', [OutboundStatus::VALIDATION, OutboundStatus::AUTHORIZATION, OutboundStatus::APPROVED])
            ->first();
    }


}
