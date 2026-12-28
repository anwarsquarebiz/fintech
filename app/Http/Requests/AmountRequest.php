<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class AmountRequest extends FormRequest
{
    /**
     * Get the validation rules that apply to the request. The amount is in dollars.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'amount' => ['required', 'numeric', 'decimal:0,2', 'min:1', 'max:1000000'],
        ];
    }

    /**
     * Get the validated amount in cents.
     */
    public function amountInCents(): int
    {
        return (int) round((float) $this->validated('amount') * 100);
    }
}
