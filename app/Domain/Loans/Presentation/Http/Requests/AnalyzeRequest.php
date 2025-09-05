<?php

namespace App\Domain\Loans\Presentation\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class AnalyzeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'vin' => ['nullable', 'string', 'max:32'],
            'car_make' => ['nullable', 'string', 'max:100'],
            'car_model' => ['nullable', 'string', 'max:100'],
            'car_year' => ['nullable', 'integer', 'min:1900', 'max:2100'],
            'car_trim' => ['nullable', 'string', 'max:100'],
            'mileage' => ['nullable', 'integer', 'min:0'],

            'loan_amount' => ['required', 'numeric', 'min:0'],
            'down_payment' => ['nullable', 'numeric', 'min:0'],
            'interest_rate' => ['required', 'numeric', 'min:0'],
            'loan_term_months' => ['required', 'integer', 'min:1', 'max:1200'],
            'monthly_payment' => ['nullable', 'numeric', 'min:0'],
            'trade_in_value' => ['nullable', 'numeric'], // allow negative for negative equity
            'kbb_value' => ['nullable', 'numeric', 'min:0'],

            'save_to_garage' => ['nullable', 'boolean'],
        ];
    }
}