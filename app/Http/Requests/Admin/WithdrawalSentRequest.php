<?php

namespace App\Http\Requests\Admin;

use App\Models\WalletWithdrawal;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class WithdrawalSentRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'transaction_hash' => ['bail', 'required', 'string', 'regex:/\A0x[0-9a-f]{64}\z/', Rule::unique(WalletWithdrawal::class)],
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
            'transaction_hash.required' => 'Enter the transaction hash of the transfer.',
            'transaction_hash.regex' => 'This is not a transaction hash. It starts with 0x and has 66 characters.',
            'transaction_hash.unique' => 'This transfer is already recorded for another withdrawal.',
        ];
    }

    /**
     * Write hashes in lower case, so one transfer cannot be recorded twice.
     */
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('transaction_hash'))) {
            $this->merge(['transaction_hash' => strtolower($this->input('transaction_hash'))]);
        }
    }
}
