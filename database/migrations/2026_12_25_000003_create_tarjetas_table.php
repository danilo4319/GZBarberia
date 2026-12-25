<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('tarjetas', function (Blueprint $table) {
            $table->id();
            $table->foreignId('cliente_id')->constrained('clientes')->cascadeOnDelete();
            $table->unsignedSmallInteger('anio');
            $table->unsignedSmallInteger('ciclo')->default(1);
            $table->string('codigo_qr', 36)->unique('tarjetas_codigo_qr_unique');
            $table->unsignedTinyInteger('cortes_pagados')->default(0);
            $table->unsignedTinyInteger('meta_cortes')->default(15);
            $table->string('estado', 20)->default('activa'); // activa | lista_canje | canjeada
            $table->timestamp('fecha_canje')->nullable();
            $table->foreignId('canjeada_por')->nullable()->constrained('users')->noActionOnDelete();
            $table->timestamps();

            $table->unique(['cliente_id', 'anio', 'ciclo'], 'tarjetas_cliente_anio_ciclo_unique');
            $table->index(['estado', 'anio'], 'tarjetas_estado_anio_index');
        });

        // Garantiza a nivel de BD que un cliente tenga como máximo UNA tarjeta
        // abierta (activa o lista_canje) por año. Al canjearse, puede abrirse el ciclo siguiente.
        $driver = DB::getDriverName();
        if ($driver === 'sqlsrv') {
            DB::statement("CREATE UNIQUE INDEX tarjetas_una_abierta_por_anio_unique ON tarjetas (cliente_id, anio) WHERE estado <> 'canjeada'");
        } elseif (in_array($driver, ['sqlite', 'pgsql'], true)) {
            DB::statement("CREATE UNIQUE INDEX tarjetas_una_abierta_por_anio_unique ON tarjetas (cliente_id, anio) WHERE estado <> 'canjeada'");
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('tarjetas');
    }
};
