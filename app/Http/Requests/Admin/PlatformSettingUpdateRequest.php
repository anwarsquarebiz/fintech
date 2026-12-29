<?php

namespace App\Http\Requests\Admin;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class PlatformSettingUpdateRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. The minimum
     * investment and borrowing limit are in dollars.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        $percentage = ['required', 'numeric', 'decimal:0,2', 'min:0', 'max:100'];

        return [
            'investor_rate' => [...$percentage, 'lte:investor_rate_cap'],
            'investor_rate_cap' => $percentage,
            'borrower_rate' => [...$percentage, 'lte:borrower_rate_cap', 'gte:investor_rate'],
            'borrower_rate_cap' => $percentage,
            'sponsor_share' => $percentage,
            'investment_lock_days' => ['required', 'integer', 'min:0', 'max:3650'],
            'minimum_investment' => ['required', 'integer', 'min:1', 'max:100000'],
            'borrowing_limit' => ['required', 'integer', 'min:0', 'max:10000000'],
        ];
    }

    /**
     * Get the error messages for the defined validation rules.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'investor_rate.lte' => 'The investor rate cannot be higher than its limit.',
            'borrower_rate.lte' => 'The borrower rate cannot be higher than its limit.',
            'borrower_rate.gte' => 'The borrower rate cannot be lower than the investor rate.',
        ];
    }
}
