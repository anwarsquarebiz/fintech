<?php

namespace App\Http\Requests\Admin;

use App\Http\Requests\AmountRequest;
use App\Models\Investment;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

class InvestorInvestmentRequest extends AmountRequest
{
    /** The payment reached the bank or UPI account but was never added to the wallet. */
    public const MISSED_DEPOSIT = 'missed_deposit';

    /** The money is already in the investor's wallet. */
    public const WALLET = 'wallet';

    /** How far back a missed deposit can start earning. */
    public const MAX_DAYS_BACK = 30;

    /**
     * Get the earliest date a missed deposit can have been received on.
     */
    public static function earliestReceivedOn(): Carbon
    {
        return today()->subDays(self::MAX_DAYS_BACK);
    }

    /**
     * Get the date the payment was received, if it was a missed deposit.
     */
    public function receivedOn(): ?Carbon
    {
        $date = $this->validated('received_on');

        return $date === null ? null : Carbon::createFromFormat('!Y-m-d', $date);
    }

    /**
     * Get the validation rules that apply to the request. The amount is in dollars.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            ...parent::rules(),
            'source' => ['required', Rule::in([self::MISSED_DEPOSIT, self::WALLET])],
            'payment_reference' => [
                'nullable',
                'required_if:source,'.self::MISSED_DEPOSIT,
                'string',
                'max:64',
                Rule::unique(Investment::class),
            ],
            'received_on' => [
                'bail',
                'nullable',
                'required_if:source,'.self::MISSED_DEPOSIT,
                'date_format:Y-m-d',
                'before_or_equal:today',
                'after_or_equal:'.self::earliestReceivedOn()->toDateString(),
            ],
            'note' => ['required', 'string', 'max:255'],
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
            'payment_reference.required_if' => 'Enter the bank or UPI reference of the payment.',
            'payment_reference.unique' => 'This payment has already been added.',
            'received_on.required_if' => 'Enter the date the payment was received.',
            'received_on.before_or_equal' => 'The payment date cannot be in the future.',
            'received_on.after_or_equal' => 'The payment date cannot be more than '.self::MAX_DAYS_BACK.' days ago.',
            'note.required' => 'Enter the reason for adding this investment.',
        ];
    }

    /**
     * Write references the same way every time, so a payment cannot be added twice.
     */
    protected function prepareForValidation(): void
    {
        $reference = $this->input('payment_reference');
        $isMissedDeposit = $this->input('source') === self::MISSED_DEPOSIT;

        $this->merge([
            'payment_reference' => $isMissedDeposit && is_string($reference)
                ? (Str::upper(preg_replace('/\s+/', '', $reference)) ?: null)
                : null,
            'received_on' => $isMissedDeposit ? $this->input('received_on') : null,
        ]);
    }
}
