<?php

namespace App\Http\Requests\Equipment;

use App\Enums\EquipmentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreEquipmentRequest extends FormRequest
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
            'asset_tag' => ['required', 'string', 'max:50', 'unique:equipment,asset_tag'],
            'name' => ['required', 'string', 'max:255'],
            'category' => ['required', 'string', 'max:100'],
            'make' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'min:1970', 'max:2100'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'status' => ['sometimes', Rule::enum(EquipmentStatus::class)],
            'daily_rate' => ['required', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
