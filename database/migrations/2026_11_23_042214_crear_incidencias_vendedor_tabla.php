<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('incidencias_vendedor', function (Blueprint $table) {
            $table->bigIncrements('id_incidencia_vendedor');

            $table->unsignedBigInteger('id_vendedor');
            $table->unsignedBigInteger('id_pedido_vendedor');

            $table->unsignedTinyInteger('numero_incidente_total');
            $table->unsignedTinyInteger('ciclo');
            $table->unsignedTinyInteger('numero_incidente_ciclo');

            $table->timestamp('fecha_incidente');

            $table->timestamp('created_at')->nullable();

            // Una solicitud vencida solamente puede generar
            // una incidencia, aunque el proceso se ejecute varias veces.
            $table->unique(
                'id_pedido_vendedor',
                'incidencias_vendedor_pedido_unico'
            );

            // Evita duplicar la numeración de incidencias de un vendedor.
            $table->unique(
                ['id_vendedor', 'numero_incidente_total'],
                'incidencias_vendedor_numero_total_unico'
            );

            $table->foreign('id_vendedor')
                ->references('id_vendedor')
                ->on('vendedores')
                ->restrictOnDelete();

            $table->foreign('id_pedido_vendedor')
                ->references('id_pedido_vendedor')
                ->on('pedidos_vendedor')
                ->restrictOnDelete();

            $table->index(
                ['id_vendedor', 'ciclo'],
                'incidencias_vendedor_ciclo_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('incidencias_vendedor');
    }
};
