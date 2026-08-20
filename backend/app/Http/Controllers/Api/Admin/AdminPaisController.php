<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Pais;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminPaisController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Pais::withCount('ciudadesEstados')->orderBy('nombre')->get()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:100', 'unique:paises,nombre'],
            'codigo_iso' => ['nullable', 'string', 'max:3'],
            'activo' => ['boolean'],
        ]);

        $pais = Pais::create($validated);

        return response()->json($pais, 201);
    }

    public function update(Request $request, Pais $pais): JsonResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:100', 'unique:paises,nombre,'.$pais->id],
            'codigo_iso' => ['nullable', 'string', 'max:3'],
            'activo' => ['boolean'],
        ]);

        $pais->update($validated);

        return response()->json($pais->fresh()->loadCount('ciudadesEstados'));
    }

    public function destroy(Pais $pais): JsonResponse
    {
        if ($pais->ciudadesEstados()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar un país con ciudades registradas.',
            ], 422);
        }

        $pais->delete();

        return response()->json(['message' => 'País eliminado']);
    }
}
