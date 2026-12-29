<?php

namespace App\Http\Requests;

use App\Models\PlatformSetting;
use App\Services\NowPayments;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class InvestmentRequest extends AmountRequest
{
    /**
     * Get the validation rules that apply to the request. The amount is in dollars.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:'.PlatformSetting::current()->minimumInvestmentDollars(), 'max:1000000'],
            'currency' => ['required', 'string', Rule::in(array_keys(app(NowPayments::class)->currencies()))],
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
            'amount.min' => 'The minimum investment is $'.number_format(PlatformSetting::current()->minimumInvestmentDollars()).'.',
        ];
    }
}
