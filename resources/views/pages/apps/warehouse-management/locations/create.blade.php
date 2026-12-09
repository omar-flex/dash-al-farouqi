@if(isset($location))
    <form action="{{ route('warehouse-management.locations.update', $location) }}" id="{{$payload->formId}}"
          method="POST"
          enctype="multipart/form-data">
        @method('PUT')
        @else
            <form action="{{ route('warehouse-management.locations.store') }}" method="POST"
                  id="{{$payload->formId}}"
                  enctype="multipart/form-data">
                @endif
                @csrf
                <div class="row">
                    <div class="col-md-6 mb-7">
                        <label class="required fw-semibold fs-6 mb-2">{{ __('Location Name') }}</label>
                        <input type="text" name="location_name" class="form-control form-control-solid-bg mb-2"
                               autocomplete="off"
                               placeholder="{{ __('Location Name') }}"
                               @isset($location) value="{{ $location->name }}" @endisset>
                    </div>
                    <div class="col-md-6 mb-7">
                        <label class="required fw-semibold fs-6 mb-2">{{ __('Location Code') }}</label>
                        <input type="text" name="code" class="form-control form-control-solid-bg mb-2"
                               autocomplete="off"
                               placeholder="{{ __('Location Code') }}"
                               @isset($location) value="{{ $location->code }}" @endisset>
                    </div>
                    <div class="col-md-6 mb-7">
                        <label class="required fw-semibold fs-6 mb-2">{{ __('Side') }}</label>
                        <select name="position" class="form-select form-select-solid mb-2" id="positions"
                                data-control="select2" data-placeholder="{{ __('Select an Side') }}">
                            <option></option>
                            <option value="R" @if(isset($location) && $location->position == 'R') selected @endif>
                                {{ __('Right') }}
                            </option>
                            <option value="L" @if(isset($location) && !$location->position == 'L') selected @endif>
                                {{ __('Left') }}
                            </option>
                        </select>
                    </div>
                    <div class="col-md-6 mb-7">
                        <label class="required fw-semibold fs-6 mb-2">{{ __('Warehouse') }}</label>
                        <select name="warehouse_id" class="form-select form-select-solid mb-2" id="warehouses"
                                data-control="select2" data-placeholder="{{ __('Select an Warehouse') }}">
                            <option></option>
                            @foreach($payload->warehouses as $warehouse )
                                <option value="{{$warehouse->id}}"
                                        @if(isset($location) && $location->warehouse_id == $warehouse->id) selected @endif>
                                    {{$warehouse->name .' - ' . $warehouse->code}}
                                </option>
                            @endforeach
                        </select>
                    </div>
                </div>

                <div class="col-md-12 form-group">
                    <input type="submit" class="btn btn-light-success btn-sm float-end" value="{{ __('Submit') }}"
                           id="btn-submit">
                </div>

            </form>
    </form>

    <script>
        $(document).ready(function () {
            $('#warehouses,#positions').select2({
                dropdownParent: $('#modal'),
            });
        });
    </script>
