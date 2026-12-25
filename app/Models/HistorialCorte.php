<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

#[Fillable([
    'tarjeta_id',
    'cliente_id',
    'registrado_por',
    'numero_casilla',
    'tipo',
    'fecha_corte',
    'notas',
])]
class HistorialCorte extends Model
{
    use HasFactory;

    protected $table = 'historial_cortes';

    public const TIPO_PAGADO = 'pagado';
    public const TIPO_GRATIS = 'gratis';

    protected function casts(): array
    {
        return [
            'numero_casilla' => 'integer',
            'fecha_corte' => 'date',
        ];
    }

    public function tarjeta(): BelongsTo
    {
        return $this->belongsTo(Tarjeta::class);
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function barbero(): BelongsTo
    {
        return $this->belongsTo(User::class, 'registrado_por');
    }

    public function esGratis(): bool
    {
        return $this->tipo === self::TIPO_GRATIS;
    }
}
