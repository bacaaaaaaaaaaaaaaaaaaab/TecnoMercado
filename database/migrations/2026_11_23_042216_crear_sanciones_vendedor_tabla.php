<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendedores', function (Blueprint $table) {
            $table->timestamp('suspendido_hasta')
                ->nullable();

            $table->boolean('inhabilitado_permanentemente')
                ->default(false);
        });

        Schema::create('sanciones_vendedor', function (Blueprint $table) {
            $table->bigIncrements('id_sancion_vendedor');

            $table->unsignedBigInteger('id_vendedor');

            $table->unsignedTinyInteger('ciclo');
            $table->unsignedTinyInteger('incidente_umbral');

            $table->string('tipo', 40);

            $table->timestamp('fecha_inicio')->nullable();
            $table->timestamp('fecha_fin')->nullable();

            $table->timestamp('aplicada_en');
            $table->timestamp('cumplida_en')->nullable();

            $table->timestamps();

            // Permite registrar dos acciones diferentes en el mismo
            // umbral, como una amonestación y una suspensión.
            $table->unique(
                [
                    'id_vendedor',
                    'ciclo',
                    'incidente_umbral',
                    'tipo',
                ],
                'sanciones_vendedor_evento_unico'
            );

            $table->foreign('id_vendedor')
                ->references('id_vendedor')
                ->on('vendedores')
                ->restrictOnDelete();

            $table->index(
                ['id_vendedor', 'ciclo'],
                'sanciones_vendedor_ciclo_index'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('sanciones_vendedor');

        Schema::table('vendedores', function (Blueprint $table) {
            $table->dropColumn([
                'suspendido_hasta',
                'inhabilitado_permanentemente',
            ]);
        });
    }
};
