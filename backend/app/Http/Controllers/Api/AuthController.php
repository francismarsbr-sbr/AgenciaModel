<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CiudadEstado;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Hash;
use Illuminate\Validation\ValidationException;

class AuthController extends Controller
{
    public function register(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'nombre' => ['required', 'string', 'max:100'],
            'apellido' => ['required', 'string', 'max:100'],
            'email' => ['required', 'email', 'unique:users,email'],
            'password' => ['required', 'confirmed', 'string', 'min:8'],
            'fecha_nacimiento' => ['nullable', 'date'],
            'rol' => ['required', 'in:modelo,cliente'],
            'pais_id' => ['required', 'exists:paises,id'],
            'ciudad_estado_id' => ['required', 'exists:ciudades_estados,id'],
            'zona_cobertura' => ['nullable', 'string', 'max:150'],
        ]);

        $ciudad = CiudadEstado::findOrFail($validated['ciudad_estado_id']);
        if ((int) $ciudad->pais_id !== (int) $validated['pais_id']) {
            throw ValidationException::withMessages([
                'ciudad_estado_id' => ['La ciudad seleccionada no pertenece al país indicado.'],
            ]);
        }

        $rol = Rol::where('slug', $validated['rol'])->firstOrFail();

        $user = User::create([
            'nombre' => $validated['nombre'],
            'apellido' => $validated['apellido'],
            'email' => $validated['email'],
            'password' => $validated['password'],
            'fecha_nacimiento' => $validated['fecha_nacimiento'] ?? null,
            'rol_id' => $rol->id,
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

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'message' => 'Usuario registrado correctamente',
            'user' => $user->load(['rol', 'direccion.pais', 'direccion.ciudadEstado', 'wallet', 'perfil']),
            'token' => $token,
        ], 201);
    }

    public function login(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
            'password' => ['required'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user || ! Hash::check($validated['password'], $user->password)) {
            return response()->json(['message' => 'Credenciales inválidas'], 401);
        }

        if ($user->estatus !== 'activo') {
            return response()->json(['message' => 'Cuenta inactiva o suspendida'], 403);
        }

        $token = $user->createToken('auth-token')->plainTextToken;

        return response()->json([
            'message' => 'Inicio de sesión exitoso',
            'user' => $user->load(['rol', 'direccion.pais', 'direccion.ciudadEstado', 'wallet', 'perfil.categoria']),
            'token' => $token,
        ]);
    }

    public function logout(Request $request): JsonResponse
    {
        $request->user()->currentAccessToken()->delete();

        return response()->json(['message' => 'Sesión cerrada']);
    }

    public function me(Request $request): JsonResponse
    {
        return response()->json(
            $request->user()->load(['rol.permisos', 'direccion.pais', 'direccion.ciudadEstado', 'wallet', 'perfil.categoria'])
        );
    }

    public function verificarEmail(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email'],
        ]);

        $user = User::where('email', $validated['email'])->first();

        if (! $user) {
            return response()->json([
                'message' => 'No existe una cuenta registrada con ese correo.',
            ], 404);
        }

        if ($user->estatus !== 'activo') {
            return response()->json([
                'message' => 'Esta cuenta está inactiva o suspendida.',
            ], 403);
        }

        return response()->json([
            'message' => 'Correo verificado',
            'email' => $user->email,
            'nombre' => $user->nombre,
        ]);
    }

    public function recuperarPassword(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'email' => ['required', 'email', 'exists:users,email'],
            'password' => ['required', 'confirmed', 'string', 'min:8'],
        ], [
            'email.exists' => 'No existe una cuenta registrada con ese correo.',
            'password.confirmed' => 'La nueva contraseña y la confirmación no coinciden.',
            'password.min' => 'La nueva contraseña debe tener al menos 8 caracteres.',
        ]);

        $user = User::where('email', $validated['email'])->firstOrFail();

        if ($user->estatus !== 'activo') {
            return response()->json([
                'message' => 'Esta cuenta está inactiva o suspendida.',
            ], 403);
        }

        $user->password = $validated['password'];
        $user->save();
        $user->tokens()->delete();

        return response()->json([
            'message' => 'Contraseña actualizada correctamente. Ya puedes iniciar sesión.',
        ]);
    }
}
