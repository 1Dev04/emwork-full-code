<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Http\Exceptions\HttpResponseException;

class ProcessPayrollRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'base_salary' => ['required', 'numeric', 'min:0'],
            'ot_hours'    => ['required', 'numeric', 'min:0'],
        ];
    }

    public function messages(): array
    {
        return [
            'base_salary.required' => 'base_salary is required',
            'base_salary.numeric'  => 'base_salary must be a number',
            'base_salary.min'      => 'base_salary must be >= 0',
            'ot_hours.required'    => 'ot_hours is required',
            'ot_hours.numeric'     => 'ot_hours must be a number',
            'ot_hours.min'         => 'ot_hours must be >= 0',
        ];
    }

    // คืน JSON 400 ทันที แทนที่จะ redirect
    protected function failedValidation(Validator $validator): void
    {
        throw new HttpResponseException(
            response()->json([
                'success' => false,
                'message' => 'Validation failed',
                'errors'  => $validator->errors(),
            ], 400)
        );
    }
}