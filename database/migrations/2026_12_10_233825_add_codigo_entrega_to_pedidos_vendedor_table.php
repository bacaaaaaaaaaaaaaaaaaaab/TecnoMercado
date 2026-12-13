<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pedidos_vendedor', function (Blueprint $table) {
            $table->text('codigo_entrega')->nullable();

            $table->timestamp('fecha_entrega')->nullable();

            $table->unsignedBigInteger('id_usuario_confirma_entrega')->nullable();

            $table->foreign('id_usuario_confirma_entrega')
                ->references('id_usuario')
                ->on('usuarios')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pedidos_vendedor', function (Blueprint $table) {
            $table->dropForeign(['id_usuario_confirma_entrega']);

            $table->dropColumn([
                'codigo_entrega',
                'fecha_entrega',
                'id_usuario_confirma_entrega',
            ]);
        });
    }
};
