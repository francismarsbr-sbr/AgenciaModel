<?php

namespace Database\Seeders;

use App\Models\Categoria;
use App\Models\CiudadEstado;
use App\Models\Permiso;
use App\Models\Rol;
use App\Models\Servicio;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call(PaisCiudadSeeder::class);

        $mexico = CiudadEstado::whereHas('pais', fn ($q) => $q->where('nombre', 'México'))->get()->keyBy('nombre');
        $venezuela = CiudadEstado::whereHas('pais', fn ($q) => $q->where('nombre', 'Venezuela'))->get()->keyBy('nombre');

        $roles = collect([
            ['nombre' => 'Modelo', 'slug' => 'modelo'],
            ['nombre' => 'Cliente', 'slug' => 'cliente'],
            ['nombre' => 'Administrador', 'slug' => 'admin'],
        ])->map(fn ($rol) => Rol::create($rol));

        $permisos = collect([
            ['nombre' => 'Gestionar usuarios', 'slug' => 'gestionar_usuarios'],
            ['nombre' => 'Gestionar reservas', 'slug' => 'gestionar_reservas'],
            ['nombre' => 'Gestionar portafolio', 'slug' => 'gestionar_portafolio'],
            ['nombre' => 'Ver wallet', 'slug' => 'ver_wallet'],
            ['nombre' => 'Crear reservas', 'slug' => 'crear_reservas'],
        ])->map(fn ($permiso) => Permiso::create($permiso));

        $adminRol = $roles->firstWhere('slug', 'admin');
        $modeloRol = $roles->firstWhere('slug', 'modelo');
        $clienteRol = $roles->firstWhere('slug', 'cliente');

        $adminRol->permisos()->attach($permisos->pluck('id'));
        $modeloRol->permisos()->attach($permisos->whereIn('slug', ['gestionar_portafolio', 'ver_wallet'])->pluck('id'));
        $clienteRol->permisos()->attach($permisos->whereIn('slug', ['crear_reservas', 'ver_wallet'])->pluck('id'));

        $categorias = collect([
            ['nombre' => 'Fashion', 'descripcion' => 'Pasarela y editorial de moda'],
            ['nombre' => 'Comercial', 'descripcion' => 'Publicidad y campañas comerciales'],
            ['nombre' => 'Fitness', 'descripcion' => 'Deporte y bienestar'],
            ['nombre' => 'Plus Size', 'descripcion' => 'Modelaje inclusivo'],
        ])->map(fn ($cat) => Categoria::create($cat));

        collect([
            ['descripcion' => 'Sesión fotográfica básica (2h)', 'precio_base' => 150, 'duracion_minutos' => 120, 'categoria_id' => $categorias[0]->id],
            ['descripcion' => 'Campaña comercial (4h)', 'precio_base' => 350, 'duracion_minutos' => 240, 'categoria_id' => $categorias[1]->id],
            ['descripcion' => 'Evento / pasarela (6h)', 'precio_base' => 500, 'duracion_minutos' => 360, 'categoria_id' => $categorias[0]->id],
        ])->each(fn ($servicio) => Servicio::create($servicio));

        $admin = User::create([
            'nombre' => 'Francismar',
            'apellido' => 'San Blas',
            'email' => 'francismar.sbr@gmail.com',
            'password' => Hash::make('Emma2407'),
            'rol_id' => $adminRol->id,
        ]);
        $admin->direccion()->create([
            'pais_id' => $venezuela['Caracas']->pais_id,
            'ciudad_estado_id' => $venezuela['Caracas']->id,
            'zona_cobertura' => 'Capital',
        ]);
        $admin->wallet()->create(['balance_fiat' => 0]);

        $modelo = User::create([
            'nombre' => 'Ana',
            'apellido' => 'García',
            'email' => 'modelo@agencia.com',
            'password' => Hash::make('password123'),
            'fecha_nacimiento' => '1998-05-15',
            'rol_id' => $modeloRol->id,
        ]);
        $modelo->direccion()->create([
            'pais_id' => $mexico['Guadalajara']->pais_id,
            'ciudad_estado_id' => $mexico['Guadalajara']->id,
            'zona_cobertura' => 'Occidente',
        ]);
        $modelo->wallet()->create(['balance_fiat' => 500]);
        $modelo->perfil()->create([
            'categoria_id' => $categorias[0]->id,
            'medidas' => '175 / 88-60-90',
            'color_ojos' => 'Café',
            'color_cabello' => 'Negro',
            'etnia' => 'Latina',
            'estilo' => 'Editorial',
            'idiomas' => ['Español', 'Inglés'],
        ]);
        $modelo->disponibilidades()->create([
            'dias_semana' => ['lunes', 'miercoles', 'viernes'],
            'hora_inicio' => '09:00',
            'hora_fin' => '18:00',
        ]);

        $cliente = User::create([
            'nombre' => 'Carlos',
            'apellido' => 'López',
            'email' => 'cliente@agencia.com',
            'password' => Hash::make('password123'),
            'rol_id' => $clienteRol->id,
        ]);
        $cliente->direccion()->create([
            'pais_id' => $mexico['Monterrey']->pais_id,
            'ciudad_estado_id' => $mexico['Monterrey']->id,
            'zona_cobertura' => 'Norte',
        ]);
        $cliente->wallet()->create(['balance_fiat' => 1000, 'binance_crypto' => 50]);
    }
}
