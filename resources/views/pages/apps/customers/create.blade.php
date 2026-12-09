@if(isset($customer))
    <form action="{{ route('customers.update', $customer) }}" id="{{$payload->formId}}"
          method="POST"
          enctype="multipart/form-data">
        @method('PUT')
        @else
            <form action="{{ route('customers.store') }}" method="POST"
                  id="{{$payload->formId}}"
                  enctype="multipart/form-data">
                @endif
                @csrf
                <input type="hidden" name="enter_request" value="{{ $payload->enter_request ?? 0 }}">
                <div class="row">
                    <div class="col-md-4 mb-7">
                        <label class="required fw-semibold fs-6 mb-2">{{ __('Customer name') }}</label>
                        <input type="text" name="customer_name" class="form-control form-control-solid-bg mb-2"
                               autocomplete="off"
                               placeholder="{{ __('Customer name') }}"
                               @isset($customer) value="{{ $customer->name }}" @endisset>
                    </div>
                    <div class="col-md-4 mb-7">
                        <label class="required fw-semibold fs-6 mb-2">{{ __('Email') }}</label>
                        <input type="email" name="email" class="form-control form-control-solid-bg mb-2"
                               autocomplete="off"
                               placeholder="{{ __('Email') }}"
                               @isset($customer) value="{{ $customer->email }}" @endisset>
                    </div>
                    <div class="col-md-4 mb-2">
                        <label class="required fw-semibold fs-6 mb-2">{{ __('Phone') }}</label>
                        <input type="hidden" name="phone" @isset($customer) value="{{ $customer->phone }}" @endisset>
                        <input type="tel" class="form-control form-control-solid-bg mb-2"
                               autocomplete="off"
                               placeholder="{{ __('Phone') }}"
                               id="phone" @isset($customer) value="{{ $customer->phone }}" @endisset>
                    </div>
                    <div class="col-md-4 mb-7">
                        <label class="fw-semibold fs-6 mb-2">{{ __('Company name') }}</label>
                        <input type="text" name="company_name" class="form-control form-control-solid-bg mb-2"
                               autocomplete="off"
                               placeholder="{{ __('Company name') }}"
                               @isset($customer) value="{{ $customer->company_name }}" @endisset>
                    </div>
                    <div class="col-md-4 mb-7">
                        <label class=" fw-semibold fs-6 mb-2"> {{ __('National CR number') }}</label>
                        <input type="text" name="national_number" class="form-control form-control-solid-bg mb-2"
                               autocomplete="off"
                               placeholder="{{ __('National CR number') }}"
                               @isset($customer) value="{{ $customer->national_number }}" @endisset>
                    </div>

                    <div class="col-md-4 mb-7">
                        <label class=" fw-semibold fs-6 mb-2"> {{ __('Tax Number') }} </label>
                        <input type="text" name="tax_number" class="form-control form-control-solid-bg mb-2"
                               autocomplete="off"
                               placeholder="{{ __('Tax Number') }}"
                               @isset($customer) value="{{ $customer->tax_number }}" @endisset>
                    </div>

                    @hasrole('administrator')
                    <div class="col-md-4 mb-7">
                        <label class="required fw-semibold fs-6 mb-2"> @if( !isset($customer))
                                {{ __('Password') }}
                            @else
                                {{ __('Change Password') }}
                            @endif</label>
                        <input type="password" name="password" class="form-control form-control-solid-bg mb-2"
                               placeholder="************" autocomplete="off">
                    </div>
                    @endhasrole
                </div>


                <div class="col-md-12 form-group">
                    <input type="submit" class="btn btn-light-success btn-sm float-end" value="{{ __('Submit') }}"
                           id="btn-submit">
                </div>

            </form>
    </form>

    <script>
        $(document).ready(function () {
            const errorMap = [@js(__('Invalid number')), @js(__('Invalid country code')), @js(__('Too short')), @js(__('Too long')), @js(__('Invalid number'))]
            let phone = document.querySelector("#phone")
            let iti = window.intlTelInput(phone, {
                separateDialCode: true,
                autoFormat: true,
                nationalMode: true,
                initialCountry: 'auto',
                geoIpLookup: callback => {
                    fetch("https://ipapi.co/json")
                        .then(res => res.json())
                        .then(data => callback(data.country_code))
                        .catch(() => callback("us"));
                },
                loadUtilsOnInit: "{{asset('intl-tel-input/utils.js')}}",
            });

            phone.addEventListener('change', () => {
                $(".iti_error").each(function () {
                    $(this).remove()
                });
                if (iti.isValidNumber()) {
                    $(".iti_error").remove()
                    $('[name="phone"]').val(iti.getNumber(intlTelInput.utils.numberFormat.E164))
                } else {
                    const errorCode = iti.getValidationError();
                    const msg = errorMap[errorCode] || @js(__('Invalid number'));
                    const error = '<span class="text-danger iti_error"> ' + msg + '</span>'
                    $('#phone').parent().parent().last().append(error)
                }
            });

            phone.addEventListener('countrychange', () => {
                $('[name="phone"],#phone').val('')
            });
        });
    </script>
