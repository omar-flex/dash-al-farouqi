<style>
    #suggestions {
        position: sticky;
        top: calc(100% + 5px);
        z-index: 1000;
        width: 100%;
    }

    .span_error {
        font-size: 10px;
    }
</style>
@php
    $disabled = false;
    if(in_array($enterRequest->status_id,[\App\Models\EnterRequestStatus::AUTHORIZATION,\App\Models\EnterRequestStatus::APPROVED]))
        $disabled  = true;
@endphp
<div class="card card-flush mb-6 mb-xl-9">
    <form action="{{ route('operation-management.enter_requests.validations.store',$enterRequest->id) }}" method="POST"
          id="formValidations"
          enctype="multipart/form-data">
        @csrf
        <div class="card-header mt-6">
            <div class="card-title flex-column">
                <h2 class="mb-1"> {{ __('Validation Product Item') }}</h2>
            </div>
            <div class="card-toolbar">
                @if(!$disabled)
                    <input type="submit" class="btn btn-light-success btn-sm float-end mx-2" value="{{ __('save') }}"
                           id="btn-submit">
                    <input type="submit" class="btn btn-light-warning btn-sm float-end" value="{{ __('Save as Draft') }}"
                           id="btn-draft">
                @endif
            </div>
        </div>
        <div class="card-body p-9 pt-4">
            <div class="row px-3">
                <div class="col-2 mb-3">
                    <label class="fw-semibold fs-7 mb-3" title="{{ __('Product') }}"> {{ __('Product') }} </label>
                </div>
                <div class="col-1 mb-3">
                    <label class="fw-semibold fs-7 mb-2" title="{{ __('Unit of Measure') }}"> {{ __('UoM') }} </label>
                </div>
                <div class="col-1 mb-3">
                    <label class="fw-semibold fs-7 mb-2" title="{{ __('Quantity') }}">{{ __('Quantity') }}</label>
                </div>
                <div class="col-1 mb-3">
                    <label class="fw-semibold fs-7 mb-2" title="{{ __('Other Quantity') }}">{{ __('Other Qty') }}</label>
                </div>
                <div class="col mb-3">
                    <label class="fw-semibold fs-7 mb-2  @if(!$disabled) required @endif" title="{{ __('Customs Tariff Code') }}">{{ __('Customs Tariff Code') }}</label>
                </div>
                <div class="col mb-3">
                    <label class="fw-semibold fs-7 mb-2 @if(!$disabled) required @endif" title="{{ __('Customs Value') }}">{{ __('Customs Value') }}</label>
                </div>
                <div class="col mb-3">
                    <label class="fw-semibold fs-7 mb-2 @if(!$disabled) required @endif" title="{{ __('Gross Weight') }}">{{ __('Gross Weight') }}</label>
                </div>
                <div class="col mb-3">
                    <label class="fw-semibold fs-7 mb-2 @if(!$disabled) required @endif" title="{{ __('Net Weight') }}">{{ __('Net Weight') }}</label>
                </div>

            </div>
            @include('pages.apps.operation-management.enter-requests.sections.validation_items')
        </div>
    </form>
