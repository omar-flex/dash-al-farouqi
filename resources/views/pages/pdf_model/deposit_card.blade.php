@php
    $depositNumber = $enterRequest->manifest_bound_number
        ? $enterRequest->manifest_bound_number.($enterRequest->manifest_type_number ? '/'.$enterRequest->manifest_type_number : '')
        : $enterRequest->bound_number;
    $customerName = (string) $enterRequest->Customer?->name;
    // Long company names get a smaller font so the card stays on one page.
    $customerNameSize = match (true) {
        mb_strlen($customerName) > 40 => 40,
        mb_strlen($customerName) > 25 => 48,
        default => 58,
    };
    $depositDate = $enterRequest->date
        ? \Illuminate\Support\Carbon::parse($enterRequest->date)->format('d/m/Y')
        : '';
@endphp
<!DOCTYPE html>
<html lang="ar" dir="rtl">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>{{ 'بطاقة تعريف الإيداع '.$depositNumber }}</title>
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@600;800;900&display=swap" rel="stylesheet">
    <style>
        @page {
            size: A4 portrait;
            margin: 10mm;
        }

        * {
            box-sizing: border-box;
            -webkit-print-color-adjust: exact;
            print-color-adjust: exact;
        }

        html, body {
            margin: 0;
            padding: 0;
            background: #fff;
            color: #0b2545;
            font-family: 'Cairo', Arial, sans-serif;
        }

        .deposit-card {
            display: flex;
            flex-direction: column;
            border: 3px solid #0b2545;
            border-radius: 18px;
            overflow: hidden;
        }

        .brand {
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 18px 28px;
            background: #fff;
        }

        .brand img {
            max-width: 170px;
            max-height: 64px;
        }

        .brand-title {
            text-align: center;
            font-weight: 800;
            font-size: 18px;
            line-height: 1.5;
        }

        .stripe {
            height: 14px;
            background: linear-gradient(90deg, #c1121f 0 50%, #0b2545 50% 100%);
        }

        .card-title {
            margin: 0;
            padding: 10px;
            background: #0b2545;
            color: #fff;
            text-align: center;
            font-size: 22px;
            font-weight: 800;
            letter-spacing: .5px;
        }

        .content {
            flex: 1;
            display: flex;
            flex-direction: column;
            justify-content: space-evenly;
            align-items: center;
            padding: 16px 36px;
            text-align: center;
        }

        .label {
            display: inline-block;
            margin-bottom: 12px;
            padding: 2px 22px;
            border-bottom: 4px solid #c1121f;
            font-size: 26px;
            font-weight: 800;
            color: #0b2545;
        }

        .label-en {
            display: block;
            direction: ltr;
            font-size: 14px;
            font-weight: 600;
            letter-spacing: 3px;
            text-transform: uppercase;
            color: #5c677d;
        }

        .title-sep {
            display: inline-block;
            width: 2px;
            height: 20px;
            margin: 0 14px;
            vertical-align: middle;
            background: rgba(255, 255, 255, .6);
        }

        .customer-name {
            margin: 0;
            font-size: 58px;
            font-weight: 900;
            line-height: 1.35;
            color: #0b2545;
        }

        .deposit-number {
            display: inline-block;
            min-width: 70%;
            padding: 10px 40px 22px;
            border: 6px solid #c1121f;
            border-radius: 22px;
            background: #ffd60a;
            color: #c1121f;
            font-family: Arial, sans-serif;
            font-size: 132px;
            font-weight: 900;
            line-height: 1.1;
            letter-spacing: 2px;
            white-space: nowrap;
        }

        .deposit-date {
            display: inline-block;
            padding: 8px 36px;
            border-radius: 999px;
            background: #e8eef7;
            font-family: Arial, sans-serif;
            font-size: 48px;
            font-weight: 800;
            color: #0b2545;
        }

        .footer {
            display: flex;
            justify-content: space-between;
            align-items: center;
            padding: 12px 28px;
            background: #f1f4f9;
            border-top: 2px solid #0b2545;
            font-size: 16px;
            font-weight: 600;
            color: #33415c;
        }

        .footer span[dir="ltr"] {
            font-family: Arial, sans-serif;
            font-weight: 800;
            color: #0b2545;
        }

        /* Fill whatever printable area the print dialog leaves (any margin setting). */
        @media print {
            .deposit-card {
                height: calc(100vh - 1mm);
            }
        }

        @media screen {
            .deposit-card {
                min-height: 277mm;
            }

            body {
                padding: 24px;
                background: #e9ecef;
            }

            .deposit-card {
                max-width: 210mm;
                margin: 0 auto;
                background: #fff;
                box-shadow: 0 10px 30px rgba(11, 37, 69, .15);
            }
        }
    </style>
</head>
<body>
<div class="deposit-card">
    <div class="brand">
        <img src="{{ asset('assets/media/logos/img.png') }}" alt="Al-Farouqi Logistics">
        <div class="brand-title">
            دائرة الجمارك الأردنية<br>
            بوندد الشرقية - رقم البوندد (618)
        </div>
        <img src="{{ asset('assets/media/logos/default-dark.png') }}" alt="Bonded Al Sharqeyah">
    </div>
    <div class="stripe"></div>
    <h1 class="card-title">بطاقة تعريف الإيداع<span class="title-sep"></span><bdi>Deposit ID Card</bdi></h1>

    <div class="content">
        <div>
            <div class="label">اسم العميل<span class="label-en">Customer</span></div>
            <h2 class="customer-name" style="font-size: {{ $customerNameSize }}px">{{ $customerName }}</h2>
        </div>

        <div>
            <div class="label">إيداع رقم<span class="label-en">Deposit No.</span></div>
            <div>
                <span class="deposit-number" dir="ltr">{{ $depositNumber }}</span>
            </div>
        </div>

        <div>
            <div class="label">تاريخ الإيداع<span class="label-en">Deposit Date</span></div>
            <div>
                <span class="deposit-date" dir="ltr">{{ $depositDate }}</span>
            </div>
        </div>
    </div>

    <div class="footer">
        <div>رقم البيان: <span dir="ltr">{{ $enterRequest->bound_number }}</span></div>
        <div>المستودع: <span dir="ltr">{{ $enterRequest->Warehouse?->code ?? '-' }}</span></div>
    </div>
</div>
<script>
    // Wait for the web font so the printout uses it.
    (document.fonts ? document.fonts.ready : Promise.resolve()).then(function () {
        window.print();
    });
</script>
</body>
</html>
