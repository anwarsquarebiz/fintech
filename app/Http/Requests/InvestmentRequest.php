<?php

namespace App\Http\Requests;

use App\Services\NowPayments;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Validation\Rule;

class InvestmentRequest extends AmountRequest
{
    public const MINIMUM_DOLLARS = 1;

    /**
     * Get the validation rules that apply to the request. The amount is in dollars.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:'.self::MINIMUM_DOLLARS, 'max:1000000'],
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
            'amount.min' => 'The minimum investment is $'.self::MINIMUM_DOLLARS.'.',
        ];
    }
}
