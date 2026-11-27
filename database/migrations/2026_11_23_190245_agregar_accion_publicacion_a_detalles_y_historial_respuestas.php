<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detalles_pedido', function (Blueprint $table) {
            $table->string('accion_publicacion', 20)->nullable();
        });

        Schema::table('historial_respuestas_producto', function (Blueprint $table) {
            $table->string('accion_publicacion', 20)->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('historial_respuestas_producto', function (Blueprint $table) {
            $table->dropColumn('accion_publicacion');
        });

        Schema::table('detalles_pedido', function (Blueprint $table) {
            $table->dropColumn('accion_publicacion');
        });
    }
};
