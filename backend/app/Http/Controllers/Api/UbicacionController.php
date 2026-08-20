<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Models\CiudadEstado;
use App\Models\Pais;
use Illuminate\Http\JsonResponse;

class UbicacionController extends Controller
{
    public function paises(): JsonResponse
    {
        $paises = Pais::where('activo', true)
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'codigo_iso']);

        return response()->json($paises);
    }

    public function ciudadesEstados(Pais $pais): JsonResponse
    {
        $ciudades = CiudadEstado::where('pais_id', $pais->id)
            ->where('activo', true)
            ->orderBy('nombre')
            ->get(['id', 'nombre', 'pais_id']);

        return response()->json($ciudades);
    }
}
