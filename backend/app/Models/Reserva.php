<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;

class Reserva extends Model
{
    protected $table = 'reservas';
    protected $fillable = [
        'modelo_id',
        'cliente_id',
        'servicio_id',
        'disponibilidad_id',
        'programado_en',
        'estatus',
        'estatus_pago',
        'metodo_pago',
        'pagado_en',
        'precio_total',
        'notas',
    ];

    protected function casts(): array
    {
        return [
            'programado_en' => 'datetime',
            'pagado_en' => 'datetime',
            'precio_total' => 'decimal:2',
        ];
    }

    public function modelo(): BelongsTo
    {
        return $this->belongsTo(User::class, 'modelo_id');
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(User::class, 'cliente_id');
    }

    public function servicio(): BelongsTo
    {
        return $this->belongsTo(Servicio::class, 'servicio_id');
    }

    public function disponibilidad(): BelongsTo
    {
        return $this->belongsTo(Disponibilidad::class, 'disponibilidad_id');
    }

    public function historiales(): HasMany
    {
        return $this->hasMany(Historial::class, 'reserva_id');
    }

    public function booking(): HasOne
    {
        return $this->hasOne(Booking::class, 'reserva_id');
    }
}
