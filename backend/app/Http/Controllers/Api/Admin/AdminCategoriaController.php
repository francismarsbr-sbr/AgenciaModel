<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\Categoria;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class AdminCategoriaController extends Controller
{
    public function index(): JsonResponse
    {
        return response()->json(
            Categoria::withCount(['perfiles', 'servicios'])->orderBy('nombre')->get()
        );
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:100', 'unique:categorias,nombre'],
            'descripcion' => ['nullable', 'string'],
        ]);

        return response()->json(Categoria::create($validated), 201);
    }

    public function update(Request $request, Categoria $categoria): JsonResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:100', 'unique:categorias,nombre,'.$categoria->id],
            'descripcion' => ['nullable', 'string'],
        ]);

        $categoria->update($validated);

        return response()->json($categoria->fresh()->loadCount(['perfiles', 'servicios']));
    }

    public function destroy(Categoria $categoria): JsonResponse
    {
        if ($categoria->perfiles()->exists() || $categoria->servicios()->exists()) {
            return response()->json([
                'message' => 'No se puede eliminar una categoría en uso.',
            ], 422);
        }

        $categoria->delete();

        return response()->json(['message' => 'Categoría eliminada']);
    }
}
