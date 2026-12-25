<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

#[Fillable(['user_id', 'nombre', 'telefono', 'telefono_display', 'activo'])]
class Cliente extends Model
{
    use HasFactory;

    protected $table = 'clientes';

    protected function casts(): array
    {
        return [
            'activo' => 'boolean',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function tarjetas(): HasMany
    {
        return $this->hasMany(Tarjeta::class)->orderByDesc('anio')->orderByDesc('ciclo');
    }

    public function historialCortes(): HasMany
    {
        return $this->hasMany(HistorialCorte::class)->orderByDesc('fecha_corte')->orderByDesc('id');
    }

    /**
     * Normaliza un teléfono/WhatsApp de El Salvador a dígitos puros (503XXXXXXXX).
     */
    public static function normalizarTelefono(string $raw): string
    {
        $digits = preg_replace('/\D+/', '', $raw) ?? '';

        if (strlen($digits) === 8) {
            return '503' . $digits;
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '503')) {
            return $digits;
        }

        return $digits;
    }

    /**
     * Da formato legible para mostrar en tarjeta: (503) 6312-5586.
     */
    public static function formatearTelefono(string $normalizado): string
    {
        if (strlen($normalizado) === 11 && str_starts_with($normalizado, '503')) {
            $local = substr($normalizado, 3);
            return '(503) ' . substr($local, 0, 4) . '-' . substr($local, 4, 4);
        }

        if (strlen($normalizado) === 8) {
            return '(503) ' . substr($normalizado, 0, 4) . '-' . substr($normalizado, 4, 4);
        }

        return $normalizado;
    }

    public function getTelefonoLegibleAttribute(): string
    {
        return $this->telefono_display ?: self::formatearTelefono($this->telefono);
    }

    /**
     * Obtiene la tarjeta abierta (activa o lista_canje) del año actual en El Salvador,
     * o crea un nuevo ciclo si no existe ninguna abierta para ese año.
     */
    public function obtenerOCrearTarjetaActiva(?int $anio = null): Tarjeta
    {
        $anio = $anio ?? Carbon::now('America/El_Salvador')->year;

        $abierta = $this->tarjetas()
            ->where('anio', $anio)
            ->where('estado', '!=', Tarjeta::ESTADO_CANJEADA)
            ->orderByDesc('ciclo')
            ->first();

        if ($abierta) {
            return $abierta;
        }

        $ultimoCiclo = (int) ($this->tarjetas()->where('anio', $anio)->max('ciclo') ?? 0);

        return $this->tarjetas()->create([
            'anio' => $anio,
            'ciclo' => $ultimoCiclo + 1,
            'codigo_qr' => (string) Str::uuid(),
            'cortes_pagados' => 0,
            'meta_cortes' => Tarjeta::META_CORTES_PAGADOS,
            'estado' => Tarjeta::ESTADO_ACTIVA,
        ]);
    }

    public function tieneCortePagadoHoy(): bool
    {
        $hoy = Carbon::now('America/El_Salvador')->toDateString();

        return $this->historialCortes()
            ->where('tipo', HistorialCorte::TIPO_PAGADO)
            ->whereDate('fecha_corte', $hoy)
            ->exists();
    }
}
