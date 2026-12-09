<style>
    .dz-progress {
        display: none;
    }
</style>
@if(isset($outbound))
    <form action="{{ route('operation-management.outbounds.update', $outbound) }}"
          id="{{$payload->formId}}"
          method="POST"
          enctype="multipart/form-data">
        @method('PUT')
        @else
            <form action="{{ route('operation-management.outbounds.store') }}" method="POST"
                  id="{{$payload->formId}}"
                  enctype="multipart/form-data">
                @endif
                @csrf
                @php
                    $selectedInboundIds = isset($outbound) ? $outbound->enterRequestIds() : [];
                    $inbounds = $inbounds ?? (isset($outbound) ? $outbound->inbounds() : collect());
                @endphp
                <div class="row">
                    <div class="col-md-12 mb-7">
                        <label class="required fw-semibold fs-6 mb-2">{{ __('Bound Number / Enter Request') }}</label>
                        <select name="enter_request_ids[]" class="form-select form-select-solid-bg mb-2"
                                id="outbounds" multiple
                                data-placeholder="{{ __('Select one or more Bound Numbers') }}">
                            @foreach($payload->bound_numbers as $bound_number )
                                <option value="{{$bound_number->id}}"
                                        data-bound-number="{{ $bound_number->bound_number }}"
                                        data-customer-id="{{ $bound_number->customer_id }}"
                                        @selected(in_array($bound_number->id, $selectedInboundIds, true))>
                                    {{ $bound_number->bound_number }} — {{ $bound_number->Customer?->name }}
                                </option>
                            @endforeach
                        </select>
                        <div class="text-muted fs-7">
                            {{ __('One outbound can cover several bound numbers of the same customer.') }}
                        </div>
                    </div>
                    <div class="col-md-3 mb-7">
                        <label class="required fw-semibold fs-6 mb-2">{{ __('Manifest Out Bound Number') }}</label>
                        <input type="text" name="manifest_outbound_number"
                               class="form-control form-control-solid-bg mb-2"
                               placeholder="{{ __('Manifest Out bound Number') }}"
                               @isset($outbound) value="{{ $outbound->manifest_outbound_number }}" @endisset>
                    </div>
                    <div class="col-md-3 mb-7">
                        <label class="required fw-semibold fs-6 mb-2">{{ __('Manifest Type Number') }}</label>
                        <input type="text" name="manifest_type_number"
                               class="form-control form-control-solid-bg mb-2"
                               placeholder="{{ __('Manifest type number') }}"
                               @isset($outbound) value="{{ $outbound->manifest_type_number }}" @endisset>
                    </div>
                    <div class="col-md-3 mb-7">
                        <label class="required fw-semibold fs-6 mb-2"> {{ __('Custom Entry Center') }}</label>
                        <input type="text" name="customs_entry_center"
                               class="form-control form-control-solid-bg mb-2"
                               placeholder="{{ __('Custom Entry Center') }}"
                               @isset($outbound) value="{{ $outbound->customs_entry_center }}" @endisset>
                    </div>
                    <div class="col-md-3 mb-7">
                        <label class="required fw-semibold fs-6 mb-2">{{ __('Manifest Year') }}</label>
                        <input type="text" name="manifest_year"
                               class="form-control form-control-solid-bg mb-2"
                               placeholder="{{ __('Manifest Year') }}"
                               @isset($outbound) value="{{ $outbound->manifest_year }}" @endisset>
                    </div>
                    <div class="col-md-3 mb-7">
                        <label class="required fw-semibold fs-6 mb-2">{{ __('Manifest Date') }}</label>
                        <input type="date" name="manifest_date" id="manifest_date"
                               class="form-control form-control-solid-bg mb-2"
                               placeholder="{{ __('Manifest Date') }}"
                               @isset($outbound) value="{{ $outbound->manifest_date }}" @endisset>
                    </div>

                    <div class="col-md-3 mb-7">
                        <label class="required fw-semibold fs-6 mb-2">{{ __('Quantity of Car') }}</label>
                        <input type="number" step="any" min="0"
                               class="form-control form-control-solid-bg mb-2"
                               placeholder="{{ __('Quantity of Car') }}"
                               name="quantity_car"
                               @isset($outbound) value="{{ $outbound->quantity_car }}" @endisset>
                    </div>
                    <div class="col-md-3 mb-7">
                        <label class="required fw-semibold fs-6 mb-2">{{ __('Quantity of Packages') }}</label>
                        <input type="number" step="any" name="quantity_packages" min="0"
                               class="form-control form-control-solid-bg mb-2"
                               placeholder="{{ __('Quantity of Packages') }}"
                               @isset($outbound) value="{{ $outbound->quantity_packages }}" @endisset>
                    </div>
                    <div class="col-md-3 mb-7">
                        <label class="required fw-semibold fs-6 mb-2">{{ __('Total cost') }}</label>
                        <input type="number" step="any" name="total_cost" min="0"
                               class="form-control form-control-solid-bg mb-2"
                               placeholder="{{ __('Total cost') }}"
                               @isset($outbound) value="{{ $outbound->total_cost }}" @endisset>
                    </div>
                    <div class="col-md-3 mb-7">
                        <label class="required fw-semibold fs-6 mb-2">{{ __('Gross weight') }}</label>
                        <div class="input-group  mb-5">
                            <input type="number" step="any" name="gross_weight" min="0"
                                   class="form-control form-control-solid-bg "
                                   placeholder="{{ __('Gross weight') }}"
                                   @isset($outbound) value="{{ $outbound->gross_weight }}" @endisset>
                            <span class="input-group-text" id="inputGroup-sizing-default">{{ __('kg') }}</span>
                        </div>
                    </div>
                    <div class="col-md-3 mb-7">
                        <label class="required fw-semibold fs-6 mb-2">{{ __('Net weight') }}</label>
                        <div class="input-group  mb-5">
                            <input type="number" step="any" name="net_weight" min="0"
                                   class="form-control form-control-solid-bg"
                                   placeholder="{{ __('Net weight') }}"
                                   @isset($outbound) value="{{ $outbound->net_weight }}" @endisset>
                            <span class="input-group-text" id="inputGroup-sizing-default">{{ __('kg') }}</span>
                        </div>
                    </div>
                    @isset($outbound)
                        <div class="col-md-3 mb-7">
                            <label class="fw-semibold fs-6 mb-2"> {{ __('Country') }} </label>
                            <div class="input-group mb-5">
                                <input type="text" class="form-control form-control-solid-bg"
                                       value="{{ $inbounds->contains(fn ($inbound) => ! $inbound->Country) ? __('Multiple Countries') : $inbounds->map(fn ($inbound) => $inbound->Country->name)->unique()->implode(' / ') }}"
                                       disabled>
                            </div>
                        </div>

                        <div class="col-md-3 mb-7">
                            <label class="fw-semibold fs-6 mb-2"> {{ __('Warehouse') }} </label>
                            <div class="input-group mb-5">
                                <input type="text" class="form-control form-control-solid-bg"
                                       value="{{ $inbounds->map(fn ($inbound) => $inbound->Warehouse?->code)->filter()->unique()->implode(' / ') }}"
                                       disabled>
                            </div>
                        </div>

                        <div class="col-md-2 mb-7">
                            <label class="required fw-semibold fs-6 mb-2">{{ __('Bound CPM per BL') }}</label>
                            <input type="number" step="any" name="cpm" min="0"
                                   class="form-control form-control-solid-bg mb-2"
                                   placeholder="CPM"
                                   @isset($outbound) value="{{ $inbounds->sum(fn ($inbound) => (float) $inbound->cpm) }}" @endisset disabled>
                        </div>
                        <div class="col-md-3 mb-7">
                            <label class="fw-semibold fs-6 mb-2">{{ __('Cpm Result') }}</label>
                            <input type="number" step="any" min="0" disabled
                                   class="form-control form-control-solid-bg mb-2"
                                   placeholder="{{ __('Cpm Result') }}" value="{{ $outbound->cpm_result }}">
                        </div>
                    @endisset

                    <div class="col-md-3 mb-7">
                        <label class="required fw-semibold fs-6 mb-2">{{ __('Date') }}</label>
                        <input type="date" name="date" id="date"
                               class="form-control form-control-solid-bg mb-2"
                               placeholder="{{ __('Date') }}"
                               @isset($outbound) value="{{ $outbound->date }}" @endisset>
                    </div>
                    @if(!isset($outbound))
                        <div class="col-md-8">

                        </div>
                    @endisset
                    <div class="col-md-6 mb-7">
                        <label class="required fw-semibold fs-6 mb-2"> {{ __('General description Goods') }}</label>
                        <textarea class="form-control form-control-solid-bg mb-2" name="general_description_goods" style="min-height: 30px" placeholder="{{ __('General description Goods') }}">@isset($outbound){{ $outbound->general_description_goods }}@endisset</textarea>
                    </div>
                    <div class="col-md-6 mb-7">
                        <label class="fw-semibold fs-6 mb-2"> {{ __('Notes') }}</label>
                        <textarea class="form-control form-control-solid-bg mb-2" name="notes" style="min-height: 30px" placeholder="{{ __('Notes') }}">@isset($outbound){{ $outbound->notes }}@endisset</textarea>
                    </div>

                    @isset($outbound)
                        <div class="d-flex justify-content-start">
                            <label class="fw-semibold mb-2 me-2">{{ __('Customs Manifest Status') }}</label>
                            <a class="cursor-pointer"
                               href="{{route('operation-management.outbounds.receipt-delivery-commitment-form.pdf',$outbound)}}" target="_blank">
                                <i class="fa-sharp-duotone fa-solid fa-file-download fa-sm text-danger"></i>
                                {{ __('Receipt and Delivery Commitment Form') }}
                            </a>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="form-check form-check-sm">
                                <input class="form-check-input" type="checkbox" value="{{$outbound->customs_department_representative}}"
                                       @if($outbound->customs_department_representative) checked @endif
                                       id="customs_department_representative"  name="customs_department_representative"/>
                                <label class="form-check-label text-dark fw-bold"
                                       for="customs_department_representative">
                                    {{ __('Customs Department Representative') }}
                                </label>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="form-check form-check-sm">
                                <input class="form-check-input" type="checkbox" value="{{$outbound->scanning_archiving}}"
                                       id="scanning_archiving" name="scanning_archiving" @if($outbound->scanning_archiving) checked @endif/>
                                <label class="form-check-label text-dark fw-bold" for="scanning_archiving">
                                    {{ __('Scanning and Archiving') }}
                                </label>
                            </div>
                        </div>
                        <div class="col-md-4 mb-3">
                            <div class="form-check form-check-sm">
                                <input class="form-check-input" type="checkbox" value="{{$outbound->clearance_company_representative}}"
                                       id="clearance_company_representative"   name="clearance_company_representative"
                                       @if($outbound->clearance_company_representative) checked @endif/>
                                <label class="form-check-label text-dark fw-bold"
                                       for="clearance_company_representative">
                                    {{ __('Clearance Company Representative') }}
                                </label>
                            </div>
                        </div>
                        <br>
                    @endisset

                    <div class="col-md-8 mb-7">
                        <label class="fw-semibold fs-6 mb-2 required">{{ __('Attached') }}</label>
                        @if(isset($outbound))
                            @foreach($outbound->files as $file)
                                <div class="d-flex align-items-center col-md-4 mb-7 border-1 border-dashed p-2"
                                     id="file_{{$file->id}}">
                                    <div class="symbol symbol-30px me-5">
                                        <img alt="Icon" src="{{$file->getIcon()}}">
                                    </div>
                                    <div class="fw-semibold">
                                        <a class="fs-6 fw-bold text-gray-900 text-hover-primary filename"
                                           target="_blank"
                                           href="{{$file->getUrl()}}" id="filename_{{$file->id}}"
                                           title="{{$file->filename}}">{{\Illuminate\Support\Str::limit($file->filename,20)}}</a>
                                    </div>

                                    <a class="btn btn-clean btn-sm btn-icon btn-icon-danger btn-active-light-danger ms-auto file_remove_btn"
                                       id="{{$file->id}}" title="{{ __('File Delete') }}">
                                        <i class="fas fa-trash-alt fa-xl"></i>
                                    </a>
                                </div>
                            @endforeach
                        @endif
                        <div class="fv-row mb-2">
                            <div class="dropzone" id="dropzone">
                                <div class="dz-message needsclick">
                                    <i class="ki-duotone ki-file-up text-primary fs-3x">
                                        <span class="path1"></span>
                                        <span class="path2"></span>
                                    </i>
                                    <div class="ms-4">
                                        <h3 class="fs-5 fw-bold text-gray-900 mb-1">
                                            {{ __('Drop files here or click to upload.') }}
                                        </h3>
                                        <span class="fs-7 fw-semi bold text-gray-500">{{ __('Upload files') }}</span
                                        >
                                    </div>
                                </div>
                            </div>
                        </div>
                        <div class="text-muted fs-7">{{ __('Set Manifest.') }}</div>

                    </div>

                    <div class="col-md-12 form-group">

                        @if(isset($outbound))
                            @if($outbound->status_id == \App\Models\EnterRequestStatus::DRAFT)
                                <input type="submit" class="btn btn-light-warning btn-sm float-end"
                                       value="{{ __('Save as Draft') }}"
                                       id="btn-draft">
                                <input type="submit" class="btn btn-light-success btn-sm float-end mx-2"
                                       value="{{ __('Submitted') }}"
                                       id="btn-submit">
                            @else
                                <input type="submit" class="btn btn-light-success btn-sm float-end mx-2"
                                       value="{{ __('Save') }}"
                                       id="btn-submit">
                            @endif
                        @else
                            <input type="submit" class="btn btn-light-warning btn-sm float-end"
                                   value="{{ __('Save as Draft') }}"
                                   id="btn-draft">
                            <input type="submit" class="btn btn-light-success btn-sm float-end mx-2"
                                   value="{{ __('Submitted') }}"
                                   id="btn-submit">
                        @endif
                    </div>
                </div>


            </form>

    </form>

    <script>
        $(document).ready(function () {

            @isset($outbound)
            $(document).on("change", "#clearance_company_representative,#scanning_archiving,#customs_department_representative", function () {
                let val = $(this).val()
                if (val === '1') {
                    $(this).val(0)
                } else {
                    $(this).val(1)
                }
            });
            @endisset

            let clickedButton = null;

            $('input[type="submit"]').click(function () {
                clickedButton = $(this).attr('id');
            });

            $('#outboundForm').submit(function (e) {
                $(".span_error").each(function () {
                    $(this).remove()
                });
                e.preventDefault();
                $("#btn-submit,#btn-save").prop("disabled", false)
                var form = $(this);
                let formData = new FormData(this);
                if (clickedButton) {
                    formData.append('button_clicked', clickedButton);
                }
                myDropzone.files.forEach(function (file, index) {
                    formData.append('files[' + index + ']', file);
                });

                var url = form.attr('action');
                $.ajax({
                    type: "POST",
                    url: url,
                    data: formData,
                    dataType: "json",
                    contentType: false,
                    cache: false,
                    processData: false,
                    success: function (data) {
                        if (data.status === 422) {
                            $("#btn-submit,#btn-save").prop("disabled", false)
                            showFormErrors(data.errors);
                        } else {
                            toastr.success(data.message);
                            $('#modal').modal('hide');
                            $('#modal-body').empty()
                            window.LaravelDataTables['{{$payload->tableId}}'].ajax.reload();
                        }
                    },
                    error: function (xhr, ajaxOptions, thrownError) {
                        $("#btn-submit,#btn-save").prop("disabled", false)
                        if (xhr.status === 422 && xhr.responseJSON?.errors) {
                            showFormErrors(xhr.responseJSON.errors);
                            return;
                        }
                        toastr.error(xhr.status + ' : ' + (xhr.responseJSON?.exception || xhr.responseJSON?.message || thrownError));
                    }
                });
            });

            // Show each validation message under its field. Array fields such as
            // enter_request_ids[] report as "enter_request_ids" or "enter_request_ids.0".
            function showFormErrors(errors) {
                const form = $('#outboundForm');
                $.each(errors || {}, function (index, value) {
                    const message = Array.isArray(value) ? value[0] : value;
                    let field = form.find('[name="' + index + '"]');
                    if (!field.length) {
                        field = form.find('[name="' + index.split('.')[0] + '[]"]');
                    }
                    const error = $('<span>', {class: 'text-danger span_error d-block', text: ' ' + message});
                    const parentWithColMd = field.closest('[class*="col-md-"]');
                    if (parentWithColMd.length) {
                        parentWithColMd.append(error);
                    } else if (field.length) {
                        field.parent().append(error);
                    } else {
                        toastr.error(message);
                    }
                });
                toastr.error(@js(__('Oops,there were an errors...')));
            }

            const boundNumbers = $('#outbounds');

            boundNumbers.select2({
                dropdownParent: $('#modal'),
                width: '100%',
                // The list shows "bound number — customer"; the chosen tags only the number.
                templateSelection: function (item) {
                    return $(item.element).data('bound-number') || item.text;
                },
            });

            // One outbound serves one customer: after the first choice, only that
            // customer's bound numbers stay selectable.
            function limitBoundNumbersToCustomer() {
                const customerId = boundNumbers.find('option:selected').first().data('customer-id');
                boundNumbers.find('option').each(function () {
                    const otherCustomer = customerId !== undefined && $(this).data('customer-id') != customerId;
                    $(this).prop('disabled', otherCustomer && !this.selected);
                });
            }

            boundNumbers.on('change', limitBoundNumbersToCustomer);
            limitBoundNumbersToCustomer();


            let myDropzone = new Dropzone("#dropzone", {
                url: "#",
                acceptedFiles: "application/pdf,image/*",
                autoProcessQueue: false,
                uploadMultiple: true,
                paramName: "images",
                maxFiles: 10,
                maxFilesize: 10,
                addRemoveLinks: true,
            });

            $(document).on('click', '.file_remove_btn', function () {
                var id = $(this).attr('id');
                Swal.fire({
                    title: @js(__('Are you sure?')),
                    text: @js(__("You won't be able to revert this!")),
                    icon: 'warning',
                    showCancelButton: true,
                    confirmButtonColor: '#3085d6',
                    cancelButtonColor: '#d33',
                    confirmButtonText: @js(__('Yes, delete it!'))
                }).then(function (result) {
                    if (result.value) {
                        $.ajax({
                            headers: {
                                'X-CSRF-TOKEN': '{{ csrf_token() }}'
                            },
                            url: '/operation-management/outbounds/files/' + id,
                            method: 'delete',
                            success: function (data) {
                                $('#file_' + id).fadeOut('slow', function () {
                                    $('#file_' + id).remove();
                                });
                                toastr.success(@js(__('Your File has been removed')));
                            },
                            error: function (xhr, ajaxOptions, thrownError) {
                                toastr.error(xhr.status + ' : ' + xhr.responseJSON.exception);
                            }
                        });
                    }
                });

            });
        });
    </script>

