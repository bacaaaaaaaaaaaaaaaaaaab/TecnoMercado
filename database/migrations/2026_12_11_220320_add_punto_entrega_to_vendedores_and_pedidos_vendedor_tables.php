<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('vendedores', function (Blueprint $table) {
            $table->text('punto_entrega')->nullable();
        });

        Schema::table('pedidos_vendedor', function (Blueprint $table) {
            $table->text('punto_entrega')->nullable();
        });
    }

    public function down(): void
    {
        Schema::table('pedidos_vendedor', function (Blueprint $table) {
            $table->dropColumn('punto_entrega');
        });

        Schema::table('vendedores', function (Blueprint $table) {
            $table->dropColumn('punto_entrega');
        });
    }
};