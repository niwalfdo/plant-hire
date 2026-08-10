<?php

namespace App\Http\Requests\HireJob;

use App\Enums\HireJobStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransitionHireJobStatusRequest extends FormRequest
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
            'status' => ['required', Rule::enum(HireJobStatus::class)],
            'notes' => ['nullable', 'string'],
        ];
    }
}
