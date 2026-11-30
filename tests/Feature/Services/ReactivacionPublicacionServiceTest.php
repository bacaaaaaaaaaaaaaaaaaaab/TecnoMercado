<?php

use App\Models\Categoria;
use App\Models\Usuario;
use App\Services\NotificacionService;
use App\Services\ProductoService;
use App\Services\ReactivacionPublicacionService;
use App\Services\UsuarioService;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

test('reactiva una publicación vencida y notifica al vendedor una sola vez', function () {
    $vendedor = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $vendedor,
        'Tienda de reactivación'
    );

    $categoria = Categoria::create([
        'nombre' => fake()->unique()->word(),
        'descripcion' => 'Categoría para pruebas de reactivación',
        'activa' => true,
    ]);

    $producto = app(ProductoService::class)->crear($vendedor, [
        'id_categoria' => $categoria->id_categoria,
        'nombre' => 'Producto pausado de prueba',
        'descripcion' => 'Producto para probar la reactivación automática',
        'precio' => 150.00,
        'stock_fisico' => 10,
    ]);

    $producto->activo = false;
    $producto->pausada_hasta = now()->subDay();
    $producto->save();

    $servicio = app(ReactivacionPublicacionService::class);

    expect($servicio->reactivarPublicacionesVencidas())->toBe(1);

    $producto->refresh();

    expect($producto->activo)->toBeTrue()
        ->and($producto->pausada_hasta)->toBeNull()
        ->and(
            app(NotificacionService::class)->contarNoLeidas($vendedor)
        )->toBe(1)
        ->and(
            $vendedor->notificaciones()
                ->where('tipo', 'publicacion_reactivada')
                ->count()
        )->toBe(1);

    expect($servicio->reactivarPublicacionesVencidas())->toBe(0)
        ->and(
            $vendedor->notificaciones()
                ->where('tipo', 'publicacion_reactivada')
                ->count()
        )->toBe(1);
});
