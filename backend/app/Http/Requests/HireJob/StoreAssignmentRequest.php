<?php

namespace App\Http\Requests\HireJob;

use App\Enums\AssignmentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreAssignmentRequest extends FormRequest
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
        return [
            'equipment_id' => ['required', 'integer', 'exists:equipment,id'],
            'operator_id' => ['nullable', 'integer', 'exists:operators,id'],
            'assigned_from' => ['required', 'date'],
            'assigned_to' => ['nullable', 'date', 'after_or_equal:assigned_from'],
            'daily_rate' => ['required', 'numeric', 'min:0'],
            'status' => ['sometimes', Rule::enum(AssignmentStatus::class)],
            'notes' => ['nullable', 'string'],
        ];
    }
}
