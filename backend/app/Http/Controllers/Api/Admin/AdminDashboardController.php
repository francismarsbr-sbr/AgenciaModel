<?php

namespace App\Http\Controllers\Api\Admin;

use App\Http\Controllers\Controller;
use App\Models\CiudadEstado;
use App\Models\Pais;
use App\Models\Reserva;
use App\Models\User;
use Illuminate\Http\JsonResponse;

class AdminDashboardController extends Controller
{
    public function stats(): JsonResponse
    {
        return response()->json([
            'usuarios' => User::count(),
            'modelos' => User::whereHas('rol', fn ($q) => $q->where('slug', 'modelo'))->count(),
            'clientes' => User::whereHas('rol', fn ($q) => $q->where('slug', 'cliente'))->count(),
            'reservas' => Reserva::count(),
            'reservas_pendientes' => Reserva::where('estatus', 'pendiente')->count(),
            'paises' => Pais::count(),
            'ciudades' => CiudadEstado::count(),
        ]);
    }
}
