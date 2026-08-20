<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Support\Facades\Storage;

class PortafolioItem extends Model
{
    protected $table = 'portafolio_items';

    protected $fillable = [
        'perfil_id',
        'tipo',
        'titulo',
        'descripcion',
        'archivo_path',
        'mime_type',
        'orden',
        'activo',
    ];

    protected $appends = ['url'];

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function perfil(): BelongsTo
    {
        return $this->belongsTo(Perfil::class, 'perfil_id');
    }

    public function getUrlAttribute(): string
    {
        return url(Storage::disk('public')->url($this->archivo_path));
    }
}
