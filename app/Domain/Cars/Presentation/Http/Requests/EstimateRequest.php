<?php

namespace App\Domain\Cars\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class EstimateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'vin' => ['nullable', 'string', 'max:32'],
            'make' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'trim' => ['nullable', 'string', 'max:100'],
            'mileage' => ['nullable', 'integer', 'min:0'],
            'zipcode' => ['nullable', 'string', 'max:10'],

            'msrp' => ['nullable', 'numeric', 'min:0'],
            'purchase_price' => ['nullable', 'numeric', 'min:0'],
            'purchase_date' => ['nullable', 'date'],
            'projection_months' => ['nullable', 'integer', 'min:0', 'max:240'],

            'save_to_garage' => ['nullable', 'boolean'],
        ];
    }
}
