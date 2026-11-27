<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->timestamp('pausada_hasta')
                ->nullable();

            $table->index(
                'pausada_hasta',
                'productos_pausada_hasta_index'
            );
        });
    }

    public function down(): void
    {
        Schema::table('productos', function (Blueprint $table) {
            $table->dropIndex('productos_pausada_hasta_index');

            $table->dropColumn('pausada_hasta');
        });
    }
};
