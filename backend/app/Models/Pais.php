<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pais extends Model
{
    protected $table = 'paises';

    protected $fillable = ['nombre', 'codigo_iso', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function ciudadesEstados(): HasMany
    {
        return $this->hasMany(CiudadEstado::class, 'pais_id');
    }
}
