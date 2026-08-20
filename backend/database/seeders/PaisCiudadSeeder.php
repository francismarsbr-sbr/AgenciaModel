<?php

namespace Database\Seeders;

use App\Models\CiudadEstado;
use App\Models\Pais;
use Illuminate\Database\Seeder;

class PaisCiudadSeeder extends Seeder
{
    public function run(): void
    {
        $data = [
            'México' => ['CDMX', 'Guadalajara', 'Monterrey', 'Puebla', 'Cancún', 'Tijuana', 'León', 'Mérida'],
            'Estados Unidos' => ['New York', 'Los Angeles', 'Miami', 'Chicago', 'Houston', 'Las Vegas'],
            'Colombia' => ['Bogotá', 'Medellín', 'Cali', 'Barranquilla', 'Cartagena'],
            'España' => ['Madrid', 'Barcelona', 'Valencia', 'Sevilla', 'Bilbao'],
            'Argentina' => ['Buenos Aires', 'Córdoba', 'Rosario', 'Mendoza'],
            'Venezuela' => ['Caracas', 'Maracaibo', 'Valencia', 'Barquisimeto', 'Maracay', 'San Cristóbal'],
        ];

        foreach ($data as $paisNombre => $ciudades) {
            $pais = Pais::create([
                'nombre' => $paisNombre,
                'codigo_iso' => match ($paisNombre) {
                    'México' => 'MEX',
                    'Estados Unidos' => 'USA',
                    'Colombia' => 'COL',
                    'España' => 'ESP',
                    'Argentina' => 'ARG',
                    'Venezuela' => 'VEN',
                    default => null,
                },
            ]);

            foreach ($ciudades as $ciudad) {
                CiudadEstado::create([
                    'pais_id' => $pais->id,
                    'nombre' => $ciudad,
                ]);
            }
        }
    }
}
