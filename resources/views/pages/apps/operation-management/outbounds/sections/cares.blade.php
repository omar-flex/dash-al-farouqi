@php
    $canEditCars = auth()->user()->can('edit_outbounds')
        && (int) $outbound->status_id === \App\Models\OutboundStatus::CAR_CHECK;
@endphp

<div class="card card-flush mb-6 mb-xl-9">
    <form action="{{ route('operation-management.outbounds.cars.store',$outbound->id) }}" method="POST"
          id="formCares"
          enctype="multipart/form-data">
        @csrf
        <div class="card-header mt-6">
            <div class="card-title flex-column">
                <h2 class="mb-1"> {{ __('Cares Plate Numbers') }}</h2>
            </div>
            <div class="card-toolbar">
                @if($canEditCars)
                    <input type="submit" class="btn btn-light-success btn-sm float-end mx-2" value="{{ __('save') }}"
                           id="cars-submit" data-car-action="submit">
                @endif
            </div>
        </div>
        <div class="card-body p-9 pt-4">
            <div id="car-errors" class="alert alert-danger d-none" role="alert" aria-live="polite"></div>
            <div class="row px-3">
                <div class="col-md-4 mb-3">
                    <label class="fw-semibold fs-6 mb-2 @if($canEditCars) required @endif">{{ __('Numbers') }}</label>
                </div>
                <div class="col-md-4 mb-3">
                    <label class="fw-semibold fs-6 mb-2 ">{{ __('Seal Numbers') }}</label>
                </div>
            </div>


            <div data-repeater-list id="div_cars">
                @if($cars->isNotEmpty())
                    @include('pages.apps.operation-management.outbounds.sections._cares-list')
                @else
                    @for($i = 1; $i <= $outbound->quantity_car; $i++)
                        <div class="row px-3">
                            <div class="col-md-4 mb-2">
                                <input class="form-control form-control-solid-bg form-control-sm"
                                       placeholder="{{ __('Number') }}" type="text" name="numbers[]"
                                       @disabled(!$canEditCars)/>
                            </div>
                            <div class="col-md-4 mb-2">
                                <input class="form-control form-control-solid-bg form-control-sm"
                                       placeholder="{{ __('Seal Numbers') }}" type="text" name="seal_numbers[]"
                                       @disabled(!$canEditCars)/>
                            </div>

                        </div>
                    @endfor
                @endif
            </div>
        </div>
    </form>
</div>

@if($canEditCars)
@push('scripts')
    <script>
        $(document).ready(function () {
            $('#formCares').submit(function (e) {
                e.preventDefault();
                const form = $(this);
                form.find('.car-validation-error').remove();
                form.find('#car-errors').empty().addClass('d-none');
                form.find('[data-car-action]').prop('disabled', true);
                let formData = new FormData(this);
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
                            form.find('[data-car-action]').prop('disabled', false);
                            $.each(data.errors, function (index, value) {
                                const message = Array.isArray(value) ? value[0] : value;
                                let repeaterList = form.find('[data-repeater-list]');
                                let input = $();
                                if (index.split('.').length > 1) {
                                    const parts = index.split('.');
                                    let line = parts[1];
                                    let name = parts[0] + '[]';
                                    input = repeaterList.children().eq(line).find('[name="' + name + '"]').parent().last();
                                } else {
                                    input = form.find('[name="' + index + '"]').parent().last();
                                }

                                if (input.length) {
                                    $('<span>', {
                                        class: 'text-danger car-validation-error',
                                        text: String(message),
                                    }).appendTo(input);
                                } else {
                                    const summary = form.find('#car-errors').removeClass('d-none');
                                    $('<div>', {
                                        class: 'car-validation-error',
                                        text: String(message),
                                    }).appendTo(summary);
                                }
                            });
                            toastr.error(@js(__('Oops,there were an errors...')));
                        } else {
                            toastr.success(data.message);
                            location.reload(true);
                            //$('#div_cars').empty().append(data.html)
                            form.find('[data-car-action]').addClass('d-none');
                        }
                    },
                    error: function (xhr, ajaxOptions, thrownError) {
                        form.find('[data-car-action]').prop('disabled', false);
                        toastr.error(xhr.status + ' : ' + xhr.responseJSON.exception);
                    }
                });

            });
        });
    </script>
@endpush
@endif
