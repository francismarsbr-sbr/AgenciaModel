<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\PortafolioItem;
use App\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;

class PortafolioController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isModelo(), 403);

        $perfil = $user->perfil;
        if (! $perfil) {
            return response()->json([]);
        }

        return response()->json(
            $perfil->portafolioItems()->orderBy('orden')->get()
        );
    }

    public function publicIndex(User $modelo): JsonResponse
    {
        abort_unless($modelo->isModelo(), 404);

        $items = $modelo->perfil?->portafolioItems()
            ->where('activo', true)
            ->orderBy('orden')
            ->get() ?? collect();

        return response()->json($items);
    }

    public function store(Request $request): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isModelo(), 403);

        $validated = $request->validate([
            'archivo' => ['required', 'file', 'max:51200'],
            'tipo' => ['required', 'in:foto,video'],
            'titulo' => ['nullable', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:500'],
        ]);

        $file = $request->file('archivo');
        $mime = $file->getMimeType() ?? '';

        if ($validated['tipo'] === 'foto') {
            $request->validate([
                'archivo' => ['mimes:jpeg,jpg,png,webp,gif'],
            ]);
        } else {
            $request->validate([
                'archivo' => ['mimetypes:video/mp4,video/webm,video/quicktime,video/x-msvideo'],
            ]);
        }

        $perfil = $user->perfil ?? $user->perfil()->create([]);

        $path = $file->store("portafolios/{$user->id}", 'public');

        $item = $perfil->portafolioItems()->create([
            'tipo' => $validated['tipo'],
            'titulo' => $validated['titulo'] ?? null,
            'descripcion' => $validated['descripcion'] ?? null,
            'archivo_path' => $path,
            'mime_type' => $mime,
            'orden' => ($perfil->portafolioItems()->max('orden') ?? 0) + 1,
        ]);

        return response()->json($item, 201);
    }

    public function update(Request $request, PortafolioItem $portafolioItem): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isModelo(), 403);
        abort_unless($portafolioItem->perfil?->usuario_id === $user->id, 403);

        $validated = $request->validate([
            'titulo' => ['nullable', 'string', 'max:150'],
            'descripcion' => ['nullable', 'string', 'max:500'],
            'orden' => ['nullable', 'integer', 'min:0'],
            'activo' => ['boolean'],
        ]);

        $portafolioItem->update($validated);

        return response()->json($portafolioItem->fresh());
    }

    public function destroy(Request $request, PortafolioItem $portafolioItem): JsonResponse
    {
        $user = $request->user();
        abort_unless($user->isModelo(), 403);
        abort_unless($portafolioItem->perfil?->usuario_id === $user->id, 403);

        Storage::disk('public')->delete($portafolioItem->archivo_path);
        $portafolioItem->delete();

        return response()->json(['message' => 'Elemento eliminado del portafolio']);
    }
}
