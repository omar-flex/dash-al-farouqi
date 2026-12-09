<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}" {!! printHtmlAttributes('html') !!}>
<!--begin::Head-->
<head>
    <base href=""/>
    <title>{{ config('app.name', 'Laravel') }}</title>
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta charset="utf-8"/>
    <meta name="description" content=""/>
    <meta name="keywords" content=""/>
    <meta name="viewport" content="width=device-width, initial-scale=1"/>
    <meta property="og:locale" content="{{ app()->isLocale('ar') ? 'ar_JO' : 'en_US' }}"/>
    <meta property="og:type" content="article"/>
    <meta property="og:title" content=""/>
    <link rel="canonical" href="{{ url()->current() }}"/>

    {!! includeFavicon() !!}

    <!--begin::Fonts-->
    {!! includeFonts() !!}
    <!--end::Fonts-->

    <!--begin::Global Stylesheets Bundle(used by all pages)-->
    @foreach(getGlobalAssets('css') as $path)
        {!! sprintf('<link rel="stylesheet" href="%s">', asset($path)) !!}
    @endforeach
    <link rel="stylesheet" href="https://cdn.jsdelivr.net/npm/intl-tel-input@24.6.0/build/css/intlTelInput.css">
    <style>
        .iti {
            width: 100%;
        }
    </style>
    @if(isRtlDirection())
        <style>
            /* Arabic text falls back from Inter to IBM Plex Sans Arabic; Latin text and digits keep Inter. */
            :root {
                --bs-font-sans-serif: Inter, "IBM Plex Sans Arabic", Helvetica, sans-serif;
            }
            body {
                font-family: Inter, "IBM Plex Sans Arabic", Helvetica, sans-serif;
            }
            /* The phone input renders its own LTR layout. */
            .iti input[type="tel"] {
                direction: ltr;
                text-align: right;
            }
        </style>
    @endif
    <!--end::Global Stylesheets Bundle-->

    <!--begin::Vendor Stylesheets(used by this page)-->
    @foreach(getVendors('css') as $path)
        {!! sprintf('<link rel="stylesheet" href="%s">', asset($path)) !!}
    @endforeach
    <!--end::Vendor Stylesheets-->

    <!--begin::Custom Stylesheets(optional)-->
    @foreach(getCustomCss() as $path)
        {!! sprintf('<link rel="stylesheet" href="%s">', asset($path)) !!}
    @endforeach
    <!--end::Custom Stylesheets-->

    <link rel="stylesheet" href="{{asset('assets/plugins/custom/font-awesome/css/all.min.css')}}">
    @livewireStyles
</head>
<!--end::Head-->

<!--begin::Body-->
<body {!! printHtmlClasses('body') !!} {!! printHtmlAttributes('body') !!}>
@include('layout.modal')
@include('layout.customer_modal')

@include('partials/theme-mode/_init')

@yield('content')

<!--begin::Javascript-->
<!--begin::Global Javascript Bundle(mandatory for all pages)-->
@foreach(getGlobalAssets() as $path)
    {!! sprintf('<script src="%s"></script>', asset($path)) !!}
@endforeach
<!--end::Global Javascript Bundle-->

<!--begin::Vendors Javascript(used by this page)-->
@foreach(getVendors('js') as $path)
    {!! sprintf('<script src="%s"></script>', asset($path)) !!}
@endforeach
<!--end::Vendors Javascript-->

@include('partials/_i18n-scripts')

<!--begin::Custom Javascript(optional)-->
@foreach(getCustomJs() as $path)
    {!! sprintf('<script src="%s"></script>', asset($path)) !!}
@endforeach
<script src="{{asset('intl-tel-input/intlTelInput.min.js')}}"></script>
<!--end::Custom Javascript-->
@stack('scripts')
<!--end::Javascript-->

<link rel="stylesheet" href="{{asset('assets/plugins/custom/font-awesome/js/pro.min.js')}}">

<script>
    document.addEventListener('livewire:init', () => {
        Livewire.on('success', (message) => {
            toastr.success(message);
        });
        Livewire.on('error', (message) => {
            toastr.error(message);
        });

        Livewire.on('swal', (message, icon, confirmButtonText) => {
            if (typeof icon === 'undefined') {
                icon = 'success';
            }
            if (typeof confirmButtonText === 'undefined') {
                confirmButtonText = @js(__('Ok, got it!'));
            }
            Swal.fire({
                text: message,
                icon: icon,
                buttonsStyling: false,
                confirmButtonText: confirmButtonText,
                customClass: {
                    confirmButton: 'btn btn-primary'
                }
            });
        });
    });

    $(document).ready(function () {
        $('#check-remaining-quantity').on('click', function (e) {
            e.preventDefault();

            Swal.fire({
                title: @js(__('Run inventory audit?')),
                text: @js(__('This is a read-only check. It will not change stock quantities.')),
                icon: 'info',
                showCancelButton: true,
                confirmButtonText: @js(__('Yes, proceed')),
                cancelButtonText: @js(__('Cancel')),
                reverseButtons: true
            }).then((result) => {
                if (result.isConfirmed) {
                    Swal.fire({
                        title: @js(__('Auditing...')),
                        text: @js(__('Please wait while inventory records are checked.')),
                        allowOutsideClick: false,
                        didOpen: () => {
                            Swal.showLoading();
                        }
                    });

                    $.ajax({
                        url: "{{ route('check.remaining.quantity') }}",
                        method: "POST",
                        data: {
                            _token: "{{ csrf_token() }}"
                        },
                        success: function (response) {
                            Swal.fire({
                                icon: 'success',
                                title: @js(__('Audit complete')),
                                text: response.message,
                                confirmButtonText: @js(__('OK'))
                            });
                        },
                        error: function (xhr) {
                            Swal.fire({
                                icon: 'error',
                                title: @js(__('Error!')),
                                text: @js(__('Something went wrong while running the read-only audit.')),
                                confirmButtonText: @js(__('OK'))
                            });
                            console.error(xhr.responseText);
                        }
                    });
                }
            });
        });
    });
</script>

@livewireScripts
</body>
<!--end::Body-->

</html>
