<?php

namespace App\Actions;

use App\Models\Equipment;
use App\Models\FuelLoad;
use App\Models\Maintenance;
use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

final class EquipmentWriter
{
    public function update(Equipment $equipment, array $data): Equipment
    {
        return DB::transaction(function () use ($equipment, $data) {
            $current = Equipment::lockForUpdate()->findOrFail($equipment->id);
            if (isset($data['current_hour_meter'])) {
                $this->checkReading($current, $data['current_hour_meter'], 'current_hour_meter');
            }
            $current->update($data);

            return $current;
        });
    }

    public function record(Equipment $equipment, FuelLoad|Maintenance $operation): FuelLoad|Maintenance
    {
        return DB::transaction(function () use ($equipment, $operation) {
            // Ambas operaciones compiten por la misma lectura, incluso si van a tablas distintas.
            $current = Equipment::lockForUpdate()->findOrFail($equipment->id);
            $this->checkReading($current, $operation->hour_meter, 'hour_meter');
            $this->checkDay($current, $operation);

            $operation->equipment()->associate($current);
            $operation->save();
            if (bccomp($operation->hour_meter, $current->current_hour_meter, 2) > 0) {
                $current->update(['current_hour_meter' => $operation->hour_meter]);
            }

            return $operation;
        });
    }

    private function checkReading(Equipment $equipment, string $reading, string $field): void
    {
        if (bccomp($reading, $equipment->current_hour_meter, 2) < 0) {
            throw ValidationException::withMessages([
                $field => "El horómetro no puede ser inferior a {$equipment->current_hour_meter} h.",
            ]);
        }
    }

    private function checkDay(Equipment $equipment, FuelLoad|Maintenance $operation): void
    {
        $fuel = $operation instanceof FuelLoad;
        $day = $fuel
            ? $operation->loaded_at->copy()->setTimezone(Equipment::TIME_ZONE)->toDateString()
            : $operation->maintenance_date->toDateString();

        $nextDay = CarbonImmutable::parse($day, Equipment::TIME_ZONE)->addDay()->startOfDay()->utc();

        if ($equipment->fuelLoads()->where('loaded_at', '>=', $nextDay)->exists()
            || $equipment->maintenances()->where('maintenance_date', '>', $day)->exists()) {
            throw ValidationException::withMessages([
                ($fuel ? 'loaded_at' : 'maintenance_date') => 'Ya hay una operación de un día posterior para este equipo.',
            ]);
        }
    }
}
