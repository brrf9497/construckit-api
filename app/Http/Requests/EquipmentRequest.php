<?php

namespace App\Http\Requests;

use App\Enums\EquipmentStatus;
use App\Models\Equipment;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class EquipmentRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->internal_code)) {
            $this->merge(['internal_code' => mb_strtoupper(trim($this->internal_code))]);
        }
    }

    public function rules(): array
    {
        $required = $this->isMethod('patch') ? ['sometimes', 'required'] : ['required'];
        $unique = Rule::unique('equipment', 'internal_code');
        if ($this->route('equipment') instanceof Equipment) {
            $unique->ignore($this->route('equipment'));
        }

        return [
            'internal_code' => [...$required, 'string', 'max:50', $unique],
            'type' => [...$required, 'string', 'max:80'],
            'license_plate' => ['nullable', 'string', 'max:20'],
            'brand' => [...$required, 'string', 'max:100'],
            'model' => [...$required, 'string', 'max:100'],
            'current_hour_meter' => [...$required, 'numeric', 'decimal:0,2', 'between:0,9999999999.99'],
            'status' => [...$required, Rule::enum(EquipmentStatus::class)],
        ];
    }
}
