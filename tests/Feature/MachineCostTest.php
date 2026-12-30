<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class MachineCostTest extends TestCase
{
    use RefreshDatabase;

    protected function beforeRefreshingDatabase(): void
    {
        if (! in_array(config('database.connections.'.config('database.default').'.database'), [':memory:', 'construckit_testing'], true)) {
            throw new \LogicException('Usa una base de pruebas aislada.');
        }
    }

    public function test_demo_cost_is_stable_after_reseeding(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);
        $truck = Equipment::where('internal_code', 'EXC-TEST-001')->sole();
        $this->assertSame(2, $truck->fuelLoads()->count());
        $this->assertSame(1, $truck->maintenances()->count());
        $this->getJson("/api/v1/equipment/{$truck->id}/report?from=2026-12-01&to=2026-12-03")
            ->assertOk()
            ->assertJsonPath('data.total_liters', 300)
            ->assertJsonPath('data.operating_hours', 50)
            ->assertJsonPath('data.average_liters_per_hour', 6)
            ->assertJsonPath('data.total_cost_clp', 350000)
            ->assertJsonPath('data.cost_per_hour_clp', 7000);
    }

    public function test_first_period_and_subsequent_period_use_different_references(): void
    {
        $this->travelTo(now()->setDate(2026, 12, 5));
        Sanctum::actingAs(User::factory()->create());
        $id = $this->postJson('/api/v1/equipment', Equipment::factory()->raw(['current_hour_meter' => 1000]))
            ->assertCreated()->json('data.id');
        $url = "/api/v1/equipment/$id";
        foreach ([[1, 1010, 100], [3, 1050, 200]] as [$day, $meter, $liters]) {
            $this->postJson("$url/fuel-loads", [
                'loaded_at' => "2026-12-0{$day}T11:00:00-03:00",
                'liters' => $liters,
                'amount_clp' => $liters * 1000,
                'hour_meter' => $meter,
            ])->assertCreated();
        }
        $this->postJson("$url/maintenances", [
            'type' => 'corrective',
            'maintenance_date' => '2026-12-03',
            'hour_meter' => 1050,
            'cost_clp' => 50000,
            'description' => 'Reparación de bomba',
        ])->assertCreated();

        $this->getJson("$url/report?from=2026-12-01&to=2026-12-03")->assertOk()
            ->assertJsonPath('data.total_cost_clp', 350000)
            ->assertJsonPath('data.operating_hours', 50)
            ->assertJsonPath('data.average_liters_per_hour', 6)
            ->assertJsonPath('data.cost_per_hour_clp', 7000);
        $this->getJson("$url/report?from=2026-12-03&to=2026-12-03")
            ->assertJsonPath('data.operating_hours', 40)
            ->assertJsonPath('data.cost_per_hour_clp', 6250);
    }

    public function test_zero_hours_preserve_cost_without_dividing_by_zero(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $equipment = Equipment::factory()->create(['initial_hour_meter' => 100, 'current_hour_meter' => 100]);
        $equipment->maintenances()->create([
            'type' => 'corrective', 'hour_meter' => 100, 'cost_clp' => 50000,
            'description' => 'Cambio de foco', 'maintenance_date' => '2026-12-03',
        ]);
        $this->getJson("/api/v1/equipment/{$equipment->id}/report?from=2026-12-01&to=2026-12-03")
            ->assertJsonPath('data.total_cost_clp', 50000)
            ->assertJsonPath('data.cost_per_hour_clp', null);
    }
}