</div>
@push('scripts')
    <script>

        function sumCustomValue() {
            let sum = 0;
            document.querySelectorAll('input[name="custom_values[]"]').forEach(input => {
                sum += parseFloat(input.value) || 0;
            });
            return parseFloat(sum.toFixed(3));
        }
        function sumGrossWeight() {
            let sum = 0;
            document.querySelectorAll('input[name="gross_weights[]"]').forEach(input => {
                sum += parseFloat(input.value) || 0;
            });
            return parseFloat(sum.toFixed(3));
        }
        function sumNetWeight() {
            let sum = 0;
            document.querySelectorAll('input[name="net_weights[]"]').forEach(input => {
                sum += parseFloat(input.value) || 0;
            });
            return parseFloat(sum.toFixed(3));
        }


        $(document).ready(function () {

            let clickedButton = null;

            $('input[type="submit"]').click(function () {
                clickedButton = $(this).attr('id');
            });

            $('#formValidations').submit(function (e) {
                e.preventDefault();
                $(".span_error").each(function () {
                    $(this).remove()
                });
                $("#btn-submit,#btn-draft").prop("disabled", true)
                if (clickedButton === 'btn-submit') {
                    Swal.fire({
                        title: @js(__('Are you sure?')),
                        html: '<span> ' + @js(__("You won't be able to :step", ['step' => "<span class='text-danger'> ".__('Manifest Authorization').'! </span>'])) + ' </span>',
                        icon: 'warning',
                        showCancelButton: true,
                        confirmButtonColor: '#3085d6',
                        cancelButtonColor: '#d33',
                        confirmButtonText: @js(__('Yes, change it!'))
                    }).then(function (result) {
                        if (result.value) {
                             if (sumCustomValue() !== {{$enterRequest->total_cost}}){
                                toastr.error(@js(__('Sum Customs Value (:sum) Must Equal Customs Value Sum (:total)', ['total' => $enterRequest->total_cost])).replace(':sum', sumCustomValue()))
                                $("#btn-submit,#btn-draft").prop("disabled", false)
                                return false;
                            }
                            if (sumGrossWeight() !== {{$enterRequest->gross_weight}}){
                                toastr.error(@js(__('Sum Gross Weight (:sum) Must Equal Gross Weight Sum (:total)', ['total' => $enterRequest->gross_weight])).replace(':sum', sumGrossWeight()))
                                $("#btn-submit,#btn-draft").prop("disabled", false)
                                return false;
                            }
                            if (sumNetWeight() !== {{$enterRequest->net_weight}}){
                                toastr.error(@js(__('Sum Net Weight (:sum) Must Equal Net Weight Sum (:total)', ['total' => $enterRequest->net_weight])).replace(':sum', sumNetWeight()))
                                $("#btn-submit,#btn-draft").prop("disabled", false)
                                return false;
                            }
                            let form = $("#formValidations");
                            let formData = new FormData(form[0]);
                            if (clickedButton) {
                                formData.append('button_clicked', clickedButton);
                            }
                            let url = form.attr('action');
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
                                        $("#btn-submit,#btn-draft").prop("disabled", false)
                                        $.each(data.errors, function (index, value) {
                                            let error = '<span class="text-danger span_error"> ' + value + '</span>'
                                            let repeaterList = $("[data-repeater-validations-list]");
                                            if (index.split('.').length > 1) {
                                                const parts = index.split('.');
                                                let line = parts[1];
                                                let name = parts[0] + '[]';
                                                repeaterList.children().eq(line).find('[name="' + name + '"]').parent().last().append(error)
                                            } else {
                                                let input = $('[name="' + index + '"]').parent().last()
                                                if (input.length > 0) {
                                                    input.append(error)
                                                } else {
                                                    $('#error').append(error)
                                                }
                                            }
                                        });
                                        toastr.error(@js(__('Oops,there were an errors...')));
                                    } else {
                                        toastr.success(data.message);
                                        location.reload(true);

                                    }
                                },
                                error: function (xhr, ajaxOptions, thrownError) {
                                    $("#btn-submit,#btn-draft").prop("disabled", false)
                                    toastr.error(xhr.status + ' : ' + xhr.responseJSON.exception);
                                }
                            });
                        } else {
                            $("#btn-submit,#btn-draft").prop("disabled", false)
                        }
                    });
                } else {
                    let form = $(this);
                    let formData = new FormData(this);
                    if (clickedButton) {
                        formData.append('button_clicked', clickedButton);
                    }
                    let url = form.attr('action');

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
                                $("#btn-submit,#btn-draft").prop("disabled", false)
                                $.each(data.errors, function (index, value) {
                                    let error = '<span class="text-danger span_error"> ' + value + '</span>'
                                    let repeaterList = $("[data-repeater-validations-list]");
                                    if (index.split('.').length > 1) {
                                        const parts = index.split('.');
                                        let line = parts[1];
                                        let name = parts[0] + '[]';
                                        repeaterList.children().eq(line).find('[name="' + name + '"]').parent().last().append(error)
                                    } else {
                                        let input = $('[name="' + index + '"]').parent().last()
                                        if (input.length > 0) {
                                            input.append(error)
                                        } else {
                                            $('#error').append(error)
                                        }
                                    }
                                });
                                toastr.error(@js(__('Oops,there were an errors...')));
                            } else {
                                toastr.success(data.message);
                                location.reload(true);

                            }
                        },
                        error: function (xhr, ajaxOptions, thrownError) {
                            $("#btn-submit,#btn-draft").prop("disabled", false)
                            toastr.error(xhr.status + ' : ' + xhr.responseJSON.exception);
                        }
                    });
                }


            });
        });
    </script>
@endpush
