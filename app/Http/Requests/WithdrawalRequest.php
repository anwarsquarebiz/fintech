<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;

class WithdrawalRequest extends AmountRequest
{
    /**
     * Get the validation rules that apply to the request. The amount is in dollars.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'usdt_address' => ['required', 'string', 'regex:/\A0x[0-9a-fA-F]{40}\z/', 'not_regex:/\A0x0{40}\z/'],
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
            'usdt_address.required' => 'Enter your USDT (BEP20) address.',
            'usdt_address.regex' => 'This is not a BEP20 address. It starts with 0x and has 42 characters.',
            'usdt_address.not_regex' => 'Money sent to this address would be lost. Enter your own address.',
        ];
    }
}
