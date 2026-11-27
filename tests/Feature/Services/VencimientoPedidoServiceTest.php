<?php

use App\Models\Carrito;
use App\Models\Categoria;
use App\Models\HistorialRespuestaProducto;
use App\Models\Inventario;
use App\Models\ItemCarrito;
use App\Models\Notificacion;
use App\Models\Pedido;
use App\Models\PedidoVendedor;
use App\Models\Producto;
use App\Models\Usuario;
use App\Models\Vendedor;
use App\Services\PedidoService;
use App\Services\ProductoService;
use App\Services\UsuarioService;
use App\Services\VencimientoPedidoService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

function crearEscenarioVencimientoTest(int $stock = 100): array
{
    $comprador = Usuario::factory()->create();

    app(UsuarioService::class)->asignarRol(
        $comprador,
        'comprador'
    );

    $carrito = Carrito::create([
        'id_usuario' => $comprador->id_usuario,
        'estado' => 'activo',
    ]);

    $vendedor = Usuario::factory()->create();

    app(UsuarioService::class)->asignarRol(
        $vendedor,
        'comprador'
    );

    app(UsuarioService::class)->convertirEnVendedor(
        $vendedor,
        'Tienda de vencimientos de prueba'
    );

    $categoria = Categoria::create([
        'nombre' => fake()->unique()->word(),
        'descripcion' => 'Categoría para pruebas de vencimiento',
        'activa' => true,
    ]);

    $producto = app(ProductoService::class)->crear($vendedor, [
        'id_categoria' => $categoria->id_categoria,
        'nombre' => 'Producto para pruebas de vencimiento',
        'descripcion' => 'Producto utilizado para probar solicitudes vencidas',
        'precio' => 100,
        'stock_fisico' => $stock,
    ]);

    return compact(
        'comprador',
        'vendedor',
        'carrito',
        'producto'
    );
}

function crearSolicitudVencimientoTest(
    Usuario $comprador,
    Producto $producto,
    int $cantidad = 1
): PedidoVendedor {
    $carrito = $comprador->carritos()
        ->where('estado', 'activo')
        ->firstOrFail();

    ItemCarrito::create([
        'id_carrito' => $carrito->id_carrito,
        'id_producto' => $producto->id_producto,
        'cantidad' => $cantidad,
    ]);

    $pedido = app(PedidoService::class)
        ->generarDesdeCarrito($comprador);

    $solicitud = $pedido->pedidosVendedor->firstOrFail();

    $solicitud->fecha_limite_respuesta = now()->subMinute();
    $solicitud->save();

    return $solicitud;
}

test('una solicitud vencida se rechaza libera su reserva y no genera duplicados', function () {
    $escenario = crearEscenarioVencimientoTest(10);

    $solicitud = crearSolicitudVencimientoTest(
        $escenario['comprador'],
        $escenario['producto'],
        2
    );

    $servicio = app(VencimientoPedidoService::class);

    expect($servicio->procesarSolicitudesVencidas())->toBe(1);

    $inventario = Inventario::where(
        'id_producto',
        $escenario['producto']->id_producto
    )->firstOrFail();

    $solicitudActualizada = $solicitud->fresh();
    $detalle = $solicitudActualizada->detalles()->firstOrFail();

    expect($inventario->stock_fisico)->toBe(10)
        ->and($inventario->stock_reservado)->toBe(0)
        ->and($solicitudActualizada->estado)->toBe('rechazado')
        ->and($detalle->estado_respuesta)->toBe('rechazado')
        ->and($detalle->disponibilidad_producto)->toBeFalse()
        ->and(HistorialRespuestaProducto::count())->toBe(1)
        ->and(DB::table('incidencias_vendedor')->count())->toBe(1)
        ->and(Notificacion::where(
            'id_usuario',
            $escenario['comprador']->id_usuario
        )->count())->toBe(2);

    expect($servicio->procesarSolicitudesVencidas())->toBe(0)
        ->and(HistorialRespuestaProducto::count())->toBe(1)
        ->and(DB::table('incidencias_vendedor')->count())->toBe(1)
        ->and(Notificacion::count())->toBe(3);
});

