@php
    $total_qty = $warehouseItems->sum('quantity');
    $total_other_qty = $warehouseItems->sum('other_quantity');
    $total_remaining_qty = $warehouseItems->sum(fn($item) =>  $item->quantity - $item->SumOutboundItems());
    $total_remaining_other_qty = $warehouseItems->sum(fn($item) => $item->other_quantity - $item->SumOutboundItemsOtherQuantity());
    $total_custom_value = $warehouseItems->sum('custom_value');
    $total_gross_weight = $warehouseItems->sum('gross_weight');
    $total_net_weight = $warehouseItems->sum('net_weight');
@endphp
<div class="card">
    <div class="card-header">
        <div class="card-title"> {{ __('Product Items') }}</div>
    </div>
    <div class="card-body">
        <div class="table-responsive">
            <table class="table table-rounded table-bordered text-center table-striped">
                <thead>
                <tr class="fw-semibold fs-7 py-4">
                    <th class="text-primary">{{ __('Product') }}</th>
                    <th class="text-primary">{{ __('UoM') }}</th>
                    <th class="text-primary">{{ __('Qty') }}</th>
                    <th class="text-primary">{{ __('Remaining Qty') }}</th>
                    <th class="text-primary">{{ __('Other Qty') }}</th>
                    <th class="text-primary">{{ __('Remaining Other Qty') }}</th>
                    <th class="text-primary">{{ __('Customs Tariff') }}</th>
                    <th class="text-primary">{{ __('Customs Value') }}</th>
                    <th class="text-primary">{{ __('Gross Weight') }}</th>
                    <th class="text-primary">{{ __('Net Weight') }}</th>
                </tr>
                </thead>
                <tbody>
                @foreach($warehouseItems as $item)
                    <tr class="py-5 fw-semibold  border-bottom border-gray-300 fs-7 ">
                        <td class="fs-8">{{$item?->product->name}}</td>
                        <td>{{$item?->product?->UnitMeasure?->name}}</td>
                        <td>{{$item?->quantity}}</td>
                        <td>{{$item?->quantity - $item?->SumOutboundItems()}}</td>
                        <td>{{$item?->other_quantity ?? 0}}</td>
                        <td>{{$item?->other_quantity -$item?->SumOutboundItemsOtherQuantity()}}</td>
                        <td>{{$item?->custom_tariff_code}}</td>
                        <td>{{$item?->custom_value}}</td>
                        <td>{{$item?->gross_weight}}</td>
                        <td>{{$item?->net_weight}}</td>
                    </tr>
                @endforeach
                </tbody>
                <tfoot>
                <tr class="fw-bold fs-8">
                    <td colspan="2" class="text-danger">{{ __('Total') }}</td>
                    <td class="text-danger">{{ number_format($total_qty,4) }}</td>
                    <td class="text-danger">{{ number_format($total_remaining_qty,4) }}</td>
                    <td class="text-danger">{{ number_format($total_other_qty,4) }}</td>
                    <td class="text-danger">{{ number_format($total_remaining_other_qty,4) }}</td>
                    <td class="text-danger">---</td>
                    <td class="text-danger">{{ number_format($total_custom_value,4) }}</td>
                    <td class="text-danger">{{ number_format($total_gross_weight,4) }}</td>
                    <td class="text-danger">{{ number_format($total_net_weight,4) }}</td>
                </tr>
                </tfoot>
            </table>
        </div>
    </div>
</div>
