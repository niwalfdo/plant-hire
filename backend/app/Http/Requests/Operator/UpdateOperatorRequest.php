<?php

namespace App\Http\Requests\Operator;

use App\Enums\OperatorStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateOperatorRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * @return array<string, mixed>
     */
    public function rules(): array
    {
        $operatorId = $this->route('operator')?->id ?? $this->route('operator');

        return [
            'employee_code' => ['sometimes', 'string', 'max:50', Rule::unique('operators', 'employee_code')->ignore($operatorId)],
            'first_name' => ['sometimes', 'string', 'max:100'],
            'last_name' => ['sometimes', 'string', 'max:100'],
            'email' => ['nullable', 'email', 'max:255'],
            'phone' => ['nullable', 'string', 'max:50'],
            'licence_number' => ['nullable', 'string', 'max:100'],
            'status' => ['sometimes', Rule::enum(OperatorStatus::class)],
            'hired_on' => ['nullable', 'date'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
