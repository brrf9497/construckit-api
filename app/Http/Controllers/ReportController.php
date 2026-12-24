<?php

namespace App\Http\Controllers;

use App\Enums\MaintenanceType;
use App\Models\Equipment;
use App\Models\Maintenance;
use App\Queries\EquipmentReport;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ReportController extends Controller
{
    private const PREVENTIVE_INTERVAL = 250;

    public function show(Request $request, Equipment $equipment, EquipmentReport $report): JsonResponse
    {
        $data = $request->validate([
            'from' => ['required', 'date_format:Y-m-d'],
            'to' => ['required', 'date_format:Y-m-d', 'after_or_equal:from'],
        ]);

        return response()->json(['data' => $report->forPeriod($equipment, $data['from'], $data['to'])]);
    }

    public function due(): JsonResponse
    {
        $preventives = Maintenance::where('type', MaintenanceType::Preventive)
            ->selectRaw('equipment_id, MAX(hour_meter) AS last_preventive_hour_meter')
            ->groupBy('equipment_id');
        $elapsed = 'equipment.current_hour_meter - COALESCE(p.last_preventive_hour_meter, 0)';

        $equipment = Equipment::leftJoinSub($preventives, 'p', 'equipment.id', '=', 'p.equipment_id')
            ->select('equipment.id', 'internal_code', 'current_hour_meter', 'p.last_preventive_hour_meter')
            ->selectRaw("$elapsed AS hours_since_preventive")
            ->whereRaw("$elapsed > ?", [self::PREVENTIVE_INTERVAL])
            ->orderByDesc('hours_since_preventive')->orderBy('equipment.id')
            ->paginate(25);

        return response()->json($equipment);
    }
}
