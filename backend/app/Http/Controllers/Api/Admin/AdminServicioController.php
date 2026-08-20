<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Servicio;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminServicioController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Servicio::with('categoria')->orderBy('descripcion')->get()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'descripcion' => ['required', 'string', 'max:255'],
            'precio_base' => ['required', 'numeric', 'min:0'],
            'duracion_minutos' => ['required', 'integer', 'min:15'],
            'categoria_id' => ['nullable', 'exists:categorias,id'],
            'activo' => ['boolean'],
        ]);

        return response()->json(Servicio::create($validated)->load('categoria'), 201);
    }

    public function update(Request $request, Servicio $servicio): JsonResponse
    {
        $validated = $request->validate([
            'descripcion' => ['required', 'string', 'max:255'],
            'precio_base' => ['required', 'numeric', 'min:0'],
            'duracion_minutos' => ['required', 'integer', 'min:15'],
            'categoria_id' => ['nullable', 'exists:categorias,id'],
            'activo' => ['boolean'],
        ]);

        $servicio->update($validated);

        return response()->json($servicio->fresh()->load('categoria'));
    }

    public function destroy(Servicio $servicio): JsonResponse
    {
        if ($servicio->reservas()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar un servicio con reservas.',
            ], 422);
        }

        $servicio->delete();

        return response()->json(['message' => 'Servicio eliminado']);
    }
}
