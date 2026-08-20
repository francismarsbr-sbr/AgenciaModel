<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Disponibilidad extends Model
{
    protected $table = 'disponibilidades';
    protected $fillable = [
        'modelo_id',
        'dias_semana',
        'hora_inicio',
        'hora_fin',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'dias_semana' => 'array',
            'activo' => 'boolean',
        ];
    }

    public function modelo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modelo_id');
    }

    public function reservas(): HasMany
    {
        return $this->hasMany(Reserva::class, 'disponibilidad_id');
    }
}
