<?php

namespace App\Http\Controllers;

use App\Actions\EquipmentWriter;
use App\Enums\MaintenanceType;
use App\Models\Equipment;
use App\Models\FuelLoad;
use App\Models\Maintenance;
use Carbon\CarbonImmutable;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

class OperationController extends Controller
{
    private const READING = ['required', 'numeric', 'decimal:0,2', 'between:0,9999999999.99'];

    private const PESOS = ['required', 'integer', 'min:0'];

    public function fuel(Request $request, Equipment $equipment, EquipmentWriter $writer): JsonResponse
    {
        $data = $request->validate([
            'loaded_at' => ['required', 'date_format:Y-m-d\TH:i:sP,Y-m-d\TH:i:s\Z,Y-m-d H:i:s', 'before_or_equal:now'],
            'liters' => ['required', 'numeric', 'decimal:0,3', 'between:0.001,999999999.999'],
            'amount_clp' => self::PESOS,
            'hour_meter' => self::READING,
        ]);
        $data['loaded_at'] = CarbonImmutable::parse($data['loaded_at'])->utc();

        return response()->json(['data' => $writer->record($equipment, new FuelLoad($data))], 201);
    }

    public function maintenance(Request $request, Equipment $equipment, EquipmentWriter $writer): JsonResponse
    {
        $data = $request->validate([
            'maintenance_date' => ['required', 'date_format:Y-m-d', 'before_or_equal:'.today(Equipment::TIME_ZONE)->toDateString()],
            'type' => ['required', Rule::enum(MaintenanceType::class)],
            'cost_clp' => self::PESOS,
            'hour_meter' => self::READING,
            'description' => ['required', 'string', 'max:5000'],
        ]);

        return response()->json(['data' => $writer->record($equipment, new Maintenance($data))], 201);
    }
}
