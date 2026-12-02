<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TicketRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:45'],
            'cost' => ['required', 'numeric', 'min:0'],
            'validity' => ['required', 'in:none,date,amount'],
            'valid_until' => ['nullable', 'required_if:validity,date', 'date'],
            'amount' => ['nullable', 'required_if:validity,amount', 'integer', 'min:1'],
        ];
    }
}
