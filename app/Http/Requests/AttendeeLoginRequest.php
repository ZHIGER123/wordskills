<?php

namespace App\Http\Requests;

use Illuminate\Contracts\Validation\Validator;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Http\Exceptions\HttpResponseException;

class AttendeeLoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    protected function prepareForValidation(): void
    {
        $values = [];
        foreach (['lastname', 'registration_code'] as $key) {
            $value = $this->input($key, '');
            $values[$key] = is_scalar($value) ? trim((string) $value) : $value;
        }
        $this->merge($values);
    }

    public function rules(): array
    {
        return [
            'lastname' => ['required', 'string'],
            'registration_code' => ['required', 'regex:/\A[A-Za-z0-9]{6}\z/'],
        ];
    }

    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json(['message' => 'Invalid login'], 401)
        );
    }
}
