<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos_vendedor', function (Blueprint $table) {
            $table->timestamp('fecha_limite_respuesta')
                ->nullable();

            $table->index(
                ['estado', 'fecha_limite_respuesta'],
                'pedidos_vendedor_estado_limite_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('pedidos_vendedor', function (Blueprint $table) {
            $table->dropIndex('pedidos_vendedor_estado_limite_index');

            $table->dropColumn('fecha_limite_respuesta');
        });
    }
};
