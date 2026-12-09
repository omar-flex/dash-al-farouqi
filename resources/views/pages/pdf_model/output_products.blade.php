@php
    // An outbound can release stock from several inbounds of one customer.
    // This form is per car, so it names the inbounds of the goods on this car.
    $inbounds = $outbound->inbounds();
    $carInboundIds = $items->map(fn ($item) => $item->WarehouseItem?->enter_request_id)->filter()->unique();
    $carInbounds = $inbounds->whereIn('id', $carInboundIds->all())->values();
    $carInbounds = $carInbounds->isNotEmpty() ? $carInbounds : $inbounds;
    $showItemInbound = $inbounds->count() > 1;
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title> {{ 'نموذج إخراج بضاعة '. " ($car_id) " . $outbound->outbound_number  }}</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.0/dist/css/bootstrap.min.css" rel="stylesheet">
    <style>
        body {
            font-family: Arial, sans-serif;
        }

        .print-bordered th,
        .print-bordered td {
            border: 1px solid #555 !important;
            vertical-align: middle;
        }

        .print-bordered th {
            background-color: #f1f1f1 !important;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        .info-table {
            table-layout: fixed;
        }

        .signatures {
            break-inside: avoid;
            page-break-inside: avoid;
        }

        /* "label: ________" where the line fills the rest of the column. */
        .signature-line {
            display: flex;
            align-items: flex-end;
            gap: 8px;
            margin-bottom: 14px;
        }

        .signature-line span {
            white-space: nowrap;
        }

        .signature-line i {
            flex: 1;
            border-bottom: 1px solid #000;
        }

        .info-table th,
        .info-table td {
            padding: 6px 8px;
            font-size: 14px;
            text-align: start;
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
        <h5 class="fw-bold">نموذج إخراج بضاعة</h5>
    </div>

    <table class="table print-bordered info-table mt-3">
        <colgroup>
            <col style="width: 25%">
            <col style="width: 25%">
            <col style="width: 25%">
            <col style="width: 25%">
        </colgroup>
        <tbody>
        <tr>
            <th colspan="2">اسم الشركة المالكة للبضاعة (الجهة الخاصة)</th>
            <td colspan="2">{{ $inbounds->first()?->Customer?->name }}</td>
        </tr>
        <tr>
            <th>رقم الايداع</th>
            <td>
                @foreach($carInbounds as $inbound)
                    <div dir="ltr" class="text-end">{{ $inbound->bound_number }}</div>
                @endforeach
            </td>
            <th>الرقم الضريبي</th>
            <td>{{ $inbounds->first()?->Customer?->tax_number }}</td>
        </tr>
        <tr>
            <th>رقم البيان الجمركي</th>
            <td>{{ $outbound->outbound_number }}</td>
            <th>تاريخ البيان</th>
            <td>{{\Illuminate\Support\Carbon::parse($outbound->manifest_date)->format('Y/m/d')}}</td>
        </tr>
        <tr>
            <th>اسم شركة التخليص</th>
            <td>{{ $carInbounds->map(fn ($inbound) => $inbound->Company?->name)->filter()->unique()->implode(' / ') }}</td>
            <th>تاريخ الإخراج</th>
            <td>{{\Illuminate\Support\Carbon::parse($outbound->date)->format('Y/m/d')}}</td>
        </tr>
        </tbody>
    </table>

    <h4 class="mb-2 fw-bold" style="color:#0c5cc3">تفاصيل البضاعة:</h4>

    <table class="table print-bordered mt-3 text-center">
        <thead>
        <tr>
            <th>رقم</th>
            <th>وصف الصنف</th>
            @if($showItemInbound)
                <th>رقم الايداع</th>
            @endif
            <th>نوع العبوة</th>
            <th> الكمية</th>
            <th>الوزن القائم</th>
            <th>الوزن الصافي</th>
        </tr>
        </thead>
        <tbody>
        @foreach($items as $key => $item)
            <tr>
                <td>{{ ++$key }}</td>
                <td>{{$item->WarehouseItem?->Product?->name}}</td>
                @if($showItemInbound)
                    <td dir="ltr">{{ $inbounds->firstWhere('id', $item->WarehouseItem?->enter_request_id)?->bound_number }}</td>
                @endif
                <td>{{ $item->WarehouseItem->Product?->UnitMeasure?->name }}</td>
                <td>{{ $item->quantity }}</td>
                <td>@if(filled($item->gross_weight)){{ $item->gross_weight }} كغم@endif</td>
                <td>@if(filled($item->net_weight)){{ $item->net_weight }} كغم@endif</td>
            </tr>
        @endforeach
        </tbody>
    </table>

    <h4 class="my-2 fw-bold" style="color:#0c5cc3">التعهد:</h4>


    <div class="row">
        <div class="col-12">
            <div class="mt-1">
                نقر نحن شركة ............................................................ بأن البضاعة أعلاه قد تم إخراجها من مستودعات
                بوندد الشرقية تحت إشراف الجمارك ووفقاً للإجراءات القانونية، وتتحمل الشركة كامل المسؤولية المالية او
                القانونية وخلافه عن البضاعة المستلمه .
            </div>
            <p class="fw-bold fs-5 text-decoration-underline mt-3 mb-0">تم استلام البضاعة أعلاه كاملة وخالية من العيوب.</p>
        </div>
    </div>

    {{-- Kept in one piece: with many lines the whole block moves to the next page. --}}
    <div class="row signatures">
        <div class="col-4 mt-4">
            <div class="mb-2 fw-bold">توقيع ممثل الشركة:</div>
            <div class="signature-line"><span>الاسم:</span><i></i></div>
            <div class="signature-line"><span>المسمى الوظيفي:</span><i></i></div>
            <div class="signature-line"><span>التوقيع:</span><i></i></div>
            <div class="signature-line"><span>الختم:</span><i></i></div>
        </div>

        <div class="col-4 mt-4">
            <div class="mb-2 fw-bold">توقيع موظف البوندد:</div>
            <div class="signature-line"><span>الاسم:</span><i></i></div>
            <div class="signature-line"><span>التوقيع:</span><i></i></div>
        </div>

        <div class="col-4 mt-4">
            <div class="mb-2 fw-bold">توقيع موظف الجمارك (إن وجد)</div>
            <div class="signature-line"><span>الاسم:</span><i></i></div>
            <div class="signature-line"><span>التوقيع:</span><i></i></div>
        </div>
    </div>
</div>
</body>
</html>
