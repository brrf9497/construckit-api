<?php

namespace Tests\Feature;

use App\Models\Equipment;
use App\Models\User;
use Database\Seeders\DemoSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Laravel\Sanctum\Sanctum;
use Tests\TestCase;

class FleetTest extends TestCase
{
    use RefreshDatabase;

    private const BASE = '/api/v1/equipment';

    private const FUEL = ['loaded_at' => '2026-04-05T10:30:00-03:00', 'liters' => 10.125, 'amount_clp' => 11000];

    private const SERVICE = ['maintenance_date' => '2026-04-05', 'type' => 'preventive', 'cost_clp' => 0, 'description' => 'Garantía'];

    protected function beforeRefreshingDatabase(): void
    {
        if (! in_array(config('database.connections.'.config('database.default').'.database'), [':memory:', 'construckit_testing'], true)) {
            throw new \LogicException('Usa una base de pruebas aislada.');
        }
    }

    public function test_login_and_revocation(): void
    {
        $this->getJson(self::BASE)->assertUnauthorized();
        $user = User::factory()->create();
        $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'bad'])->assertUnauthorized();
        $token = $this->postJson('/api/v1/login', ['email' => $user->email, 'password' => 'password'])
            ->assertOk()->json('token');
        $this->withToken($token)->getJson(self::BASE)->assertOk();
        $this->deleteJson('/api/v1/logout')->assertNoContent();
        $this->assertDatabaseCount('personal_access_tokens', 0);
    }

    public function test_equipment_lifecycle_and_validation(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $data = Equipment::factory()->raw(['current_hour_meter' => 5]);
        $id = $this->postJson(self::BASE, $data)->assertCreated()->json('data.id');
        $url = self::BASE.'/'.$id;
        $this->postJson(self::BASE, $data)->assertUnprocessable()->assertJsonValidationErrors('internal_code');
        $this->patchJson($url, ['current_hour_meter' => 4])->assertUnprocessable();
        $this->patchJson($url, ['status' => 'unknown'])->assertUnprocessable();
        $this->patchJson($url, ['brand' => 'Iveco'])->assertOk();
        $this->getJson($url)->assertJsonPath('data.brand', 'Iveco');
        $this->deleteJson($url)->assertNoContent();
        $this->getJson($url)->assertNotFound();
        $this->assertSoftDeleted('equipment', ['id' => $id]);
    }

    public function test_reading_is_shared_between_operations(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $equipment = Equipment::factory()->create();
        $url = self::BASE.'/'.$equipment->id;
        $this->postJson("$url/fuel-loads", self::FUEL + ['hour_meter' => 110.25])->assertCreated();
        $this->assertSame('110.25', $equipment->refresh()->current_hour_meter);
        $this->postJson("$url/maintenances", self::SERVICE + ['hour_meter' => 110])->assertUnprocessable()->assertJsonValidationErrors('hour_meter');
        $this->assertDatabaseCount('maintenances', 0);
        $this->postJson("$url/maintenances", self::SERVICE + ['hour_meter' => 120])->assertCreated();
        $this->postJson("$url/fuel-loads", self::FUEL + ['hour_meter' => 119])->assertUnprocessable();
        $this->postJson("$url/fuel-loads", self::FUEL + ['hour_meter' => 120])->assertCreated();
        $this->assertDatabaseCount('fuel_loads', 2);
        $this->assertSame('120.00', $equipment->refresh()->current_hour_meter);
    }

    public function test_invalid_volume_and_older_date_do_not_advance_meter(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $equipment = Equipment::factory()->create();
        $url = self::BASE.'/'.$equipment->id;
        $this->postJson("$url/maintenances", self::SERVICE + ['hour_meter' => 1])->assertCreated();
        foreach ([['liters' => 0], ['loaded_at' => '2026-04-04 10:00:00']] as $override) {
            $this->postJson("$url/fuel-loads", $override + self::FUEL + ['hour_meter' => 2])->assertUnprocessable();
        }
        $this->assertSame('1.00', $equipment->refresh()->current_hour_meter);
        $this->assertDatabaseCount('fuel_loads', 0);
    }

    public function test_report_aggregates_independently_and_excludes_other_equipment(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $this->seed(DemoSeeder::class);
        $this->seed(DemoSeeder::class);
        $this->assertSame(3, Equipment::where('internal_code', 'CAM-001')->sole()->fuelLoads()->count());
        Equipment::factory()->create()->fuelLoads()->create(self::FUEL + ['hour_meter' => 999]);
        $id = Equipment::where('internal_code', 'CAM-001')->sole()->id;
        $this->getJson(self::BASE."/$id/report?from=2026-04-01&to=2026-04-07")->assertOk()
            ->assertJsonPath('data.total_liters', 100)
            ->assertJsonPath('data.total_fuel_cost_clp', 120000)
            ->assertJsonPath('data.total_maintenance_cost_clp', 40000)
            ->assertJsonPath('data.operating_hours', 25)
            ->assertJsonPath('data.average_liters_per_hour', 4);
    }

    public function test_report_handles_missing_and_equal_readings_and_local_midnight(): void
    {
        Sanctum::actingAs(User::factory()->create());
        $url = self::BASE.'/'.Equipment::factory()->create()->id;
        $report = "$url/report?from=2026-01-02&to=2026-01-02";
        $this->getJson("$url/report?from=2026-01-02&to=2026-01-01")->assertUnprocessable();
        $this->getJson($report)->assertJsonPath('data.total_liters', 0)->assertJsonPath('data.average_liters_per_hour', null);
        foreach (['2026-01-02T02:59:59Z', '2026-01-03T02:59:59Z', '2026-01-03T03:00:00Z'] as $time) {
            $this->postJson("$url/fuel-loads", ['loaded_at' => $time, 'hour_meter' => 10] + self::FUEL)->assertCreated();
        }
        $this->getJson($report)->assertJsonPath('data.total_liters', 10.125)->assertJsonPath('data.average_liters_per_hour', null);
        $this->getJson("$url/report?from=2026-01-01&to=2026-01-03")->assertJsonPath('data.operating_hours', null);
    }

    public function test_due_is_strict_and_ignores_correctives(): void
    {
        Sanctum::actingAs(User::factory()->create());
        Equipment::factory()->create(['current_hour_meter' => 250]);
        $due = Equipment::factory()->create(['current_hour_meter' => 250.01]);
        $serviced = Equipment::factory()->create(['current_hour_meter' => 550]);
        $serviced->maintenances()->create(self::SERVICE + ['hour_meter' => 300]);
        $serviced->maintenances()->create(['type' => 'corrective', 'hour_meter' => 500] + self::SERVICE);
        $this->getJson(self::BASE.'/preventive-due')->assertOk()->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $due->id);
        $serviced->update(['current_hour_meter' => 551]);
        $due->delete();
        $this->getJson(self::BASE.'/preventive-due')->assertJsonCount(1, 'data')->assertJsonPath('data.0.id', $serviced->id);
    }
}
