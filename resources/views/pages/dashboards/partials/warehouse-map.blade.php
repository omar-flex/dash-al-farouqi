{{--
    Interactive warehouse map: stock on hand and capacity in use per location line.
    Expects $warehouseMap = ['warehouses' => ..., 'customers' => ..., 'categories' => ...].
    The data itself is loaded by public/assets/js/custom/apps/warehouse-map/warehouse-map.js.
--}}
@php
    $direction = app()->isLocale('ar') ? 'rtl' : 'ltr';
    $versioned = fn (string $path) => $path.'?v='.filemtime(public_path($path));

    addCssFile($versioned('assets/css/custom/warehouse-map.css'));
    addJavascriptFile($versioned('assets/js/custom/apps/warehouse-map/warehouse-map.js'));
@endphp

<div id="warehouse-map" class="wm-root d-flex flex-column gap-5" dir="{{ $direction }}">
    {{-- One filter row scoping everything below it --}}
    <section class="card" aria-labelledby="wm-title">
        <div class="card-body p-5 p-lg-6">
            <div class="d-flex flex-wrap align-items-start justify-content-between gap-3 mb-5">
                <div>
                    <h1 id="wm-title" class="fw-bold fs-2 mb-1">{{ __('warehouse_map.title') }}</h1>
                    <p class="text-gray-600 fs-7 mb-0">{{ __('warehouse_map.intro') }}</p>
                </div>
                <div class="d-flex align-items-center gap-3">
                    <span class="text-gray-600 fs-7" id="wm-status" role="status" aria-live="polite"></span>
                    <button type="button" class="btn btn-sm btn-light" id="wm-reset">
                        <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                        {{ __('warehouse_map.reset') }}
                    </button>
                </div>
            </div>

            <form id="wm-filters" class="row g-3" role="search" aria-label="{{ __('warehouse_map.filters') }}">
                <div class="col-6 col-lg-2">
                    <label for="wm-warehouse" class="form-label fs-7 mb-1">{{ __('warehouse_map.warehouse') }}</label>
                    <select id="wm-warehouse" name="warehouse_id" class="form-select form-select-sm form-select-solid"
                            data-control="select2" data-allow-clear="true" data-dir="{{ $direction }}"
                            data-placeholder="{{ __('warehouse_map.all_warehouses') }}">
                        <option></option>
                        @foreach($warehouseMap['warehouses'] as $warehouse)
                            <option value="{{ $warehouse->id }}">{{ $warehouse->code }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-3">
                    <label for="wm-customer" class="form-label fs-7 mb-1">{{ __('warehouse_map.customer') }}</label>
                    <select id="wm-customer" name="customer_id" class="form-select form-select-sm form-select-solid"
                            data-control="select2" data-allow-clear="true" data-dir="{{ $direction }}"
                            data-placeholder="{{ __('warehouse_map.all_customers') }}">
                        <option></option>
                        @foreach($warehouseMap['customers'] as $customer)
                            <option value="{{ $customer->id }}">{{ $customer->name }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-12 col-lg-3">
                    <label for="wm-product" class="form-label fs-7 mb-1">{{ __('warehouse_map.product') }}</label>
                    <select id="wm-product" name="product_id" class="form-select form-select-sm form-select-solid">
                        <option></option>
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="wm-category" class="form-label fs-7 mb-1">{{ __('warehouse_map.storage_type') }}</label>
                    <select id="wm-category" name="category_id" class="form-select form-select-sm form-select-solid"
                            data-control="select2" data-allow-clear="true" data-hide-search="true" data-dir="{{ $direction }}"
                            data-placeholder="{{ __('warehouse_map.all_storage_types') }}">
                        <option></option>
                        @foreach($warehouseMap['categories'] as $category)
                            <option value="{{ $category->id }}">{{ ucfirst($category->name) }}</option>
                        @endforeach
                    </select>
                </div>
                <div class="col-6 col-lg-2">
                    <label for="wm-search" class="form-label fs-7 mb-1">{{ __('warehouse_map.search') }}</label>
                    <input id="wm-search" name="q" type="search" maxlength="100" autocomplete="off"
                           class="form-control form-control-sm form-control-solid"
                           placeholder="{{ __('warehouse_map.search_placeholder') }}">
                </div>
            </form>

            <p class="wm-note mt-4 mb-0" id="wm-note" hidden></p>
        </div>
    </section>

    <section class="wm-kpis wm-live" id="wm-kpis" aria-label="{{ __('warehouse_map.summary') }}"></section>

    <div class="row g-5">
        <div class="col-xl-8 order-2 order-xl-1">
            <section class="card h-100" aria-labelledby="wm-stage-title">
                <div class="card-header border-0 align-items-start pt-5 px-5 px-lg-6 gap-3 min-h-auto">
                    <div class="wm-live">
                        <h2 id="wm-stage-title" class="fw-bold fs-3 mb-1">&nbsp;</h2>
                        <p id="wm-stage-summary" class="text-gray-600 fs-7 mb-0">&nbsp;</p>
                    </div>
                    <div class="d-flex flex-wrap align-items-center gap-3">
                        <div class="wm-seg" role="radiogroup" aria-label="{{ __('warehouse_map.show') }}">
                            <input type="radio" name="wm-metric" id="wm-metric-occupancy" value="occupancy">
                            <label for="wm-metric-occupancy">{{ __('warehouse_map.occupancy') }}</label>
                            <input type="radio" name="wm-metric" id="wm-metric-quantity" value="quantity">
                            <label for="wm-metric-quantity">{{ __('warehouse_map.quantity') }}</label>
                        </div>
                        <div class="wm-seg" role="radiogroup" aria-label="{{ __('warehouse_map.view') }}">
                            <input type="radio" name="wm-view" id="wm-view-3d" value="3d">
                            <label for="wm-view-3d">{{ __('warehouse_map.view_3d') }}</label>
                            <input type="radio" name="wm-view" id="wm-view-2d" value="2d">
                            <label for="wm-view-2d">{{ __('warehouse_map.view_2d') }}</label>
                            <input type="radio" name="wm-view" id="wm-view-table" value="table">
                            <label for="wm-view-table">{{ __('warehouse_map.view_table') }}</label>
                        </div>
                        <div class="wm-rotate" id="wm-rotate">
                            <button type="button" class="btn btn-sm btn-icon btn-light" data-turn="-1"
                                    title="{{ __('warehouse_map.rotate_left') }}" aria-label="{{ __('warehouse_map.rotate_left') }}">
                                <i class="fa-solid fa-rotate-left" aria-hidden="true"></i>
                            </button>
                            <button type="button" class="btn btn-sm btn-icon btn-light" data-turn="1"
                                    title="{{ __('warehouse_map.rotate_right') }}" aria-label="{{ __('warehouse_map.rotate_right') }}">
                                <i class="fa-solid fa-rotate-right" aria-hidden="true"></i>
                            </button>
                        </div>
                    </div>
                </div>
                <div class="card-body px-5 px-lg-6 pt-4 pb-5">
                    <div class="wm-stage wm-live" id="wm-stage"></div>
                    <div class="wm-legend" id="wm-legend"></div>
                </div>
            </section>
        </div>

        <div class="col-xl-4 order-1 order-xl-2">
            <section class="card h-100" aria-labelledby="wm-nav-title">
                <div class="card-header border-0 pt-5 px-5 min-h-auto">
                    <h2 id="wm-nav-title" class="fw-bold fs-3 mb-0">{{ __('warehouse_map.warehouses') }}</h2>
                </div>
                <div class="card-body px-3 pt-3 pb-4">
                    <div class="wm-nav wm-live" id="wm-nav"></div>
                </div>
            </section>
        </div>
    </div>

    <section class="card" id="wm-detail" aria-labelledby="wm-detail-title" hidden>
        <div class="card-header border-0 align-items-start pt-5 px-5 px-lg-6 gap-3 min-h-auto">
            <div>
                <h2 id="wm-detail-title" class="fw-bold fs-3 mb-2"></h2>
                <div class="d-flex flex-wrap gap-2" id="wm-detail-facts"></div>
            </div>
            <button type="button" class="btn btn-sm btn-icon btn-light" id="wm-detail-close"
                    title="{{ __('warehouse_map.close') }}" aria-label="{{ __('warehouse_map.close') }}">
                <i class="fa-solid fa-xmark" aria-hidden="true"></i>
            </button>
        </div>
        <div class="card-body px-5 px-lg-6 pt-4 pb-5" id="wm-detail-body"></div>
    </section>

    <div class="wm-tooltip" id="wm-tooltip" role="tooltip" hidden></div>
</div>

@push('scripts')
    <script>
        window.warehouseMapConfig = {{ Js::from([
            'urls' => [
                'data' => route('dashboard.warehouse-map.data'),
                'products' => route('dashboard.warehouse-map.products'),
                'line' => route('dashboard.warehouse-map.line', ['line' => '__LINE__']),
            ],
            'direction' => $direction,
            'placeholders' => ['product' => __('warehouse_map.all_products')],
            'i18n' => __('warehouse_map.js'),
        ]) }};
    </script>
@endpush
