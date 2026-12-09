<x-default-layout>

    @section('title')
        {{ __('Dashboard') }}
    @endsection

    @section('breadcrumbs')
        {{ Breadcrumbs::render('dashboard') }}
    @endsection

    @if(Auth::user()->hasRole('customer'))
            <style>
                .widget-icon {
                    width: 48px;
                    height: 48px;
                    background-color: #fafafa;
                    border-radius: 50%;
                    font-size: 18px;
                    display: flex;
                    align-items: center;
                    justify-content: center;
                    cursor: pointer;
                }

                .widget-icon i {
                    color: white !important;
                }

                .bg-orange {
                    background-color: #ff6632 !important;
                }

                .bg-info {
                    background-color: #32bfff !important;
                }
            </style>
        <div class="container-fluid">
            <div class="row row-cols-1 row-cols-lg-2 row-cols-xl-4">
                {{--<div class="col">
                    <div class="card rounded-4">
                        <div class="card-body">
                            <div class="d-flex align-items-center">
                                <div class="">
                                    <p class="mb-1">Blast/Bulk</p>
                                    <p class="mb-0 badge bg-warning">0 Wait </p>
                                    <p class="mb-0 badge bg-success">0 Sending </p>
                                    <p class="mb-0 badge bg-info">20 Finish </p>
                                    <p class="mb-0 mt-2 font-13">
                                        From <strong>20</strong> Campaigns
                                    </p>
                                </div>
                                <div class="ms-auto widget-icon bg-success text-white">
                                    <i class="bi bi-broadcast"></i>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>--}}
                <div class="col">
                    <div class="card rounded-4">
                        <div class="card-body">
                            <a href="{{route('operation-management.enter_requests.index')}}">
                                <div class="d-flex align-items-center">
                                    <div class="">
                                        <p class="mb-1 fs-4 fw-bold text-dark">{{ __('Total Manifest Inbounds') }}</p>
                                        <h4 class="mb-0">{{$enterRequestCount}}</h4>
                                    </div>
                                    <div class="ms-auto widget-icon bg-primary text-white">
                                        <i class="fa-sharp-duotone fa-solid fa-truck-arrow-right"></i>
                                    </div>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>
                <div class="col">
                    <div class="card rounded-4">
                        <div class="card-body">
                            <a href="{{route('operation-management.outbounds.index')}}">
                                <div class="d-flex align-items-center">
                                    <div class="">
                                        <p class="mb-1 fs-4 fw-bold text-dark">{{ __('Total Outbound Requests') }}</p>
                                        <h4 class="mb-0">{{$enterRequestCount}}</h4>
                                    </div>
                                    <div class="ms-auto widget-icon bg-warning text-white">
                                        <i class="fa-sharp-duotone fa-solid fa-code-pull-request fa-flip-horizontal"></i>
                                    </div>
                                </div>
                            </a>
                        </div>
                    </div>
                </div>

            </div>
        </div>
    @endif


    @isset($warehouseMap)
        @include('pages.dashboards.partials.warehouse-map')
    @endisset
</x-default-layout>
