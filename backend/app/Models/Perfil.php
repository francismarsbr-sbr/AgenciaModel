<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Perfil extends Model
{
    protected $table = 'perfiles';
    protected $fillable = [
        'usuario_id',
        'categoria_id',
        'medidas',
        'color_ojos',
        'color_cabello',
        'etnia',
        'estilo',
        'idiomas',
        'portafolio_url',
    ];

    protected function casts(): array
    {
        return [
            'idiomas' => 'array',
        ];
    }

    public function usuario(): BelongsTo
    {
        return $this->belongsTo(User::class, 'usuario_id');
    }

    public function categoria(): BelongsTo
    {
        return $this->belongsTo(Categoria::class, 'categoria_id');
    }

    public function portafolioItems(): HasMany
    {
        return $this->hasMany(PortafolioItem::class, 'perfil_id')->orderBy('orden');
    }
}
