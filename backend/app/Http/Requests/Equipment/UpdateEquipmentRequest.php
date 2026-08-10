<?php

namespace App\Http\Requests\Equipment;

use App\Enums\EquipmentStatus;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateEquipmentRequest extends FormRequest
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
        $equipmentId = $this->route('equipment')?->id ?? $this->route('equipment');

        return [
            'asset_tag' => ['sometimes', 'string', 'max:50', Rule::unique('equipment', 'asset_tag')->ignore($equipmentId)],
            'name' => ['sometimes', 'string', 'max:255'],
            'category' => ['sometimes', 'string', 'max:100'],
            'make' => ['nullable', 'string', 'max:100'],
            'model' => ['nullable', 'string', 'max:100'],
            'year' => ['nullable', 'integer', 'min:1970', 'max:2100'],
            'serial_number' => ['nullable', 'string', 'max:100'],
            'status' => ['sometimes', Rule::enum(EquipmentStatus::class)],
            'daily_rate' => ['sometimes', 'numeric', 'min:0'],
            'notes' => ['nullable', 'string'],
        ];
    }
}