test('se aplican correctamente los tres ciclos de sanciones al acumular 27 vencimientos', function () {
    $escenario = crearEscenarioVencimientoTest(100);

    $solicitudes = [];

    // Crear todas las solicitudes antes de procesar las sanciones.
    for ($i = 1; $i <= 27; $i++) {
        $solicitudes[] = crearSolicitudVencimientoTest(
            $escenario['comprador'],
            $escenario['producto']
        );
    }

    $servicio = app(VencimientoPedidoService::class);

    expect($servicio->procesarSolicitudesVencidas())->toBe(27);

    $vendedor = Vendedor::where(
        'id_usuario',
        $escenario['vendedor']->id_usuario
    )->firstOrFail();

    $inventario = Inventario::where(
        'id_producto',
        $escenario['producto']->id_producto
    )->firstOrFail();

    $incidencias = DB::table('incidencias_vendedor')
        ->where('id_vendedor', $vendedor->id_vendedor)
        ->orderBy('numero_incidente_total')
        ->get();

    $sanciones = DB::table('sanciones_vendedor')
        ->where('id_vendedor', $vendedor->id_vendedor)
        ->get();

    $notificacionesComprador = Notificacion::where(
        'id_usuario',
        $escenario['comprador']->id_usuario
    )->count();

    $notificacionesVendedor = Notificacion::where(
        'id_usuario',
        $escenario['vendedor']->id_usuario
    )->get();

    $usuarioVendedor = $escenario['vendedor']->fresh();

    expect($incidencias)->toHaveCount(27)
        ->and($incidencias->pluck('numero_incidente_total')->all())
        ->toBe(range(1, 27))
        ->and($incidencias->where('ciclo', 1))->toHaveCount(9)
        ->and($incidencias->where('ciclo', 2))->toHaveCount(9)
        ->and($incidencias->where('ciclo', 3))->toHaveCount(9);

    expect($sanciones->where('tipo', 'amonestacion_primera'))->toHaveCount(3)
        ->and($sanciones->where('tipo', 'amonestacion_segunda'))->toHaveCount(3)
        ->and($sanciones->where('tipo', 'amonestacion_tercera'))->toHaveCount(3)
        ->and($sanciones->where('tipo', 'suspension_15_dias'))->toHaveCount(2)
        ->and($sanciones->where('tipo', 'inhabilitacion_permanente'))->toHaveCount(1)
        ->and($sanciones)->toHaveCount(12);

    expect($notificacionesComprador)->toBe(54)
        ->and($notificacionesVendedor)->toHaveCount(39)
        ->and($notificacionesVendedor->where('tipo', 'amonestacion_primera'))->toHaveCount(3)
        ->and($notificacionesVendedor->where('tipo', 'amonestacion_segunda'))->toHaveCount(3)
        ->and($notificacionesVendedor->where('tipo', 'amonestacion_tercera'))->toHaveCount(3)
        ->and($notificacionesVendedor->where('tipo', 'suspension_vendedor_15_dias'))->toHaveCount(2)
        ->and($notificacionesVendedor->where('tipo', 'inhabilitacion_permanente_vendedor'))->toHaveCount(1);

    expect($inventario->stock_fisico)->toBe(100)
        ->and($inventario->stock_reservado)->toBe(0)
        ->and(HistorialRespuestaProducto::count())->toBe(27)
        ->and($vendedor->fresh()->inhabilitado_permanentemente)->toBeTrue()
        ->and($usuarioVendedor->activo)->toBeTrue()
        ->and($usuarioVendedor->roles()->where('nombre', 'vendedor')->exists())->toBeFalse()
        ->and($usuarioVendedor->roles()->where('nombre', 'comprador')->exists())->toBeTrue();

    // El procesamiento posterior no debe repetir incidencias ni sanciones.
    expect($servicio->procesarSolicitudesVencidas())->toBe(0)
        ->and(DB::table('incidencias_vendedor')->count())->toBe(27)
        ->and(DB::table('sanciones_vendedor')->count())->toBe(12)
        ->and(Notificacion::count())->toBe(93);
});