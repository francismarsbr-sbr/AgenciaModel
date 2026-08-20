<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\CiudadEstado;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AdminUsuarioController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = User::with(['rol', 'direccion.pais', 'direccion.ciudadEstado']);

        if ($request->filled('rol')) {
            $query->whereHas('rol', fn ($q) => $q->where('slug', $request->rol));
        }

        if ($request->filled('search')) {
            $search = $request->search;
            $query->where(function ($q) use ($search) {
                $q->where('nombre', 'ilike', "%{$search}%")
                    ->orWhere('apellido', 'ilike', "%{$search}%")
                    ->orWhere('email', 'ilike', "%{$search}%");
            });
        }

        return response()->json($query->latest()->paginate(15));
    }

    public function roles(): JsonResponse
    {
        return response()->json(Rol::orderBy('nombre')->get());
    }

    public function store(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'string', 'min:8'],
            'rol' => ['required', 'in:modelo,cliente,admin'],
            'estatus' => ['nullable', 'in:activo,inactivo,suspendido'],
            'pais_id' => ['required', 'exists:paises,id'],
            'ciudad_estado_id' => ['required', 'exists:ciudades_estados,id'],
            'zona_cobertura' => ['nullable', 'string', 'max:150'],
        ]);

        $ciudad = CiudadEstado::findOrFail($validated['ciudad_estado_id']);
        if ((int) $ciudad->pais_id !== (int) $validated['pais_id']) {
            throw ValidationException::withMessages([
                'ciudad_estado_id' => ['La ciudad no pertenece al país seleccionado.'],
            ]);
        }

        $rol = Rol::where('slug', $validated['rol'])->firstOrFail();

        $user = User::create([
            'nombre' => $validated['nombre'],
            'apellido' => $validated['apellido'],
            'email' => $validated['email'],
            'password' => Hash::make($validated['password']),
            'rol_id' => $rol->id,
            'estatus' => $validated['estatus'] ?? 'activo',
        ]);

        $user->direccion()->create([
            'pais_id' => $validated['pais_id'],
            'ciudad_estado_id' => $validated['ciudad_estado_id'],
            'zona_cobertura' => $validated['zona_cobertura'] ?? null,
        ]);

        $user->wallet()->create();

        if ($user->isModelo()) {
            $user->perfil()->create();
        }

        return response()->json(
            $user->load(['rol', 'direccion.pais', 'direccion.ciudadEstado', 'wallet']),
            201
        );
    }

    public function update(Request $request, User $usuario): JsonResponse
    {
        $validated = $request->validate([
            'nombre' => ['sometimes', 'string', 'max:100'],
            'apellido' => ['sometimes', 'string', 'max:100'],
            'email' => ['sometimes', 'email', 'unique:users,email,'.$usuario->id],
            'password' => ['nullable', 'string', 'min:8'],
            'rol' => ['sometimes', 'in:modelo,cliente,admin'],
            'estatus' => ['sometimes', 'in:activo,inactivo,suspendido'],
            'pais_id' => ['sometimes', 'exists:paises,id'],
            'ciudad_estado_id' => ['sometimes', 'exists:ciudades_estados,id'],
            'zona_cobertura' => ['nullable', 'string', 'max:150'],
        ]);

        if (isset($validated['rol'])) {
            $rol = Rol::where('slug', $validated['rol'])->firstOrFail();
            $usuario->rol_id = $rol->id;
            unset($validated['rol']);
        }

        if (! empty($validated['password'])) {
            $usuario->password = Hash::make($validated['password']);
        }
        unset($validated['password']);

        $direccionData = [];
        foreach (['pais_id', 'ciudad_estado_id', 'zona_cobertura'] as $field) {
            if (array_key_exists($field, $validated)) {
                $direccionData[$field] = $validated[$field];
                unset($validated[$field]);
            }
        }

        $usuario->update($validated);

        if ($direccionData) {
            $usuario->direccion()->updateOrCreate(['usuario_id' => $usuario->id], $direccionData);
        }

        return response()->json(
            $usuario->fresh()->load(['rol', 'direccion.pais', 'direccion.ciudadEstado', 'wallet'])
        );
    }

    public function destroy(User $usuario): JsonResponse
    {
        if ($usuario->id === auth()->id()) {
            return response()->json(['message' => 'No puedes eliminar tu propia cuenta.'], 422);
        }

        $usuario->delete();

        return response()->json(['message' => 'Usuario eliminado']);
    }
}
