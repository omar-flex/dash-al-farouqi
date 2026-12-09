@foreach($enterRequest->cars as $car )
    <div class="row px-3">
        <div class="col-md-4 mb-2">
            <input class="form-control form-control-solid-bg form-control-sm disabled"
                   placeholder="{{ __('Number') }}" type="text" disabled value="{{$car->number}}"/>
        </div>
        <div class="col-md-4 mb-2">
            <input class="form-control form-control-solid-bg form-control-sm"
                   placeholder="{{ __('Seal Numbers') }}" type="text" disabled value="{{$car->seal_number}}"/>
        </div>
        <div class="col-md-2 mb-2">
            <input class="form-control form-control-solid-bg form-control-sm" type="text" disabled
                   value="{{$car->is_status == 1 ? __('Valid') : __('Invalid')}}"/>
        </div>
        <div class="col-md-2 mb-2">
            <input class="form-control form-control-solid-bg form-control-sm" type="text" disabled
                   value="{{$car->is_tracking_device == 1 ? __('True') : __('False')}}"/>
        </div>
    </div>
@endforeach
