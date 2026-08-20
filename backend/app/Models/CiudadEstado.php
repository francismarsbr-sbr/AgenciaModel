<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class CiudadEstado extends Model
{
    protected $table = 'ciudades_estados';

    protected $fillable = ['pais_id', 'nombre', 'activo'];

    protected function casts(): array
    {
        return ['activo' => 'boolean'];
    }

    public function pais(): BelongsTo
    {
        return $this->belongsTo(Pais::class, 'pais_id');
    }

    public function direcciones(): HasMany
    {
        return $this->hasMany(Direccion::class, 'ciudad_estado_id');
    }
}
