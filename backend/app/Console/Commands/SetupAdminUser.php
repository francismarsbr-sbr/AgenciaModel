<?php

namespace App\Console\Commands;

use App\Models\CiudadEstado;
use App\Models\Pais;
use App\Models\Rol;
use App\Models\User;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Hash;

class SetupAdminUser extends Command
{
    protected $signature = 'admin:setup';

    protected $description = 'Configura el usuario administrador principal';

    public function handle(): int
    {
        $venezuela = Pais::firstOrCreate(
            ['nombre' => 'Venezuela'],
            ['codigo_iso' => 'VEN', 'activo' => true]
        );

        $caracas = CiudadEstado::firstOrCreate(
            ['pais_id' => $venezuela->id, 'nombre' => 'Caracas'],
            ['activo' => true]
        );

        $adminRol = Rol::where('slug', 'admin')->firstOrFail();

        $admin = User::updateOrCreate(
            ['email' => 'francismar.sbr@gmail.com'],
            [
                'nombre' => 'Francismar',
                'apellido' => 'San Blas',
                'password' => Hash::make('Emma2407'),
                'rol_id' => $adminRol->id,
                'estatus' => 'activo',
            ]
        );

        $admin->direccion()->updateOrCreate(
            ['usuario_id' => $admin->id],
            [
                'pais_id' => $venezuela->id,
                'ciudad_estado_id' => $caracas->id,
                'zona_cobertura' => 'Capital',
            ]
        );

        $admin->wallet()->firstOrCreate(['usuario_id' => $admin->id]);

        User::where('email', 'admin@agencia.com')->where('id', '!=', $admin->id)->delete();

        $this->info('Admin configurado: francismar.sbr@gmail.com (Venezuela - Caracas)');

        return self::SUCCESS;
    }
}
