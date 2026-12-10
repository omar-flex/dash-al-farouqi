<?php

namespace App\Http\Requests\OperationManagement;

use App\Http\Requests\DefaultRequest;
use Illuminate\Foundation\Http\FormRequest;

class ManifestAuthorizationsRequest extends FormRequest
{
    use DefaultRequest;

    public function rules(): array
    {
        // When approving without a date, the controller falls back to the warehouse entry date.
        return [
            'invoicing_date' => 'nullable|date_format:Y-m-d',
        ];
    }


}
