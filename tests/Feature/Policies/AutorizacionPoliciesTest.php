<?php

use App\Models\Categoria;
use App\Models\Pedido;
use App\Models\PedidoVendedor;
use App\Models\Producto;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\Vendedor;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Gate;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->crearUsuario = function (array $roles = []): Usuario {
        $usuario = Usuario::factory()->create([
            'activo' => true,
        ]);

        $idsRoles = [];

        foreach ($roles as $nombre) {
            $rol = Rol::firstOrCreate(
                ['nombre' => $nombre],
                ['descripcion' => 'Rol '.$nombre]
            );

            $idsRoles[] = $rol->id_rol;
        }

        if ($idsRoles !== []) {
            $usuario->roles()->sync($idsRoles);
        }

        return $usuario;
    };

    $this->crearVendedor = function (
        Usuario $usuario,
        array $atributos = []
    ): Vendedor {
        return Vendedor::create(array_merge([
            'id_usuario' => $usuario->id_usuario,
            'nombre_comercial' => 'Tienda de prueba',
            'estado' => 'activo',
            'inhabilitado_permanentemente' => false,
        ], $atributos));
    };

    $this->crearCategoria = function (): Categoria {
        return Categoria::create([
            'nombre' => 'Categoria '.fake()->unique()->numerify('#######'),
            'activa' => true,
        ]);
    };

    $this->crearProducto = function (Vendedor $vendedor): Producto {
        $categoria = ($this->crearCategoria)();

        return Producto::create([
            'id_vendedor' => $vendedor->id_vendedor,
            'id_categoria' => $categoria->id_categoria,
            'nombre' => 'Producto de prueba',
            'descripcion' => 'Descripcion de prueba',
            'precio' => 100.00,
            'activo' => true,
        ]);
    };

    $this->crearPedido = function (Usuario $comprador): Pedido {
        return Pedido::create([
            'id_comprador' => $comprador->id_usuario,
            'fecha_solicitud' => now(),
            'total_referencia' => 100.00,
            'estado_general' => 'pendiente',
        ]);
    };

    $this->crearSolicitud = function (
        Pedido $pedido,
        Vendedor $vendedor
    ): PedidoVendedor {
        return PedidoVendedor::create([
            'id_pedido' => $pedido->id_pedido,
            'id_vendedor' => $vendedor->id_vendedor,
            'subtotal_referencia' => 100.00,
            'estado' => 'pendiente',
        ]);
    };
});

test('un comprador puede crear pedidos y consultar solamente los propios', function () {
    $comprador = ($this->crearUsuario)(['comprador']);
    $otroComprador = ($this->crearUsuario)(['comprador']);

    $pedidoPropio = ($this->crearPedido)($comprador);
    $pedidoAjeno = ($this->crearPedido)($otroComprador);

    $gate = Gate::forUser($comprador);

    expect($gate->allows('create', Pedido::class))->toBeTrue()
        ->and($gate->allows('viewAny', Pedido::class))->toBeTrue()
        ->and($gate->allows('view', $pedidoPropio))->toBeTrue()
        ->and($gate->denies('view', $pedidoAjeno))->toBeTrue();
});

test('un vendedor conserva sus permisos de comprador', function () {
    $vendedorUsuario = ($this->crearUsuario)([
        'comprador',
        'vendedor',
    ]);

    $pedidoPropio = ($this->crearPedido)($vendedorUsuario);

    $gate = Gate::forUser($vendedorUsuario);

    expect($gate->allows('create', Pedido::class))->toBeTrue()
        ->and($gate->allows('view', $pedidoPropio))->toBeTrue();
});

test('un vendedor puede gestionar sus productos y solicitudes propias', function () {
    $usuario = ($this->crearUsuario)([
        'comprador',
        'vendedor',
    ]);

    $otroUsuario = ($this->crearUsuario)([
        'comprador',
        'vendedor',
    ]);

    $vendedor = ($this->crearVendedor)($usuario);
    $otroVendedor = ($this->crearVendedor)($otroUsuario);

    $productoPropio = ($this->crearProducto)($vendedor);
    $productoAjeno = ($this->crearProducto)($otroVendedor);

    $pedidoPropio = ($this->crearPedido)($usuario);
    $pedidoAjeno = ($this->crearPedido)($otroUsuario);

    $solicitudPropia = ($this->crearSolicitud)($pedidoPropio, $vendedor);
    $solicitudAjena = ($this->crearSolicitud)($pedidoAjeno, $otroVendedor);

    $gate = Gate::forUser($usuario);

    expect($gate->allows('create', Producto::class))->toBeTrue()
        ->and($gate->allows('view', $productoPropio))->toBeTrue()
        ->and($gate->allows('update', $productoPropio))->toBeTrue()
        ->and($gate->allows('delete', $productoPropio))->toBeTrue()
        ->and($gate->denies('update', $productoAjeno))->toBeTrue()
        ->and($gate->denies('delete', $productoAjeno))->toBeTrue()
        ->and($gate->allows('viewAny', PedidoVendedor::class))->toBeTrue()
        ->and($gate->allows('view', $solicitudPropia))->toBeTrue()
        ->and($gate->allows('update', $solicitudPropia))->toBeTrue()
        ->and($gate->denies('update', $solicitudAjena))->toBeTrue();
});

