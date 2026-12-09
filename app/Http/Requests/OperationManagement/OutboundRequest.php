<?php

namespace App\Http\Requests\OperationManagement;

use App\Http\Requests\DefaultRequest;
use App\Models\EnterRequest;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class OutboundRequest extends FormRequest
{
    use DefaultRequest;

    /** A form that still posts the old single `enter_request_id` keeps working. */
    protected function prepareForValidation(): void
    {
        if (! $this->has('enter_request_ids') && $this->filled('enter_request_id')) {
            $this->merge(['enter_request_ids' => [$this->input('enter_request_id')]]);
        }
    }

    public function rules(): array
    {
        $rules = [
            'enter_request_ids' => 'required|array|min:1',
            'enter_request_ids.*' => 'required|integer|distinct|exists:App\Models\EnterRequest,id',
            'manifest_outbound_number' => 'required|numeric',
            'manifest_type_number' => 'required|numeric',
            'customs_entry_center' => 'required|numeric',
            'manifest_year' => 'required|numeric',
            'quantity_packages' => 'required|numeric|decimal:0,3|gte:0.001',
            'manifest_date' => 'required|date_format:Y-m-d',
            'date' => 'required|date_format:Y-m-d',
            'quantity_car' => 'required|integer|min:1',
            'general_description_goods' => 'required',
            'total_cost' => 'required|numeric|gte:0',
            'gross_weight' => 'required|numeric|gte:0',
            'net_weight' => 'required|numeric|gte:0',
            'files' => 'required|array|max:10',
            'files.*' => 'file|max:10240|mimes:pdf,jpg,jpeg,png,gif,webp',
            'notes' => 'nullable|string',
        ];

        if ($this->routeIs('operation-management.outbounds.update')) {
            if ($this?->outbound?->files()?->count() > 0) {
                $rules['files'] = 'nullable|array|max:10';
            }
        }

        return $rules;
    }

    /** One outbound serves one customer, so every selected inbound must share it. */
    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $ids = array_filter((array) $this->input('enter_request_ids', []), 'is_numeric');
            if (count($ids) < 2 || $validator->errors()->has('enter_request_ids.*')) {
                return;
            }

            if (EnterRequest::query()->whereKey($ids)->distinct()->count('customer_id') > 1) {
                $validator->errors()->add(
                    'enter_request_ids',
                    __('All selected bound numbers must belong to the same customer.'),
                );
            }
        });
    }

    public function attributes(): array
    {
        return [
            'enter_request_ids' => __('bound number'),
            'enter_request_ids.*' => __('bound number'),
        ];
    }
}
