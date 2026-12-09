<x-default-layout>
    @section('title')
        {{ __('Warehouse Report') }}
    @endsection

    @section('breadcrumbs')
        {{ Breadcrumbs::render('warehouse.report') }}
    @endsection

    <div class="card">
        <div class="card-header border-0 pt-6">
            <div class="card-title"><h1> {{ __('Warehouses Report') }} </h1></div>
        </div>

        <div class="card-body py-4">

            <div class="row">
                <div class="col">
                    <label class="required fw-semibold fs-6 mb-2">{{ __('From Date') }}</label>
                    <input type="date" id="from_date" class="form-control form-control-solid-bg form-control-sm mb-2"
                           autocomplete="off"
                           placeholder="{{ __('From Date') }}" value="{{ now()->startOfYear()->format('Y-m-d') }}">
                </div>

                <div class="col">
                    <label class="required fw-semibold fs-6 mb-2">{{ __('To Date') }}</label>
                    <input type="date" id="to_date" class="form-control form-control-solid-bg form-control-sm mb-2"
                           autocomplete="off"
                           placeholder="{{ __('To Date') }}" value="{{ date('Y-m-d') }}">
                </div>

                <div class="col-2">
                    <label class="fw-semibold fs-6 mb-2">{{ __('Products') }}</label>
                    <select class="form-select form-select-solid form-select-sm mb-2 " id="product_filter"
                            data-control="select2" data-placeholder="{{ __('All Products') }}" data-allow-clear="true">
                        <option></option>
                        @foreach($products as $product)
                            <option value="{{$product->id}}">{{$product->name}}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-2">
                    <label class="fw-semibold fs-6 mb-2">{{ __('Inbounds') }}</label>
                    <select class="form-select form-select-solid form-select-sm mb-2" id="enter_request_filter"
                            data-control="select2" data-placeholder="{{ __('All Inbounds') }}" data-allow-clear="true">
                        <option></option>
                        @foreach($enterRequests as $enterRequest)
                            <option value="{{$enterRequest->id}}">{{$enterRequest->bound_number}}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-2">
                    <label class="fw-semibold fs-6 mb-2">{{ __('Customers') }}</label>
                    <select class="form-select form-select-solid form-select-sm mb-2 " id="customer_filter"
                            data-control="select2" data-placeholder="{{ __('All Customers') }}" data-allow-clear="true">
                        <option></option>
                        @foreach($customers as $customer)
                            <option value="{{$customer->id}}">{{$customer->name}}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-2">
                    <label class="fw-semibold fs-6 mb-2">{{ __('Warehouses') }}</label>
                    <select class="form-select form-select-solid form-select-sm mb-2 " id="warehouse_filter"
                            data-control="select2" data-placeholder="{{ __('All Warehouses') }}" data-allow-clear="true">
                        <option></option>
                        @foreach($warehouses as $warehouse)
                            <option value="{{$warehouse->id}}">{{$warehouse->code}}</option>
                        @endforeach
                    </select>
                </div>

                <div class="col-1">
                    <a class="btn btn-light-primary btn-sm mt-8 text-nowrap" id="submit"> {{ __('ui.show_report') }} </a>
                </div>

            </div>

            <div class="separator separator-dashed my-6"></div>

            <div class="d-flex flex-wrap align-items-end gap-3">
                <div style="min-width: 280px">
                    <label class="fw-semibold fs-6 mb-2" for="report_template">{{ __('Saved templates') }}</label>
                    <select class="form-select form-select-solid form-select-sm" id="report_template">
                        <option value="">{{ __('Default columns') }}</option>
                        @foreach($reportTemplates as $template)
                            <option value="{{ $template->id }}" data-columns='@json($template->columns)'>
                                {{ $template->name }}
                            </option>
                        @endforeach
                    </select>
                </div>
                <button type="button" class="btn btn-light-primary btn-sm" data-bs-toggle="collapse"
                        data-bs-target="#columns_panel" aria-expanded="false" aria-controls="columns_panel">
                    {{ __('Columns') }} <span class="badge badge-primary ms-2" id="columns_count">0</span>
                </button>
                <button type="button" class="btn btn-light-danger btn-sm d-none" id="template_delete">
                    {{ __('Delete template') }}
                </button>
            </div>

            <div class="collapse mt-5" id="columns_panel">
                <div class="border border-dashed border-gray-300 rounded p-6">
                    <div class="d-flex flex-wrap align-items-center gap-2 mb-6">
                        <span class="text-muted fs-7 me-2">{{ __('Pick the columns to show in the report.') }}</span>
                        <button type="button" class="btn btn-light btn-sm" id="columns_default">{{ __('Default') }}</button>
                        <button type="button" class="btn btn-light btn-sm" id="columns_all">{{ __('Select all') }}</button>
                        <button type="button" class="btn btn-light btn-sm" id="columns_none">{{ __('Clear') }}</button>
                    </div>

                    <div class="row g-6">
                        @foreach($reportColumnGroups as $groupKey => $groupLabel)
                            <div class="col-12 col-md-6 col-xl">
                                <div class="fw-bold fs-6 mb-4">{{ $groupLabel }}</div>
                                @foreach($reportColumns as $key => $column)
                                    @continue($column['group'] !== $groupKey)
                                    <label class="form-check form-check-sm form-check-custom form-check-solid mb-3">
                                        <input class="form-check-input report-column" type="checkbox"
                                               value="{{ $key }}" data-default="{{ $column['default'] ? '1' : '0' }}"
                                               @checked($column['default'])>
                                        <span class="form-check-label">{{ $column['label'] }}</span>
                                    </label>
                                @endforeach
                            </div>
                        @endforeach
                    </div>

                    <div class="separator separator-dashed my-6"></div>

                    <div class="d-flex flex-wrap align-items-end gap-3">
                        <div style="min-width: 280px">
                            <label class="fw-semibold fs-7 mb-2" for="template_name">{{ __('Save these columns as a template') }}</label>
                            <input type="text" id="template_name" maxlength="100"
                                   class="form-control form-control-solid form-control-sm" placeholder="{{ __('Template name') }}">
                        </div>
                        <button type="button" class="btn btn-primary btn-sm" id="template_save">{{ __('Save template') }}</button>
                    </div>
                </div>
            </div>
        </div>
    </div>


    @push('scripts')
        <script>
            const columnsStorageKey = 'warehouse-report-columns';
            const templateStorageKey = 'warehouse-report-template';
            const templatesUrl = @json(route('warehouses.report.templates.store'));
            const csrfToken = $('meta[name="csrf-token"]').attr('content');
            const templateSelect = $('#report_template');
            const columnBoxes = $('.report-column');
            const knownColumns = columnBoxes.map(function () { return this.value; }).get();
            const defaultColumns = columnBoxes.filter('[data-default="1"]').map(function () { return this.value; }).get();

            function selectedColumns() {
                return columnBoxes.filter(':checked').map(function () { return this.value; }).get();
            }

            function rememberColumns() {
                localStorage.setItem(columnsStorageKey, JSON.stringify(selectedColumns()));
                localStorage.setItem(templateStorageKey, templateSelect.val() || '');
            }

            function setColumns(keys) {
                columnBoxes.each(function () {
                    this.checked = keys.includes(this.value);
                });
                $('#columns_count').text(selectedColumns().length);
                rememberColumns();
            }

            function templateColumns(option) {
                const columns = option.data('columns');
                return Array.isArray(columns) ? columns.filter(key => knownColumns.includes(key)) : [];
            }

            function showSelectedTemplate() {
                const option = templateSelect.find('option:selected');
                const isSaved = Boolean(option.val());
                $('#template_delete').toggleClass('d-none', !isSaved);
                $('#template_name').val(isSaved ? option.text().trim() : '');
            }

            function requestError(xhr) {
                const errors = xhr.responseJSON?.errors;
                const firstError = errors ? Object.values(errors)[0]?.[0] : null;
                toastr.error(firstError || xhr.responseJSON?.message || `${xhr.status}: ${@js(__('Request failed'))}`);
            }

            // Put back what this user had last time: their template, then any changes they made on top of it.
            (function restoreColumns() {
                const savedTemplate = localStorage.getItem(templateStorageKey) || '';
                if (savedTemplate && templateSelect.find(`option[value="${savedTemplate}"]`).length) {
                    templateSelect.val(savedTemplate);
                }

                let saved = null;
                try {
                    saved = JSON.parse(localStorage.getItem(columnsStorageKey) || 'null');
                } catch (e) {
                    saved = null;
                }
                const savedKnown = Array.isArray(saved) ? saved.filter(key => knownColumns.includes(key)) : [];
                const fromTemplate = templateColumns(templateSelect.find('option:selected'));

                setColumns(savedKnown.length ? savedKnown : (fromTemplate.length ? fromTemplate : defaultColumns));
                showSelectedTemplate();
            })();

            templateSelect.on('change', function () {
                const columns = templateColumns(templateSelect.find('option:selected'));
                setColumns(columns.length ? columns : defaultColumns);
                showSelectedTemplate();
            });

            columnBoxes.on('change', function () {
                $('#columns_count').text(selectedColumns().length);
                rememberColumns();
            });

            $('#columns_default').on('click', () => setColumns(defaultColumns));
            $('#columns_all').on('click', () => setColumns(knownColumns));
            $('#columns_none').on('click', () => setColumns([]));

            $('#template_save').on('click', function () {
                const name = $('#template_name').val().trim();
                const columns = selectedColumns();
                if (!name) {
                    toastr.error(@js(__('Please enter a template name.')));
                    return;
                }
                if (!columns.length) {
                    toastr.error(@js(__('Please pick at least one column.')));
                    return;
                }

                const existing = templateSelect.find('option').filter(function () {
                    return this.value && $(this).text().trim().toLowerCase() === name.toLowerCase();
                });

                const save = () => $.ajax({
                    url: templatesUrl,
                    method: 'POST',
                    headers: {'X-CSRF-TOKEN': csrfToken},
                    data: {name: name, columns: columns},
                    dataType: 'json',
                }).done(function (data) {
                    let option = templateSelect.find(`option[value="${data.template.id}"]`);
                    if (!option.length) {
                        option = $('<option>').val(data.template.id).appendTo(templateSelect);
                    }
                    option.text(data.template.name).attr('data-columns', JSON.stringify(data.template.columns))
                        .removeData('columns');
                    templateSelect.val(data.template.id);
                    showSelectedTemplate();
                    rememberColumns();
                    toastr.success(data.message);
                }).fail(requestError);

                if (!existing.length) {
                    save();
                    return;
                }

                Swal.fire({
                    text: @js(__('Replace the columns saved in ":name"?')).replace(':name', () => existing.first().text().trim()),
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: @js(__('Yes, replace')),
                }).then(result => result.isConfirmed && save());
            });

            $('#template_delete').on('click', function () {
                const option = templateSelect.find('option:selected');
                if (!option.val()) {
                    return;
                }

                Swal.fire({
                    text: @js(__('Delete the template ":name"?')).replace(':name', () => option.text().trim()),
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonText: @js(__('Yes, delete')),
                }).then(function (result) {
                    if (!result.isConfirmed) {
                        return;
                    }
                    $.ajax({
                        url: `${templatesUrl}/${option.val()}`,
                        method: 'DELETE',
                        headers: {'X-CSRF-TOKEN': csrfToken},
                        dataType: 'json',
                    }).done(function (data) {
                        option.remove();
                        templateSelect.val('');
                        showSelectedTemplate();
                        rememberColumns();
                        toastr.success(data.message);
                    }).fail(requestError);
                });
            });

            document.getElementById('submit').addEventListener('click', function () {
                let fromDate = document.getElementById('from_date').value;
                let toDate = document.getElementById('to_date').value;
                let product_id = $('#product_filter').val();
                let enter_request_id = $('#enter_request_filter').val();
                let customer_id = $('#customer_filter').val();
                let warehouse_id = $('#warehouse_filter').val();
                if (!fromDate || !toDate) {
                    toastr.error(@js(__('Please enter both dates.')));
                    return;
                }
                let columns = selectedColumns().join(',');
                let url = `warehouses-report/products?from_date=${fromDate}&to_date=${toDate}&customer_id=${customer_id}&warehouse_id=${warehouse_id}&product_id=${product_id}&enter_request_id=${enter_request_id}&columns=${columns}`;
                window.open(url, '_blank');
            });
        </script>
    @endpush

</x-default-layout>
