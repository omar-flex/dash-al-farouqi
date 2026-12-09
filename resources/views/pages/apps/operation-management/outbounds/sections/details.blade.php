@php
    use App\Actions\GetThemeType;

    // An outbound can release stock from several inbounds of one customer.
    $inbounds = $outbound->inbounds();
@endphp
<div class="card mb-5 mb-xl-8">
    <div class="card-body">
        <div class="d-flex flex-center flex-column py-3 text-center">
            <span class="fs-3 text-gray-800 fw-bold mb-3"> {{$inbounds->first()?->Customer?->name}}  </span>

            @foreach($inbounds->map(fn ($inbound) => $inbound->Company?->name)->filter()->unique() as $companyName)
                <span class="fs-3 text-gray-800 fw-bold mb-3"> {{ $companyName }}  </span>
            @endforeach
            <span class="fs-3 text-gray-800 fw-bold mb-3">{{$outbound->outbound_number}} </span>
            <span class="text-gray-600 mb-3 "> {{ $inbounds->count() > 1 ? __('From Inbounds') : __('From Inbound') }} </span>
            @foreach($inbounds as $inbound)
                <a href="{{route('operation-management.enter_requests.show', $inbound->id)}}"
                   target="_blank"
                   class="fs-3 text-primary fw-bold mb-3">{{ $inbound->bound_number }} </a>
            @endforeach
            @if(!Auth::user()->hasRole('customer'))
                <div class="mb-4">
                    @php
                        $class = app(GetThemeType::class)->handle('badge-light-?', $outbound->Status?->name);
                    @endphp
                    <div class="badge badge-lg {{$class}} d-inline">{{ __($outbound->Status?->name) }}</div>
                </div>
            @endif
        </div>
        @can('edit_'.$payload->resource)
            <div class="d-flex flex-center flex-column py-3">
                <div class="mb-4 fw-bolder">{{ __('Action') }}</div>

                <a class="btn btn-sm btn-light btn-light-google output_products_pdf_btn @if($outbound->status_id < \App\Models\EnterRequestStatus::WH_ENTER_PRODUCT) pe-none @endif"
                   @if($outbound->status_id < \App\Models\EnterRequestStatus::WH_ENTER_PRODUCT) disabled
                   @endif  title="{{ __('pdf') }}" target="_blank">
                    <i class="fa-sharp-duotone fa-solid fa-truck-container fa-flip-horizontal fa-xl ms-2"></i> {{ __('Output Products Report') }}
                </a>
            </div>
            <hr class="text-gray-500">
        @endcan
        <div class="d-flex flex-stack fs-4 py-3">
            <div class="fw-bold rotate collapsible" data-bs-toggle="collapse" href="#kt_user_view_details"
                 role="button" aria-expanded="false" aria-controls="kt_user_view_details">
                {{ __('Details') }}
                <span class="ms-2 rotate-180"><i class="ki-duotone ki-down fs-3"></i></span>
            </div>
        </div>


        <div class="separator"></div>

        <div id="kt_user_view_details" class="collapse show">
            <div class="pb-5 fs-6">
                <div class="mt-5">
                    <span class="fw-bold">{{ __('Outbound Number') }}:</span>
                    <span class="mx-1 text-gray-600">{{$outbound->manifest_outbound_number}}</span>
                </div>

                <div class="mt-5">
                    <span class="fw-bold">{{ __('Manifest Type Number') }}:</span>
                    <span class="mx-1 text-gray-600">{{$outbound->manifest_type_number}}</span>
                </div>

                <div class="mt-5">
                    <span class="fw-bold">{{ __('Custom Entry Center') }}:</span>
                    <span class="mx-1 text-gray-600">{{$outbound->customs_entry_center}}</span>
                </div>

                <div class="mt-5">
                    <span class="fw-bold"> {{ __('Customs Value') }}:</span>
                    <span
                        class="mx-1  text-danger fw-bold">{{ $outbound->total_cost ? number_format($outbound->total_cost,3) : ''}}</span>
                </div>

                <div class="mt-5">
                    <span class="fw-bold"> {{ __('Gross weight') }}:</span>
                    <span
                        class="mx-1 text-danger fw-bold">{{ $outbound->gross_weight ? number_format($outbound->gross_weight,3) : ''}}</span>
                </div>

                <div class="mt-5">
                    <span class="fw-bold"> {{ __('Net weight') }}:</span>
                    <span
                        class="mx-1 text-danger fw-bold">{{ $outbound->net_weight ? number_format($outbound->net_weight,3) : ''}}</span>
                </div>

                <div class="mt-5">
                    <span class="fw-bold">{{ __('Manifest Year') }}:</span>
                    <span class="mx-1 text-gray-600">{{$outbound->manifest_year}}</span>
                </div>

                <div class="mt-5">
                    <span class="fw-bold">{{ __('Manifest Date') }}:</span>
                    <span
                        class="mx-1 text-gray-600"> {{$outbound->manifest_date ? \Illuminate\Support\Carbon::parse($outbound->manifest_date)->translatedFormat('d M Y') : '----'}}</span>
                </div>

                <div class="mt-5">
                    <span class="fw-bold"> {{ __('Date') }}:</span>
                    <span class="mx-1 text-gray-600">
                        {{$outbound->date ? \Illuminate\Support\Carbon::parse($outbound->date)->translatedFormat('d M Y') : '----'}}
                    </span>
                </div>

                <div class="mt-5">
                    <span class="fw-bold"> {{ __('Quantity of Car') }}:</span>
                    <span class="mx-1 text-gray-600">{{$outbound->quantity_car}}</span>
                </div>

                <div class="mt-5">
                    <span class="fw-bold"> {{ __('Quantity of Packages') }}:</span>
                    <span class="mx-1 text-gray-600">{{number_format($outbound->quantity_packages)}}</span>
                </div>

                <div class="mt-5">
                    <span class="fw-bold"> {{ __('Country') }}:</span>
                    <span class="mx-1 text-gray-600">
                                    {{ $inbounds->contains(fn ($inbound) => ! $inbound->Country) ? __('Multiple Countries') : $inbounds->map(fn ($inbound) => $inbound->Country->name)->unique()->implode(' / ') }}
                                </span>
                </div>

                <div class="mt-5">
                    <span class="fw-bold">  {{ __('CPM per BL') }}:</span>
                    <span
                        class="mx-1 text-gray-600">{{ $outbound->cpm_result ? number_format($outbound->cpm_result,3) : ''}}</span>
                </div>

                <div class="fw-bold mt-5"> {{ __('Description') }}</div>
                <div class="text-gray-600">{{$outbound->general_description_goods}}</div>

                <div class="fw-bold mt-5"> {{ __('Files') }}</div>

                @foreach($outbound->files as $file)
                    <div class="d-flex align-items-center mb-7">
                        <div class="symbol symbol-30px me-5">
                            <img alt="Icon" src="{{$file->getIcon()}}">
                        </div>
                        <div class="fw-semibold">
                            <a class="fs-6 fw-bold text-gray-900 text-hover-primary filename" target="_blank"
                               href="{{$file->getUrl()}}" id="filename_{{$file->id}}">{{$file->filename}}</a>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</div>
@push('scripts')
    <script>
        @can('edit_'.$payload->resource)
        $(document).on('click', '.output_products_pdf_btn', function () {
            let id = "{{$outbound->id}}";
            let url = '/operation-management/outbounds/' + id + '/output-products'
            $.ajax({
                url: url,
                method: 'get',
                success: function (data) {
                    $('#customer-modal-body').html(data);
                    $('#customer-modal-title').text(@js(__('Output Products Report')));
                    $('#customer-modal').modal('show');
                }
            });
        });
        @endcan
    </script>
@endpush
