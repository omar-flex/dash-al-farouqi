<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> ﻛﺸﻒ ﺍﻟﻤﺴﺘﻮﺩﻉ {{isset($warehouse) ? $warehouse->code : ''}}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: Arial, sans-serif;
        }

        .odd {
            background-color: rgba(114, 57, 234, 0.35) !important;
        }

        .over-allocated {
            background-color: #f8d7da !important;
            color: #842029 !important;
            font-weight: bold;
        }
    </style>
</head>
<body class="container container-xxl mt-2" style="max-width: 1800px">
<div class="card p-2 border-0">
    <div class="row">
        <div class="col-4 text-end" style="margin: auto">
            <img src="{{asset('assets/media/logos/img.png')}}" alt="Left Logo" class="img-fluid"
                 style="max-width: 180px; max-height: 75px;">
        </div>
        <div class="col-4 text-center">
            <div class="text-center mb-2">
                <h3 class="mt-2">دائرة الجمارك الأردنية</h3>
            </div>
        </div>
        <div class="col-4 text-start" style="margin: auto">
            <img src="{{asset('assets/media/logos/default-dark.png')}}" alt="Right Logo" class="img-fluid"
                 style="max-width: 180px; max-height: 75px;">
        </div>
    </div>


    <div class="text-center mb-2">
        <h3>مركز جمرك عمان / قسم المستودعات العامة</h3>
        <h4>بوندد الشرقية - رقم البوندد (618)</h4>
        <h5 class="fw-bold"> ﻛﺸﻒ ﺍﻟﻤﺴﺘﻮﺩﻉ {{isset($warehouse) ? $warehouse->code : ''}}</h5>

    </div>

    <div style="text-align: center; margin-bottom: 20px;">
        <p><strong>الفترة:</strong> من {{ \Carbon\Carbon::parse($fromDate)->format('d/m/Y') }}
            إلى {{ \Carbon\Carbon::parse($toDate)->format('d/m/Y') }}</p>
    </div>

    @php
        $twoDecimalColumns = [
            'custom_value', 'remaining_custom_value',
            'gross_weight', 'remaining_gross_weight',
            'net_weight', 'remaining_net_weight',
        ];
        $formatNumber = fn (string $key, $value) => match (true) {
            $value === null || $value === '' => '',
            in_array($key, $twoDecimalColumns, true) => number_format((float) $value, 2),
            $key === 'cpm' => number_format((float) $value, 3),
            default => $value,
        };
        $formatTotal = $formatNumber;
        $formatDate = fn ($date) => $date ? \Carbon\Carbon::parse($date)->format('d/m/Y') : '-';
    @endphp

    <table class="table table-bordered mt-3 text-center">
        <thead>
        <tr>
            @foreach($columns as $key)
                <th>{{ $columnDefinitions[$key]['label'] }}</th>
            @endforeach
        </tr>
        </thead>
        <tbody>
        @foreach($customerGroups as $customer)
            <tr>
                <td colspan="{{ count($columns) }}" style="background: #0B0C10; color: #fff; font-size: 20px">
                    {{ $customer->name }} - {{ $customer->tax_number }}
                </td>
            </tr>

            @include('pages.reports.partials.warehouse-disclosure-totals')

            @foreach($customer->items as $item)
                @php
                    $loopClass = $item->remaining_quantity < 0
                        ? 'over-allocated'
                        : ($loop->iteration % 2 === 0 ? 'odd' : '');
                @endphp
                <tr>
                    @foreach($columns as $key)
                        @switch($key)
                            @case('sequence')
                                <td class="{{ $loopClass }}">{{ $loop->parent->iteration }}</td>
                                @break
                            @case('description')
                                <td class="{{ $loopClass }}" style="font-size:10px" width="400px">
                                    {{ $item->product_name }} - {{ $item->product_barcode }} - {{ $item->batch_number }}
                                </td>
                                @break
                            @case('product_name')
                                <td class="{{ $loopClass }}" style="font-size:10px">{{ $item->product_name }}</td>
                                @break
                            @case('barcode')
                                <td class="{{ $loopClass }}">{{ $item->product_barcode }}</td>
                                @break
                            @case('location')
                                <td class="{{ $loopClass }}" style="white-space: nowrap" dir="ltr">{{ $item->location }}</td>
                                @break
                            @case('remaining_quantity')
                            @case('remaining_other_quantity')
                                <td class="{{ $loopClass }}">
                                    {{ $item->{$key} }}
                                    @if($item->{$key} !== null && $item->{$key} < 0)
                                        <span title="صرف زائد">⚠</span>
                                    @endif
                                </td>
                                @break
                            @case('inbound_date')
                            @case('manifest_date')
                            @case('last_outbound_date')
                                <td class="{{ $loopClass }}">{{ $formatDate($item->{$key}) }}</td>
                                @break
                            @case('expiry_date')
                                <td class="{{ $loopClass }}">
                                    {{ \Carbon\Carbon::parse($item->inbound_date)->addYears(3)->format('d/m/Y') }}
                                </td>
                                @break
                            @case('country')
                                <td class="{{ $loopClass }}">{{ $item->country_name }}</td>
                                @break
                            @case('clearance_company')
                                <td class="{{ $loopClass }}">{{ $item->clearance_company_name }}</td>
                                @break
                            @default
                                <td class="{{ $loopClass }}">{{ $formatNumber($key, $item->{$key}) }}</td>
                        @endswitch
                    @endforeach
                </tr>
            @endforeach

            @include('pages.reports.partials.warehouse-disclosure-totals')
        @endforeach
        </tbody>
    </table>


</div>
</body>
</html>
