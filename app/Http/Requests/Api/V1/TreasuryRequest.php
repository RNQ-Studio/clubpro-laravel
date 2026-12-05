<?php

namespace App\Http\Requests\Api\V1;

use Illuminate\Foundation\Http\FormRequest;

class TreasuryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user() !== null;
    }

    /** @return array<string,mixed> */
    public function rules(): array
    {
        $pin = ['pin' => ['required', 'digits:6']];

        return $this->route()?->getActionMethod() === 'changeBank'
            ? [...$pin, 'bank_name' => ['required', 'string', 'max:100'], 'account_number' => ['required', 'string', 'regex:/^[0-9]{5,34}$/D'], 'account_name' => ['required', 'string', 'max:150'], 'expected_version' => ['required', 'integer', 'min:0']]
            : [...$pin, 'amount' => ['required', 'integer', 'min:1', 'max:'.(int) config('finance.max_transaction')], 'idempotency_key' => ['required', 'uuid']];
    }
}
