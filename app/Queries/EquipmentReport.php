<?php

namespace App\Queries;

use App\Models\Equipment;
use Carbon\CarbonImmutable;

final class EquipmentReport
{
    public function forPeriod(Equipment $equipment, string $from, string $to): array
    {
        $start = CarbonImmutable::parse($from, Equipment::TIME_ZONE)->startOfDay()->utc();
        $end = CarbonImmutable::parse($to, Equipment::TIME_ZONE)->addDay()->startOfDay()->utc();

        // Agregar cada historial por separado evita multiplicar importes al cruzar filas.
        $fuel = $equipment->fuelLoads()
            ->where('loaded_at', '>=', $start)->where('loaded_at', '<', $end)
            ->selectRaw('SUM(liters) AS volume, SUM(amount_clp) AS cost, MAX(hour_meter) AS reading')
            ->first();
        $maintenance = $equipment->maintenances()
            ->whereBetween('maintenance_date', [$from, $to])
            ->selectRaw('SUM(cost_clp) AS cost, MAX(hour_meter) AS reading')
            ->first();

        $initial = max(
            $equipment->fuelLoads()->where('loaded_at', '<', $start)->max('hour_meter'),
            $equipment->maintenances()->where('maintenance_date', '<', $from)->max('hour_meter')
        );
        // Sin movimientos anteriores, usar la lectura de alta si se conoce.
        $initial ??= $equipment->initial_hour_meter;
        $final = max($fuel->reading, $maintenance->reading);
        $hours = $initial !== null && $final !== null ? bcsub((string) $final, (string) $initial, 2) : null;
        $totalCost = (int) $fuel->cost + (int) $maintenance->cost;
        $liters = (float) $fuel->volume;

        return [
            'equipment_id' => $equipment->id,
            'internal_code' => $equipment->internal_code,
            'period' => compact('from', 'to'),
            'total_liters' => $liters,
            'total_fuel_cost_clp' => (int) $fuel->cost,
            'total_maintenance_cost_clp' => (int) $maintenance->cost,
            'total_cost_clp' => $totalCost,
            'cost_per_hour_clp' => $hours > 0 ? round($totalCost / (float) $hours, 2) : null,
            'operating_hours' => $hours === null ? null : (float) $hours,
            'average_liters_per_hour' => $hours > 0 ? round($liters / (float) $hours, 2) : null,
        ];
    }
}
