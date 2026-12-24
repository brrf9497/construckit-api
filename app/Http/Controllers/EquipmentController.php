<?php

namespace App\Http\Controllers;

use App\Actions\EquipmentWriter;
use App\Http\Requests\EquipmentRequest;
use App\Models\Equipment;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Response;

class EquipmentController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(Equipment::orderBy('internal_code')->paginate(25));
    }

    public function store(EquipmentRequest $request): JsonResponse
    {
        return response()->json(['data' => Equipment::create($request->validated())], 201);
    }

    public function show(Equipment $equipment): JsonResponse
    {
        return response()->json(['data' => $equipment]);
    }

    public function update(EquipmentRequest $request, Equipment $equipment, EquipmentWriter $writer): JsonResponse
    {
        return response()->json(['data' => $writer->update($equipment, $request->validated())]);
    }

    public function destroy(Equipment $equipment): Response
    {
        $equipment->delete();

        return response()->noContent();
    }
}
