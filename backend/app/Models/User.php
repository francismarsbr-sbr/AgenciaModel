<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Laravel\Sanctum\HasApiTokens;

class User extends Authenticatable
{
    use HasApiTokens, HasFactory, Notifiable;

    protected $fillable = [
        'nombre',
        'apellido',
        'email',
        'password',
        'fecha_nacimiento',
        'estatus',
        'rol_id',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'fecha_nacimiento' => 'date',
            'password' => 'hashed',
        ];
    }

    public function rol(): BelongsTo
    {
        return $this->belongsTo(Rol::class, 'rol_id');
    }

    public function direccion(): HasOne
    {
        return $this->hasOne(Direccion::class, 'usuario_id');
    }

    public function wallet(): HasOne
    {
        return $this->hasOne(Wallet::class, 'usuario_id');
    }

    public function perfil(): HasOne
    {
        return $this->hasOne(Perfil::class, 'usuario_id');
    }

    public function disponibilidades(): HasMany
    {
        return $this->hasMany(Disponibilidad::class, 'modelo_id');
    }

    public function reservasComoModelo(): HasMany
    {
        return $this->hasMany(Reserva::class, 'modelo_id');
    }

    public function reservasComoCliente(): HasMany
    {
        return $this->hasMany(Reserva::class, 'cliente_id');
    }

    public function bookingsAsClient(): HasMany
    {
        return $this->hasMany(Booking::class, 'client_id');
    }

    public function bookingsAsModel(): HasMany
    {
        return $this->hasMany(Booking::class, 'model_id');
    }

    public function videoSessionsAsClient(): HasMany
    {
        return $this->hasMany(VideoSession::class, 'client_id');
    }

    public function videoSessionsAsModel(): HasMany
    {
        return $this->hasMany(VideoSession::class, 'model_id');
    }

    public function historiales(): HasMany
    {
        return $this->hasMany(Historial::class, 'usuario_id');
    }

    public function isModelo(): bool
    {
        return $this->rol?->slug === 'modelo';
    }

    public function isCliente(): bool
    {
        return $this->rol?->slug === 'cliente';
    }

    public function isAdmin(): bool
    {
        return $this->rol?->slug === 'admin';
    }
}
