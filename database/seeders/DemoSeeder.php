<?php

namespace Database\Seeders;

use App\Enums\EquipmentStatus;
use App\Enums\MaintenanceType;
use App\Models\Equipment;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

class DemoSeeder extends Seeder
{
    public function run(): void
    {
        if (! app()->environment('local', 'testing')) {
            return;
        }

        DB::transaction(function () {
            User::firstOrCreate(['email' => 'demo@example.test'], [
                'name' => 'Supervisor de prueba',
                'password' => 'DemoLocal2025!',
            ]);

            $truck = $this->equipment('CAM-001', 'Camión', 'Volvo', 'FH', 1030);
            $this->equipment('EXC-001', 'Excavadora', 'Caterpillar', '320', 250.01);
            $this->equipment('GEN-001', 'Generador', 'Cummins', 'C90', 250);

            // Un reinicio no debe duplicar movimientos ni restablecer cambios del usuario.
            if (! $truck->wasRecentlyCreated) {
                return;
            }

            foreach ([['2025-04-01', 60, 1010], ['2025-04-05', 40, 1020], ['2025-04-08', 30, 1030]] as [$date, $liters, $meter]) {
                $truck->fuelLoads()->create([
                    'loaded_at' => $date.' 15:00:00',
                    'liters' => $liters,
                    'amount_clp' => $liters * 1200,
                    'hour_meter' => $meter,
                ]);
            }
            $truck->maintenances()->createMany([
                ['maintenance_date' => '2025-03-31', 'type' => MaintenanceType::Preventive, 'hour_meter' => 1000, 'cost_clp' => 90000, 'description' => 'Cambio de filtros'],
                ['maintenance_date' => '2025-04-03', 'type' => MaintenanceType::Corrective, 'hour_meter' => 1015, 'cost_clp' => 25000, 'description' => 'Reparación de fuga'],
                ['maintenance_date' => '2025-04-07', 'type' => MaintenanceType::Corrective, 'hour_meter' => 1025, 'cost_clp' => 15000, 'description' => 'Cambio de foco'],
            ]);
        });
    }

    private function equipment(string $code, string $type, string $brand, string $model, float $meter): Equipment
    {
        return Equipment::withTrashed()->firstOrCreate(['internal_code' => $code], [
            'type' => $type, 'brand' => $brand, 'model' => $model,
            'current_hour_meter' => $meter, 'status' => EquipmentStatus::Operational,
        ]);
    }
}
