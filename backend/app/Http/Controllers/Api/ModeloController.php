<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\Disponibilidad;
use App\Models\Perfil;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ModeloController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::query()
            ->whereHas('rol', fn ($q) => $q->where('slug', 'modelo'))
            ->where('estatus', 'activo')
            ->with(['perfil.categoria', 'perfil.portafolioItems', 'direccion.pais', 'direccion.ciudadEstado', 'disponibilidades']);

        $authUser = $request->user('sanctum');
        if ($authUser && $authUser->isModelo()) {
            $query->where('id', '!=', $authUser->id);
        }

        if ($request->filled('categoria_id')) {
            $query->whereHas('perfil', fn ($q) => $q->where('categoria_id', $request->categoria_id));
        }

        if ($request->filled('zona')) {
            $query->whereHas('direccion', fn ($q) => $q->where('zona_cobertura', 'ilike', '%'.$request->zona.'%'));
        }

        if ($request->filled('pais_id')) {
            $query->whereHas('direccion', fn ($q) => $q->where('pais_id', $request->pais_id));
        }

        if ($request->filled('ciudad_estado_id')) {
            $query->whereHas('direccion', fn ($q) => $q->where('ciudad_estado_id', $request->ciudad_estado_id));
        }

        return response()->json($query->paginate(12));
    }

    public function show(User $modelo): JsonResponse
    {
        abort_unless($modelo->isModelo(), 404);

        return response()->json(
            $modelo->load(['perfil.categoria', 'perfil.portafolioItems', 'direccion.pais', 'direccion.ciudadEstado', 'disponibilidades'])
        );
    }

    public function updatePerfil(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isModelo(), 403);

        $validated = $request->validate([
            'categoria_id' => ['nullable', 'exists:categorias,id'],
            'medidas' => [
                'nullable',
                'string',
                'max:100',
                'regex:/^\d+(\.\d+)?m?\s*[\/\-]\s*\d+(\.\d+)?\s*-\s*\d+(\.\d+)?\s*-\s*\d+(\.\d+)?$/i',
            ],
            'color_ojos' => ['nullable', 'string', 'max:50'],
            'color_cabello' => ['nullable', 'string', 'max:50'],
            'etnia' => ['nullable', 'string', 'max:50'],
            'estilo' => ['nullable', 'string', 'max:100'],
            'idiomas' => ['nullable', 'array'],
            'portafolio_url' => ['nullable', 'url'],
        ], [
            'medidas.regex' => 'Las medidas deben ir en el orden: altura / busto-cintura-cadera. Ejemplo: 175 / 88-60-90',
        ]);

        $perfil = $user->perfil ?? new Perfil(['usuario_id' => $user->id]);
        $perfil->fill($validated);
        $perfil->usuario_id = $user->id;
        $perfil->save();

        return response()->json($perfil->fresh()->load('categoria'));
    }

    public function storeDisponibilidad(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isModelo(), 403);

        $validated = $request->validate([
            'dias_semana' => ['required', 'array', 'min:1'],
            'dias_semana.*' => ['in:lunes,martes,miercoles,jueves,viernes,sabado,domingo'],
            'hora_inicio' => ['required', 'date_format:H:i'],
            'hora_fin' => ['required', 'date_format:H:i', 'after:hora_inicio'],
        ]);

        $disponibilidad = $user->disponibilidades()->create($validated);

        return response()->json($disponibilidad, 201);
    }

    public function destroyDisponibilidad(Request $request, Disponibilidad $disponibilidad): JsonResponse
    {
        abort_unless($request->user()->id === $disponibilidad->modelo_id, 403);
        $disponibilidad->delete();

        return response()->json(['message' => 'Disponibilidad eliminada']);
    }
}
