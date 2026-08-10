<?php

namespace App\Http\Requests\HireJob;

use App\Enums\HireJobStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreHireJobRequest extends FormRequest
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
            'reference' => ['required', 'string', 'max:50', 'unique:hire_jobs,reference'],
            'customer_id' => ['required', 'integer', 'exists:customers,id'],
            'site_name' => ['required', 'string', 'max:255'],
            'site_address_line1' => ['nullable', 'string', 'max:255'],
            'site_address_line2' => ['nullable', 'string', 'max:255'],
            'site_city' => ['nullable', 'string', 'max:100'],
            'site_state' => ['nullable', 'string', 'max:50'],
            'site_postcode' => ['nullable', 'string', 'max:20'],
            'site_country' => ['nullable', 'string', 'max:2'],
            'planned_start_date' => ['required', 'date'],
            'planned_end_date' => ['required', 'date', 'after_or_equal:planned_start_date'],
            'status' => ['sometimes', Rule::enum(HireJobStatus::class)],
            'quoted_amount' => ['nullable', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
