<?php

namespace App\Http\Requests\HireJob;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateHireJobRequest extends FormRequest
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
        $hireJobId = $this->route('hire_job')?->id ?? $this->route('hire_job');

        return [
            'reference' => ['sometimes', 'string', 'max:50', Rule::unique('hire_jobs', 'reference')->ignore($hireJobId)],
            'customer_id' => ['sometimes', 'integer', 'exists:customers,id'],
            'site_name' => ['sometimes', 'string', 'max:255'],
            'site_address_line1' => ['nullable', 'string', 'max:255'],
            'site_address_line2' => ['nullable', 'string', 'max:255'],
            'site_city' => ['nullable', 'string', 'max:100'],
            'site_state' => ['nullable', 'string', 'max:50'],
            'site_postcode' => ['nullable', 'string', 'max:20'],
            'site_country' => ['nullable', 'string', 'max:2'],
            'planned_start_date' => ['sometimes', 'date'],
            'planned_end_date' => ['sometimes', 'date', 'after_or_equal:planned_start_date'],
            'quoted_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
