<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

#[Fillable([
    'cliente_id',
    'anio',
    'ciclo',
    'codigo_qr',
    'cortes_pagados',
    'meta_cortes',
    'estado',
    'fecha_canje',
    'canjeada_por',
])]
class Tarjeta extends Model
{
    use HasFactory;

    protected $table = 'tarjetas';

    public const META_CORTES_PAGADOS = 15;
    public const TOTAL_CASILLAS = 16;

    public const ESTADO_ACTIVA = 'activa';
    public const ESTADO_LISTA_CANJE = 'lista_canje';
    public const ESTADO_CANJEADA = 'canjeada';

    protected function casts(): array
    {
        return [
            'anio' => 'integer',
            'ciclo' => 'integer',
            'cortes_pagados' => 'integer',
            'meta_cortes' => 'integer',
            'fecha_canje' => 'datetime',
        ];
    }

    protected static function booted(): void
    {
        static::creating(function (Tarjeta $tarjeta): void {
            if (empty($tarjeta->codigo_qr)) {
                $tarjeta->codigo_qr = (string) Str::uuid();
            }
        });
    }

    public function cliente(): BelongsTo
    {
        return $this->belongsTo(Cliente::class);
    }

    public function canjeador(): BelongsTo
    {
        return $this->belongsTo(User::class, 'canjeada_por');
    }

    public function historialCortes(): HasMany
    {
        return $this->hasMany(HistorialCorte::class)->orderBy('numero_casilla');
    }

    public function estaActiva(): bool
    {
        return $this->estado === self::ESTADO_ACTIVA;
    }

    public function estaListaParaCanje(): bool
    {
        return $this->estado === self::ESTADO_LISTA_CANJE;
    }

    public function estaCanjeada(): bool
    {
        return $this->estado === self::ESTADO_CANJEADA;
    }

    public function yaTieneCortePagadoHoy(): bool
    {
        $hoy = Carbon::now('America/El_Salvador')->toDateString();

        return $this->historialCortes()
            ->where('tipo', HistorialCorte::TIPO_PAGADO)
            ->whereDate('fecha_corte', $hoy)
            ->exists();
    }

    public function porcentajeProgreso(): int
    {
        $meta = max(1, (int) $this->meta_cortes);
        return min(100, (int) round(($this->cortes_pagados / $meta) * 100));
    }

    public function cortesRestantes(): int
    {
        return max(0, $this->meta_cortes - $this->cortes_pagados);
    }

    public function etiquetaEstado(): string
    {
        return match ($this->estado) {
            self::ESTADO_LISTA_CANJE => 'Lista para canje',
            self::ESTADO_CANJEADA => 'Canjeada',
            default => 'Activa',
        };
    }

    /**
     * Retorna un mapa indexado por numero_casilla (1..16) para pintar la cuadrícula 4x4.
     *
     * @return array<int, HistorialCorte>
     */
    public function casillasPorNumero(): array
    {
        $cortes = $this->relationLoaded('historialCortes')
            ? $this->historialCortes
            : $this->historialCortes()->get();

        $mapa = [];
        foreach ($cortes as $corte) {
            $mapa[(int) $corte->numero_casilla] = $corte;
        }

        return $mapa;
    }
}
