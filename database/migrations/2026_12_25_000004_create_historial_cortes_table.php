<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('historial_cortes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('tarjeta_id')->constrained('tarjetas')->cascadeOnDelete();
            // noActionOnDelete en cliente_id evita ciclos/múltiples rutas de cascada en SQL Server (Error 1785).
            $table->foreignId('cliente_id')->constrained('clientes')->noActionOnDelete();
            $table->foreignId('registrado_por')->constrained('users')->noActionOnDelete();
            $table->unsignedTinyInteger('numero_casilla'); // 1..15 pagado, 16 gratis
            $table->string('tipo', 15); // pagado | gratis
            $table->date('fecha_corte'); // Fecha calendario en zona horaria America/El_Salvador
            $table->string('notas', 255)->nullable();
            $table->timestamps();

            // Control antifraude en BD: máximo 1 corte pagado (y 1 gratis) por tarjeta por día.
            $table->unique(['tarjeta_id', 'fecha_corte', 'tipo'], 'historial_tarjeta_fecha_tipo_unique');
            // Evita duplicar la misma casilla en una tarjeta.
            $table->unique(['tarjeta_id', 'numero_casilla'], 'historial_tarjeta_casilla_unique');
            // Acelera verificación antifraude por cliente/día entre ciclos y reportes recientes.
            $table->index(['cliente_id', 'fecha_corte', 'tipo'], 'historial_cliente_fecha_tipo_index');
            $table->index('fecha_corte', 'historial_fecha_corte_index');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('historial_cortes');
    }
};
