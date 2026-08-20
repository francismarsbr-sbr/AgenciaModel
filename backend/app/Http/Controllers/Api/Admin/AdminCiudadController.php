<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\CiudadEstado;
use App\Models\Pais;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminCiudadController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = CiudadEstado::with('pais')->orderBy('nombre');

        if ($request->filled('pais_id')) {
            $query->where('pais_id', $request->pais_id);
        }

        return response()->json($query->get());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'pais_id' => ['required', 'exists:paises,id'],
            'nombre' => ['required', 'string', 'max:150'],
            'activo' => ['boolean'],
        ]);

        $exists = CiudadEstado::where('pais_id', $validated['pais_id'])
            ->where('nombre', $validated['nombre'])
            ->exists();

        if ($exists) {
            return response()->json(['message' => 'Esta ciudad ya existe en el país seleccionado.'], 422);
        }

        $ciudad = CiudadEstado::create($validated);

        return response()->json($ciudad->load('pais'), 201);
    }

    public function update(Request $request, CiudadEstado $ciudad): JsonResponse
    {
        $validated = $request->validate([
            'pais_id' => ['required', 'exists:paises,id'],
            'nombre' => ['required', 'string', 'max:150'],
            'activo' => ['boolean'],
        ]);

        $ciudad->update($validated);

        return response()->json($ciudad->fresh()->load('pais'));
    }

    public function destroy(CiudadEstado $ciudad): JsonResponse
    {
        if ($ciudad->direcciones()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar una ciudad asociada a usuarios.',
            ], 422);
        }

        $ciudad->delete();

        return response()->json(['message' => 'Ciudad eliminada']);
    }
}