test('un vendedor suspendido no puede realizar operaciones comerciales', function () {
    $usuario = ($this->crearUsuario)(['comprador', 'vendedor']);

    $vendedor = ($this->crearVendedor)($usuario, [
        'suspendido_hasta' => now()->addDays(15),
    ]);

    $producto = ($this->crearProducto)($vendedor);
    $pedido = ($this->crearPedido)($usuario);
    $solicitud = ($this->crearSolicitud)($pedido, $vendedor);

    $gate = Gate::forUser($usuario);

    expect($gate->denies('create', Producto::class))->toBeTrue()
        ->and($gate->denies('update', $producto))->toBeTrue()
        ->and($gate->denies('delete', $producto))->toBeTrue()
        ->and($gate->denies('update', $solicitud))->toBeTrue();
});

test('un perfil vendedor inactivo no puede realizar operaciones comerciales', function () {
    $usuario = ($this->crearUsuario)(['comprador', 'vendedor']);

    $vendedor = ($this->crearVendedor)($usuario, [
        'estado' => 'inactivo',
    ]);

    $producto = ($this->crearProducto)($vendedor);

    $gate = Gate::forUser($usuario);

    expect($gate->denies('create', Producto::class))->toBeTrue()
        ->and($gate->denies('update', $producto))->toBeTrue();
});

test('un vendedor inhabilitado permanentemente no puede operar', function () {
    $usuario = ($this->crearUsuario)(['comprador', 'vendedor']);

    $vendedor = ($this->crearVendedor)($usuario, [
        'inhabilitado_permanentemente' => true,
    ]);

    $producto = ($this->crearProducto)($vendedor);

    $gate = Gate::forUser($usuario);

    expect($gate->denies('create', Producto::class))->toBeTrue()
        ->and($gate->denies('update', $producto))->toBeTrue();
});

test('un administrador puede consultar recursos sin obtener permisos de modificacion', function () {
    $administrador = ($this->crearUsuario)(['administrador']);
    $comprador = ($this->crearUsuario)(['comprador']);
    $vendedorUsuario = ($this->crearUsuario)(['comprador', 'vendedor']);

    $vendedor = ($this->crearVendedor)($vendedorUsuario);
    $producto = ($this->crearProducto)($vendedor);

    $producto->update(['activo' => false]);

    $pedido = ($this->crearPedido)($comprador);
    $solicitud = ($this->crearSolicitud)($pedido, $vendedor);

    $gate = Gate::forUser($administrador);

    expect($gate->allows('viewAny', Pedido::class))->toBeTrue()
        ->and($gate->allows('view', $pedido))->toBeTrue()
        ->and($gate->allows('viewAny', PedidoVendedor::class))->toBeTrue()
        ->and($gate->allows('view', $solicitud))->toBeTrue()
        ->and($gate->allows('view', $producto->fresh()))->toBeTrue()
        ->and($gate->denies('update', $producto->fresh()))->toBeTrue()
        ->and($gate->denies('delete', $producto->fresh()))->toBeTrue()
        ->and($gate->denies('update', $solicitud))->toBeTrue();
});

test('una cuenta inactiva no puede utilizar las policies', function () {
    $usuario = ($this->crearUsuario)(['comprador']);
    $usuario->update(['activo' => false]);

    $pedido = ($this->crearPedido)($usuario);

    $gate = Gate::forUser($usuario->fresh());

    expect($gate->denies('viewAny', Pedido::class))->toBeTrue()
        ->and($gate->denies('create', Pedido::class))->toBeTrue()
        ->and($gate->denies('view', $pedido))->toBeTrue();
});

test('una cuenta eliminada no puede utilizar las policies', function () {
    $usuario = ($this->crearUsuario)(['comprador']);

    $usuario->forceFill([
        'eliminado_en' => now(),
    ])->save();

    $pedido = ($this->crearPedido)($usuario);

    $gate = Gate::forUser($usuario->fresh());

    expect($gate->denies('viewAny', Pedido::class))->toBeTrue()
        ->and($gate->denies('create', Pedido::class))->toBeTrue()
        ->and($gate->denies('view', $pedido))->toBeTrue();
});

test('un vendedor suspendido no puede actualizar solicitudes propias', function () {
    $usuario = ($this->crearUsuario)(['comprador', 'vendedor']);

    $vendedor = ($this->crearVendedor)($usuario, [
        'suspendido_hasta' => now()->addDays(15),
    ]);

    $pedido = ($this->crearPedido)($usuario);
    $solicitud = ($this->crearSolicitud)($pedido, $vendedor);

    expect(
        Gate::forUser($usuario)->denies('update', $solicitud)
    )->toBeTrue();
});

test('un vendedor inhabilitado permanentemente no puede actualizar solicitudes propias', function () {
    $usuario = ($this->crearUsuario)(['comprador', 'vendedor']);

    $vendedor = ($this->crearVendedor)($usuario, [
        'inhabilitado_permanentemente' => true,
    ]);

    $pedido = ($this->crearPedido)($usuario);
    $solicitud = ($this->crearSolicitud)($pedido, $vendedor);

    expect(
        Gate::forUser($usuario)->denies('update', $solicitud)
    )->toBeTrue();
});
