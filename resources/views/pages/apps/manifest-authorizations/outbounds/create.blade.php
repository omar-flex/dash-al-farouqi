<form action="{{ route('manifest-authorizations.outbounds.update', $outbound) }}"
      id="{{$payload->formId}}"
      method="POST"
      enctype="multipart/form-data">
    @method('PUT')
    @csrf
    <div class="row">
        <div class="col-md-3 mb-3">
            <label class="fw-semibold mb-2 text-gray-600">{{ __('Outbound Number') }}</label>
            <a class="input-group input-group-sm mb-5 fw-bold text-primary" target="_blank"
               href="{{route('operation-management.outbounds.show',$outbound->id)}}">{{$outbound->outbound_number }} </a>
        </div>
        @php $inbounds = $outbound->inbounds(); @endphp
        <div class="col-md-3 mb-3">
            <label class="fw-semibold mb-2 text-gray-600">{{ __('InBound Number') }}</label>
            <div class="mb-5">
                @foreach($inbounds as $inbound)
                    <a class="d-block fw-bold text-primary" target="_blank"
                       href="{{route('operation-management.enter_requests.show', $inbound->id)}}">{{ $inbound->bound_number }} </a>
                @endforeach
            </div>
        </div>

        <div class="col-md-3 mb-3">
            <label class="fw-semibold mb-2 text-gray-600">{{ __('Customer') }}</label>
            <div
                class="input-group input-group-sm mb-5 fw-bold ">{{ $inbounds->first()?->Customer?->name }} </div>
        </div>
        <div class="col-md-3 mb-3">
            <label class="fw-semibold mb-2 text-gray-600">{{ __('Company') }}</label>
            <div
                class="input-group input-group-sm mb-5 fw-bold ">{{ $inbounds->map(fn ($inbound) => $inbound->Company?->name)->filter()->unique()->implode(' / ') }} </div>
        </div>
        <div class="col-md-3 mb-3">
            <label class="fw-semibold mb-2 text-gray-600">{{ __('Manifest Date') }}</label>
            <div
                class="input-group input-group-sm mb-5 fw-bold ">{{$outbound->manifest_date ? \Illuminate\Support\Carbon::parse($outbound->manifest_date)->translatedFormat('d M Y') : '----'}} </div>
        </div>

    </div>
    <label class="fw-bolder mb-2 fs-3 text-info">{{ __('Manifest Info') }}</label>
    <div class="row">
        <div class="col-md-3 mb-3">
            <label class="fw-semibold mb-2">{{ __('Quantity of Packages') }}</label>
            <input disabled class="form-control form-control-solid-bg form-control-sm mb-2"
                   value="{{number_format($outbound->quantity_packages) }}">
        </div>
        <div class="col-md-3 mb-3">
            <label class="fw-semibold mb-2">{{ __('Total Cost') }}</label>
            <input disabled class="form-control form-control-solid-bg form-control-sm mb-2"
                   value="{{number_format($outbound->total_cost) }}">
        </div>
        <div class="col-md-3 mb-3">
            <label class=" fw-semibold  mb-2">{{ __('Gross weight') }}</label>
            <div class="input-group input-group-sm  mb-5">
                <input class="form-control form-control-solid-bg form-control-sm" disabled
                       value="{{number_format($outbound->gross_weight)  }}">
                <span class="input-group-text" id="inputGroup-sizing-default">{{ __('kg') }}</span>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <label class=" fw-semibold  mb-2">{{ __('Net weight') }}</label>
            <div class="input-group input-group-sm  mb-5">
                <input class="form-control form-control-solid-bg form-control-sm" disabled
                       value="{{number_format($outbound->net_weight)  }}">
                <span class="input-group-text" id="inputGroup-sizing-default">{{ __('kg') }}</span>
            </div>
        </div>
    </div>

    <label class="fw-bolder mb-2 fs-3 text-danger">{{ __('System Manifest Info') }}</label>
    <div class="row">
        <div class="col-md-3 mb-3">
            <label class="fw-semibold mb-2">{{ __('Quantity of Packages') }}</label>
            <input disabled class="form-control form-control-solid-bg form-control-sm mb-2"
                   value="{{number_format($outbound->OutboundWarehouseItems()->sum('quantity')) }}">
        </div>
        <div class="col-md-3 mb-3">
            <label class="fw-semibold mb-2">{{ __('Total Cost') }}</label>
            <input disabled class="form-control form-control-solid-bg form-control-sm mb-2"
                   value="{{number_format($outbound->OutboundWarehouseItems->sum('custom_value'))  }}">
        </div>
        <div class="col-md-3 mb-3">
            <label class=" fw-semibold  mb-2">{{ __('Gross weight') }}</label>
            <div class="input-group input-group-sm  mb-5">
                <input class="form-control form-control-solid-bg form-control-sm" disabled
                       value="{{number_format($outbound->OutboundWarehouseItems->sum('gross_weight'))  }}">
                <span class="input-group-text" id="inputGroup-sizing-default">{{ __('kg') }}</span>
            </div>
        </div>
        <div class="col-md-3 mb-3">
            <label class=" fw-semibold  mb-2">{{ __('Net weight') }}</label>
            <div class="input-group input-group-sm  mb-5">
                <input class="form-control form-control-solid-bg form-control-sm" disabled
                       value="{{number_format($outbound->OutboundWarehouseItems->sum('net_weight'))  }}">
                <span class="input-group-text" id="inputGroup-sizing-default">{{ __('kg') }}</span>
            </div>
        </div>
    </div>
    <div class="row">
        <div class="col-md-12 form-group">
            <input type="submit" class="btn btn-light-success btn-sm float-end" value="{{ __('Approval') }}" id="btn-approval">
            <input type="submit" class="btn btn-light-info btn-sm float-end mx-2" value="{{ __('Needs Revision') }}"
                   id="btn-revision">
            <input type="submit" class="btn btn-light-danger btn-sm float-end mx-2" value="{{ __('Delete') }}" id="btn-delete">
        </div>
    </div>
</form>

<script>
    $(document).ready(function () {
        let clickedButton = null;

        $('input[type="submit"]').click(function () {
            clickedButton = $(this).attr('id');
        });

        $('#manifestAuthorizationOutbound').submit(function (e) {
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
                        $.each(data.errors, function (index, value) {
                            var error = '<span class="text-danger span_error"> ' + value + '</span>'
                            var parentWithColMd = $('[name="' + index + '"]').closest('[class*="col-md-"]');
                            if (parentWithColMd.length) {
                                parentWithColMd.append(error);
                            } else {
                                $('[name="' + index + '"]').parent().append(error);
                            }
                        });
                        toastr.error(@js(__('Oops,there were an errors...')));
                    } else {
                        toastr.success(data.message);
                        $('#modal').modal('hide');
                        $('#modal-body').empty()
                        window.LaravelDataTables['{{$payload->tableId}}'].ajax.reload();
                    }
                },
                error: function (xhr, ajaxOptions, thrownError) {
                    $("#btn-submit,#btn-save").prop("disabled", false)
                    toastr.error(xhr.status + ' : ' + xhr.responseJSON.exception);
                }
            });

        });
    });
</script>


