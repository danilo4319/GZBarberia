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
        Schema::create('clientes', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->nullable()->constrained('users')->noActionOnDelete();
            $table->string('nombre', 120);
            $table->string('telefono', 20)->unique('clientes_telefono_unique');
            $table->string('telefono_display', 30)->nullable();
            $table->boolean('activo')->default(true);
            $table->timestamps();
        });

        // Índice único filtrado para garantizar relación 1 a 1 con users
        // permitiendo múltiples NULL en SQL Server, SQLite y PostgreSQL.
        $driver = DB::getDriverName();
        if ($driver === 'sqlsrv') {
            DB::statement('CREATE UNIQUE INDEX clientes_user_id_unique ON clientes (user_id) WHERE user_id IS NOT NULL');
        } elseif (in_array($driver, ['sqlite', 'pgsql'], true)) {
            DB::statement('CREATE UNIQUE INDEX clientes_user_id_unique ON clientes (user_id) WHERE user_id IS NOT NULL');
        } else {
            Schema::table('clientes', function (Blueprint $table) {
                $table->unique('user_id', 'clientes_user_id_unique');
            });
        }
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('clientes');
    }
};
