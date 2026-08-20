<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Direccion extends Model
{
    protected $table = 'direcciones';

    protected $fillable = [
        'usuario_id',
        'pais_id',
        'ciudad_estado_id',
        'zona_cobertura',
    ];

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function pais(): BelongsTo
    {
        return $this->belongsTo(Pais::class, 'pais_id');
    }

    public function ciudadEstado(): BelongsTo
    {
        return $this->belongsTo(CiudadEstado::class, 'ciudad_estado_id');
    }
}
