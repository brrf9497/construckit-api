<?php

namespace Database\Factories;

use App\Enums\EquipmentStatus;
use Illuminate\Database\Eloquent\Factories\Factory;

class EquipmentFactory extends Factory
{
    public function definition(): array
    {
        return [
            'internal_code' => fake()->unique()->bothify('EQ-####??'),
            'type' => 'Camión',
            'brand' => 'Volvo',
            'model' => 'FH',
            'current_hour_meter' => 0,
            'status' => EquipmentStatus::Operational->value,
        ];
    }
}
