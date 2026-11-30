# ESTADO DEL CODIGO - PUNTOS 9 Y 10
Fecha: 2026-11-28 16:05:38
Proyecto: C:\Proyectos\TecnoMercadoLaravel

# 1. ESTADO DE GIT
## Rama
main
## Ultimo commit
892e66f docs: documenta cierre de etapa 7
## Estado
 M app/Services/CarritoService.php  M app/Services/InventarioService.php  M app/Services/ProductoService.php  M app/Services/RespuestaVendedorService.php  M tests/Feature/Services/PedidoServiceTest.php ?? REPORTE_REVISION_PUNTOS_9_10_20261128_155452.txt ?? Reporte_Etapa_8_Autenticacion_Autorizacion.md ?? app/Services/CarritoService.php.backup_bloqueos_20261128_101132 ?? app/Services/CarritoService.php.backup_concurrencia_20261128_100000 ?? contexto_tecnomercado.txt ?? tests/Feature/Auth/InicioSesionTest.php ?? tests/Feature/Integracion/ ?? tests/Feature/Policies/
## Diferencias de archivos modificados
diff --git a/app/Services/CarritoService.php b/app/Services/CarritoService.php
index 06c198d..8ff6900 100644
--- a/app/Services/CarritoService.php
+++ b/app/Services/CarritoService.php
@@ -95,7 +95,7 @@ public function agregar(
             }
 
             return $item->load('producto');
-        });
+        },3);
     }
 
     /**
@@ -144,7 +144,7 @@ public function actualizarCantidad(
             $item->save();
 
             return $item->load('producto');
-        });
+        }, 3);
     }
 
     /**
@@ -177,7 +177,7 @@ public function quitar(
             $item->delete();
 
             return true;
-        });
+        },3 );
     }
 
     /**
@@ -193,7 +193,7 @@ public function vaciar(Usuario $usuario): int
             $carrito = $this->obtenerCarritoBloqueado($usuario);
 
             return $carrito->items()->delete();
-        });
+        }, 3);
     }
 
     /**
diff --git a/app/Services/InventarioService.php b/app/Services/InventarioService.php
index 8d1f291..f7460d6 100644
--- a/app/Services/InventarioService.php
+++ b/app/Services/InventarioService.php
@@ -79,7 +79,7 @@ public function actualizarStockFisico(
             $inventario->save();
 
             return $this->refrescarInventario($inventario);
-        });
+        }, 3);
     }
 
     /**
@@ -106,7 +106,7 @@ public function aumentarStock(
             $inventario->save();
 
             return $this->refrescarInventario($inventario);
-        });
+        }, 3);
     }
 
     /**
@@ -141,7 +141,7 @@ public function reducirStock(
             $inventario->save();
 
             return $this->refrescarInventario($inventario);
-        });
+        }, 3);
     }
 
     /**
diff --git a/app/Services/ProductoService.php b/app/Services/ProductoService.php
index 8b9030f..bacff01 100644
--- a/app/Services/ProductoService.php
+++ b/app/Services/ProductoService.php
@@ -88,7 +88,7 @@ public function crear(Usuario $usuario, array $datos): Producto
                 'inventario',
                 'vendedor',
             ]);
-        });
+        }, 3);
     }
 
     /**
@@ -136,7 +136,7 @@ public function actualizar(
                 'inventario',
                 'vendedor',
             ]);
-        });
+        }, 3);
     }
 
     /**
@@ -212,7 +212,7 @@ public function eliminar(
             }
 
             $producto->delete();
-        });
+        }, 3);
     }
 
     /**
diff --git a/app/Services/RespuestaVendedorService.php b/app/Services/RespuestaVendedorService.php
index e68ac7b..32bbe92 100644
--- a/app/Services/RespuestaVendedorService.php
+++ b/app/Services/RespuestaVendedorService.php
@@ -11,6 +11,7 @@
 use App\Models\Usuario;
 use Illuminate\Auth\Access\AuthorizationException;
 use Illuminate\Support\Facades\DB;
+use Illuminate\Support\Facades\Gate;
 use Illuminate\Support\Facades\Validator;
 use Illuminate\Validation\ValidationException;
 use LogicException;
@@ -133,6 +134,13 @@ public function responderProducto(
                 );
             }
 
+            // Aplicar la Policy utilizando los registros bloqueados.
+            $solicitud->setRelation('vendedor', $vendedor);
+
+            Gate::forUser($usuarioVendedor)->authorize(
+                'update',
+                $solicitud
+            );
             if (! $usuarioVendedor->activo || ! $usuario->activo) {
                 throw new AuthorizationException(
                     'La cuenta del vendedor debe estar activa.'
diff --git a/tests/Feature/Services/PedidoServiceTest.php b/tests/Feature/Services/PedidoServiceTest.php
index ddeda9d..fa5112b 100644
--- a/tests/Feature/Services/PedidoServiceTest.php
+++ b/tests/Feature/Services/PedidoServiceTest.php
@@ -576,4 +576,63 @@ function agregarProductoParaPedidoTest(
             ->and($notificacion->id_pedido_vendedor)
             ->toBe($solicitud->id_pedido_vendedor);
     }
+});
+
+test('un fallo al reservar inventario revierte todo el pedido', function () {
+    $comprador = crearCompradorParaPedidoTest();
+    $vendedor = crearVendedorParaPedidoTest();
+
+    $producto = crearProductoParaPedidoTest(
+        $vendedor,
+        150.00,
+        10
+    );
+
+    agregarProductoParaPedidoTest(
+        $comprador,
+        $producto,
+        2
+    );
+
+    $carrito = $comprador->carritos()->firstOrFail();
+    $inventario = $producto->inventario()->firstOrFail();
+
+    $pedidosAntes = Pedido::count();
+    $notificacionesCompradorAntes = $comprador->notificaciones()->count();
+    $notificacionesVendedorAntes = $vendedor->notificaciones()->count();
+
+    $fallarActualizacionInventario = true;
+
+    \Illuminate\Support\Facades\DB::connection()->beforeExecuting(
+        function (string $query) use (&$fallarActualizacionInventario): void {
+            $consulta = strtolower(ltrim($query));
+
+            if (
+                $fallarActualizacionInventario
+                && str_starts_with($consulta, 'update `inventarios`')
+            ) {
+                $fallarActualizacionInventario = false;
+
+                throw new RuntimeException(
+                    'Fallo controlado durante la reserva del inventario.'
+                );
+            }
+        }
+    );
+
+    expect(fn () => app(PedidoService::class)->generarDesdeCarrito(
+        $comprador
+    ))->toThrow(RuntimeException::class);
+
+    $inventario->refresh();
+    $carrito->refresh();
+
+    expect(Pedido::count())->toBe($pedidosAntes)
+        ->and($comprador->notificaciones()->count())
+        ->toBe($notificacionesCompradorAntes)
+        ->and($vendedor->notificaciones()->count())
+        ->toBe($notificacionesVendedorAntes)
+        ->and($inventario->stock_fisico)->toBe(10)
+        ->and($inventario->stock_reservado)->toBe(0)
+        ->and($carrito->items()->count())->toBe(1);
 });
\ No newline at end of file
## Archivos nuevos sin seguimiento
REPORTE_REVISION_PUNTOS_9_10_20261128_155452.txt
Reporte_Etapa_8_Autenticacion_Autorizacion.md
app/Services/CarritoService.php.backup_bloqueos_20261128_101132
app/Services/CarritoService.php.backup_concurrencia_20261128_100000
contexto_tecnomercado.txt
tests/Feature/Auth/InicioSesionTest.php
tests/Feature/Integracion/BloqueosMySQLTest.php
tests/Feature/Integracion/ProductoRollbackTest.php
tests/Feature/Policies/AutorizacionPoliciesTest.php

# 2. SERVICIOS DEL PUNTO 9

## ARCHIVO: app\Services\CarritoService.php
```php
<?php

namespace App\Services;

use App\Models\Carrito;
use App\Models\Inventario;
use App\Models\ItemCarrito;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use LogicException;

class CarritoService
{
    public function __construct(
        private readonly UsuarioService $usuarioService
    ) {}

    /**
     * Consultar el carrito permanente del usuario.
     *
     * Incluye sus productos, categorÃ­as, vendedores e inventarios.
     */
    public function consultar(Usuario $usuario): Carrito
    {
        $this->validarCuentaActiva($usuario);

        $carrito = $this->obtenerCarrito($usuario);

        return $carrito->load([
            'items.producto.categoria',
            'items.producto.vendedor',
            'items.producto.inventario',
        ]);
    }

    /**
     * Agregar un producto al carrito.
     *
     * Si el producto ya existe, incrementa su cantidad.
     * No modifica ni reserva el inventario.
     */
    public function agregar(
        Usuario $usuario,
        int $idProducto,
        int $cantidad
    ): ItemCarrito {
        $this->validarCuentaActiva($usuario);
        $this->validarCantidadPositiva($cantidad);

        return DB::transaction(function () use (
            $usuario,
            $idProducto,
            $cantidad
        ) {
            $carrito = $this->obtenerCarritoBloqueado($usuario);

            $producto = $this->obtenerProductoDisponible(
                $idProducto
            );

            $inventario = $this->obtenerInventarioBloqueado(
                $producto
            );

            $stockDisponible = $inventario->stock_fisico
                - $inventario->stock_reservado;

            $item = $carrito->items()
                ->where('id_producto', $producto->id_producto)
                ->lockForUpdate()
                ->first();

            $cantidadActual = $item?->cantidad ?? 0;
            $nuevaCantidad = $cantidadActual + $cantidad;

            if ($nuevaCantidad > $stockDisponible) {
                throw ValidationException::withMessages([
                    'cantidad' => 'La cantidad solicitada supera el stock disponible del producto.',
                ]);
            }

            if ($item) {
                $item->cantidad = $nuevaCantidad;
                $item->save();
            } else {
                $item = $carrito->items()->create([
                    'id_producto' => $producto->id_producto,
                    'cantidad' => $cantidad,
                ]);
            }

            return $item->load('producto');
        },3);
    }

    /**
     * Actualizar la cantidad de un producto existente en el carrito.
     *
     * La cantidad debe ser positiva y no superar el stock disponible.
     */
    public function actualizarCantidad(
        Usuario $usuario,
        int $idProducto,
        int $cantidad
    ): ItemCarrito {
        $this->validarCuentaActiva($usuario);
        $this->validarCantidadPositiva($cantidad);

        return DB::transaction(function () use (
            $usuario,
            $idProducto,
            $cantidad
        ) {
            $carrito = $this->obtenerCarritoBloqueado($usuario);

            $item = $carrito->items()
                ->where('id_producto', $idProducto)
                ->lockForUpdate()
                ->firstOrFail();

            $producto = $this->obtenerProductoDisponible(
                $idProducto
            );

            $inventario = $this->obtenerInventarioBloqueado(
                $producto
            );

            $stockDisponible = $inventario->stock_fisico
                - $inventario->stock_reservado;

            if ($cantidad > $stockDisponible) {
                throw ValidationException::withMessages([
                    'cantidad' => 'La cantidad solicitada supera el stock disponible del producto.',
                ]);
            }

            $item->cantidad = $cantidad;
            $item->save();

            return $item->load('producto');
        }, 3);
    }

    /**
     * Quitar un producto del carrito.
     *
     * Devuelve true si se eliminÃ³ el artÃ­culo.
     * Devuelve false si no existÃ­a en el carrito.
     */
    public function quitar(
        Usuario $usuario,
        int $idProducto
    ): bool {
        $this->validarCuentaActiva($usuario);

        return DB::transaction(function () use (
            $usuario,
            $idProducto
        ) {
            $carrito = $this->obtenerCarritoBloqueado($usuario);

            $item = $carrito->items()
                ->where('id_producto', $idProducto)
                ->lockForUpdate()
                ->first();

            if (! $item) {
                return false;
            }

            $item->delete();

            return true;
        },3 );
    }

    /**
     * Vaciar el carrito sin eliminar su registro permanente.
     *
     * Devuelve la cantidad de artÃ­culos eliminados.
     */
    public function vaciar(Usuario $usuario): int
    {
        $this->validarCuentaActiva($usuario);

        return DB::transaction(function () use ($usuario) {
            $carrito = $this->obtenerCarritoBloqueado($usuario);

            return $carrito->items()->delete();
        }, 3);
    }

    /**
     * Calcular el importe total de los artÃ­culos del carrito.
     *
     * Utiliza el precio actual de cada producto.
     * Devuelve una cadena decimal con dos posiciones.
     */
    public function calcularTotal(Usuario $usuario): string
    {
        $carrito = $this->consultar($usuario);

        $totalCentavos = 0;

        foreach ($carrito->items as $item) {
            $precio = number_format(
                (float) $item->producto->precio,
                2,
                '.',
                ''
            );

            $precioCentavos = (int) str_replace('.', '', $precio);

            $totalCentavos += $precioCentavos * $item->cantidad;
        }

        return intdiv($totalCentavos, 100)
            . '.'
            . str_pad(
                (string) ($totalCentavos % 100),
                2,
                '0',
                STR_PAD_LEFT
            );
    }

    /**
     * Comprobar que la cuenta del usuario estÃ© activa.
     */
    private function validarCuentaActiva(Usuario $usuario): void
    {
        if (! $this->usuarioService->estaActivo($usuario)) {
            throw new AuthorizationException(
                'La cuenta debe estar activa para administrar el carrito.'
            );
        }
    }

    /**
     * Validar que la cantidad sea un nÃºmero entero positivo.
     */
    private function validarCantidadPositiva(int $cantidad): void
    {
        Validator::make([
            'cantidad' => $cantidad,
        ], [
            'cantidad' => [
                'required',
                'integer',
                'min:1',
            ],
        ])->validate();
    }

    /**
     * Obtener el carrito permanente del usuario.
     *
     * No crea carritos automÃ¡ticamente.
     * Detecta registros duplicados para el mismo usuario.
     */
    private function obtenerCarrito(Usuario $usuario): Carrito
    {
        return $this->buscarCarrito($usuario, false);
    }

    /**
     * Obtener y bloquear el carrito durante una modificaciÃ³n.
     */
    private function obtenerCarritoBloqueado(
        Usuario $usuario
    ): Carrito {
        return $this->buscarCarrito($usuario, true);
    }

    /**
     * Buscar el Ãºnico carrito perteneciente al usuario.
     */
    private function buscarCarrito(
        Usuario $usuario,
        bool $bloquear
    ): Carrito {
        $consulta = $usuario->carritos();

        if ($bloquear) {
            $consulta->lockForUpdate();
        }

        $carritos = $consulta->get();

        if ($carritos->isEmpty()) {
            throw (new ModelNotFoundException())
                ->setModel(Carrito::class);
        }

        if ($carritos->count() > 1) {
            throw new LogicException(
                'El usuario tiene mÃ¡s de un carrito registrado. Debe corregirse esta inconsistencia.'
            );
        }

        $carrito = $carritos->first();

        if ($carrito->estado !== 'activo') {
            throw new AuthorizationException(
                'El carrito no se encuentra activo.'
            );
        }

        return $carrito;
    }

    /**
     * Obtener un producto que se encuentre activo.
     */
    private function obtenerProductoDisponible(
        int $idProducto
    ): Producto {
        return Producto::query()
            ->whereKey($idProducto)
            ->where('activo', true)
            ->firstOrFail();
    }

    /**
     * Obtener y bloquear el inventario del producto.
     */
    private function obtenerInventarioBloqueado(
        Producto $producto
    ): Inventario {
        return Inventario::query()
            ->where('id_producto', $producto->id_producto)
            ->lockForUpdate()
            ->firstOrFail();
    }
}

```

## ARCHIVO: app\Services\InventarioService.php
```php
<?php

namespace App\Services;

use App\Models\Inventario;
use App\Models\Usuario;
use App\Models\Vendedor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class InventarioService
{
    public function __construct(
        private readonly UsuarioService $usuarioService,
        private readonly VendedorService $vendedorService
    ) {}

    /**
     * Consulta el inventario de un producto perteneciente al vendedor.
     */
    public function consultar(
        Usuario $usuario,
        int $idProducto
    ): Inventario {
        $vendedor = $this->obtenerVendedorActivo($usuario);

        $producto = $vendedor->productos()
            ->whereKey($idProducto)
            ->firstOrFail();

        $inventario = $producto->inventario()->firstOrFail();

        $inventario->setAttribute(
            'stock_disponible',
            $inventario->stock_fisico - $inventario->stock_reservado
        );

        return $inventario;
    }

    /**
     * Establece una nueva cantidad de stock fÃ­sico.
     * Nunca permite reducirlo por debajo del stock reservado.
     */
    public function actualizarStockFisico(
        Usuario $usuario,
        int $idProducto,
        int $nuevoStock
    ): Inventario {
        $datos = Validator::make([
            'stock_fisico' => $nuevoStock,
        ], [
            'stock_fisico' => [
                'required',
                'integer',
                'min:0',
            ],
        ])->validate();

        return DB::transaction(function () use (
            $usuario,
            $idProducto,
            $datos
        ) {
            $inventario = $this->obtenerInventarioBloqueado(
                $usuario,
                $idProducto
            );

            if ($datos['stock_fisico'] < $inventario->stock_reservado) {
                throw ValidationException::withMessages([
                    'stock_fisico' => 'El stock fÃ­sico no puede ser menor que el stock reservado.',
                ]);
            }

            $inventario->stock_fisico = $datos['stock_fisico'];
            $inventario->save();

            return $this->refrescarInventario($inventario);
        }, 3);
    }

    /**
     * Aumenta el stock fÃ­sico del producto.
     */
    public function aumentarStock(
        Usuario $usuario,
        int $idProducto,
        int $cantidad
    ): Inventario {
        $this->validarCantidadPositiva($cantidad);

        return DB::transaction(function () use (
            $usuario,
            $idProducto,
            $cantidad
        ) {
            $inventario = $this->obtenerInventarioBloqueado(
                $usuario,
                $idProducto
            );

            $inventario->stock_fisico += $cantidad;
            $inventario->save();

            return $this->refrescarInventario($inventario);
        }, 3);
    }

    /**
     * Reduce el stock fÃ­sico sin afectar las unidades reservadas.
     */
    public function reducirStock(
        Usuario $usuario,
        int $idProducto,
        int $cantidad
    ): Inventario {
        $this->validarCantidadPositiva($cantidad);

        return DB::transaction(function () use (
            $usuario,
            $idProducto,
            $cantidad
        ) {
            $inventario = $this->obtenerInventarioBloqueado(
                $usuario,
                $idProducto
            );

            $nuevoStock = $inventario->stock_fisico - $cantidad;

            if ($nuevoStock < $inventario->stock_reservado) {
                throw ValidationException::withMessages([
                    'cantidad' => 'No se puede reducir el stock porque existen unidades reservadas. El stock fÃ­sico debe ser igual o mayor al reservado.',
                ]);
            }

            $inventario->stock_fisico = $nuevoStock;
            $inventario->save();

            return $this->refrescarInventario($inventario);
        }, 3);
    }

    /**
     * Comprueba que el usuario y su perfil comercial estÃ©n activos.
     */
    private function obtenerVendedorActivo(Usuario $usuario): Vendedor
    {
        if (!$this->usuarioService->estaActivo($usuario)) {
            throw new AuthorizationException(
                'La cuenta debe estar activa para administrar inventarios.'
            );
        }

        $vendedor = $this->vendedorService->obtenerPerfil($usuario);

        if ($vendedor->estado !== 'activo') {
            throw new AuthorizationException(
                'El perfil de vendedor debe estar activo para modificar inventarios.'
            );
        }

        return $vendedor;
    }

    /**
     * Obtiene y bloquea el inventario durante una operaciÃ³n de escritura.
     */
    private function obtenerInventarioBloqueado(
        Usuario $usuario,
        int $idProducto
    ): Inventario {
        $vendedor = $this->obtenerVendedorActivo($usuario);

        $producto = $vendedor->productos()
            ->whereKey($idProducto)
            ->lockForUpdate()
            ->firstOrFail();

        return Inventario::query()
            ->where('id_producto', $producto->id_producto)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Comprueba que la cantidad que se desea modificar sea positiva.
     */
    private function validarCantidadPositiva(int $cantidad): void
    {
        Validator::make([
            'cantidad' => $cantidad,
        ], [
            'cantidad' => [
                'required',
                'integer',
                'min:1',
            ],
        ])->validate();
    }

    /**
     * Recarga el inventario y calcula el stock disponible.
     */
    private function refrescarInventario(
        Inventario $inventario
    ): Inventario {
        $inventario->refresh();

        $inventario->setAttribute(
            'stock_disponible',
            $inventario->stock_fisico - $inventario->stock_reservado
        );

        return $inventario;
    }
}

```

## ARCHIVO: app\Services\PedidoService.php
```php
<?php

namespace App\Services;

use App\Models\Carrito;
use App\Models\Inventario;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Usuario;
use App\Models\Vendedor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;
use Illuminate\Support\Facades\Gate;

class PedidoService
{
    private const ESTADO_INICIAL = 'pendiente';

    private const TOTAL_MAXIMO_CENTAVOS = 999999999999;

    public function __construct(
        private readonly UsuarioService $usuarioService,
        private readonly NotificacionService $notificacionService
    ) {}

    /**
     * Generar un pedido general a partir del carrito permanente.
     *
     * Crea una solicitud independiente por vendedor,
     * genera los detalles, reserva el inventario
     * y vacÃ­a los artÃ­culos del carrito.
     */
    public function generarDesdeCarrito(Usuario $comprador): Pedido
    {
        Gate::forUser($comprador)->authorize('create', Pedido::class);

        return DB::transaction(function () use ($comprador) {
            $comprador = $this->obtenerCompradorBloqueado($comprador);


            $carrito = $this->obtenerCarritoBloqueado($comprador);

            $items = $carrito->items()
                ->orderBy('id_producto')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'carrito' => 'No puedes generar un pedido porque tu carrito estÃ¡ vacÃ­o.',
                ]);
            }

            $idsProductos = $items
                ->pluck('id_producto')
                ->unique()
                ->sort()
                ->values();

            $productos = Producto::query()
                ->whereIn('id_producto', $idsProductos)
                ->orderBy('id_producto')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_producto');

            if ($productos->count() !== $idsProductos->count()) {
                throw (new ModelNotFoundException())
                    ->setModel(Producto::class);
            }

            $inventarios = Inventario::query()
                ->whereIn('id_producto', $idsProductos)
                ->orderBy('id_producto')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_producto');

            if ($inventarios->count() !== $idsProductos->count()) {
                throw (new ModelNotFoundException())
                    ->setModel(Inventario::class);
            }

            $this->validarProductosActivos($productos);

            $idsVendedores = $productos
                ->pluck('id_vendedor')
                ->unique()
                ->sort()
                ->values();

            $vendedores = Vendedor::query()
                ->whereIn('id_vendedor', $idsVendedores)
                ->orderBy('id_vendedor')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_vendedor');

            if ($vendedores->count() !== $idsVendedores->count()) {
                throw (new ModelNotFoundException())
                    ->setModel(Vendedor::class);
            }

            $idsUsuariosVendedores = $vendedores
                ->pluck('id_usuario')
                ->unique()
                ->sort()
                ->values();

            $usuariosVendedores = Usuario::query()
                ->whereIn('id_usuario', $idsUsuariosVendedores)
                ->orderBy('id_usuario')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_usuario');

            $this->validarVendedoresActivos(
                $vendedores,
                $usuariosVendedores
            );

            $grupos = $this->agruparProductosPorVendedor(
                $items,
                $productos,
                $inventarios
            );

            $totalGeneralCentavos = array_sum(
                array_column($grupos, 'subtotal_centavos')
            );

            $this->validarImporteMaximo($totalGeneralCentavos);

            $pedido = $comprador->pedidos()->create([
                'fecha_solicitud' => now(),
                'total_referencia' => $this->formatearCentavos(
                    $totalGeneralCentavos
                ),
                'estado_general' => self::ESTADO_INICIAL,
            ]);

            foreach ($grupos as $idVendedor => $grupo) {
                $solicitud = $pedido->pedidosVendedor()->create([
                    'id_vendedor' => $idVendedor,
                    'subtotal_referencia' => $this->formatearCentavos(
                        $grupo['subtotal_centavos']
                    ),
                    'estado' => self::ESTADO_INICIAL,
                    'fecha_limite_respuesta' => now()->addHours(24),
                ]);

                foreach ($grupo['items'] as $detalle) {
                    $solicitud->detalles()->create([
                        'id_producto' => $detalle['producto']->id_producto,
                        'nombre_producto' => $detalle['producto']->nombre,
                        'cantidad' => $detalle['cantidad'],
                        'precio_unitario_referencia' => $this->formatearCentavos(
                            $detalle['precio_centavos']
                        ),
                    ]);
                }

                $usuarioVendedor = $solicitud
                    ->load('vendedor.usuario')
                    ->vendedor
                    ->usuario;

                $this->notificacionService->registrar(
                    $usuarioVendedor,
                    'nueva_solicitud_pedido',
                    'Tienes una nueva solicitud de pedido pendiente de respuesta.',
                    $solicitud->id_pedido_vendedor
                );
            }

            foreach ($grupos as $grupo) {
                foreach ($grupo['items'] as $detalle) {
                    $inventario = $inventarios->get(
                        $detalle['producto']->id_producto
                    );

                    $inventario->stock_reservado += $detalle['cantidad'];
                    $inventario->save();
                }
            }

            $carrito->items()->delete();

            $this->notificacionService->registrar(
                $comprador,
                'pedido_generado',
                'Tu pedido se generÃ³ correctamente y se enviaron las solicitudes a los vendedores.'
            );

            return $pedido->load([
                'comprador',
                'pedidosVendedor.vendedor',
                'pedidosVendedor.detalles.producto',
            ]);
        }, 3);
    }

    /**
     * Obtener y bloquear al comprador.
     */
    private function obtenerCompradorBloqueado(
        Usuario $comprador
    ): Usuario {
        $compradorActual = Usuario::query()
            ->whereKey($comprador->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        if (! $this->usuarioService->estaActivo($compradorActual)) {
            throw new AuthorizationException(
                'La cuenta debe estar activa para generar pedidos.'
            );
        }

        if (! $this->usuarioService->tieneRol(
            $compradorActual,
            'comprador'
        )) {
            throw new AuthorizationException(
                'La cuenta no tiene autorizaciÃ³n para realizar compras.'
            );
        }

        return $compradorActual;
    }

    /**
     * Obtener y bloquear el carrito permanente.
     */
    private function obtenerCarritoBloqueado(
        Usuario $comprador
    ): Carrito {
        $carritos = $comprador->carritos()
            ->lockForUpdate()
            ->get();

        if ($carritos->isEmpty()) {
            throw (new ModelNotFoundException())
                ->setModel(Carrito::class);
        }

        if ($carritos->count() > 1) {
            throw new LogicException(
                'El comprador tiene mÃ¡s de un carrito registrado. '
                . 'Debe corregirse esta inconsistencia.'
            );
        }

        $carrito = $carritos->first();

        if ($carrito->estado !== 'activo') {
            throw new AuthorizationException(
                'El carrito no se encuentra activo.'
            );
        }

        return $carrito;
    }

    /**
     * Comprobar que todos los productos estÃ©n activos.
     */
    private function validarProductosActivos($productos): void
    {
        foreach ($productos as $producto) {
            if (! $producto->activo) {
                throw ValidationException::withMessages([
                    'carrito' => "El producto {$producto->nombre} ya no estÃ¡ disponible.",
                ]);
            }
        }
    }

    /**
     * Comprobar que los perfiles y cuentas de vendedores estÃ©n activos.
     */
    private function validarVendedoresActivos(
        $vendedores,
        $usuariosVendedores
    ): void {
        foreach ($vendedores as $vendedor) {
            $usuarioVendedor = $usuariosVendedores->get(
                $vendedor->id_usuario
            );

            if (
                ! $usuarioVendedor
                || ! $usuarioVendedor->activo
                || $vendedor->estado !== 'activo'
            ) {
                throw ValidationException::withMessages([
                    'carrito' => 'Uno de los vendedores tiene su cuenta o perfil comercial inactivo. No se puede generar el pedido.',
                ]);
            }
        }
    }

    /**
     * Agrupar productos por vendedor y comprobar existencias.
     *
     * Los importes se calculan en centavos enteros.
     */
    private function agruparProductosPorVendedor(
        $items,
        $productos,
        $inventarios
    ): array {
        $grupos = [];

        foreach ($items as $item) {
            $producto = $productos->get($item->id_producto);

            $inventario = $inventarios->get($item->id_producto);

            $cantidad = (int) $item->cantidad;

            if ($cantidad < 1) {
                throw ValidationException::withMessages([
                    'carrito' => 'El carrito contiene una cantidad invÃ¡lida.',
                ]);
            }

            $stockFisico = (int) $inventario->stock_fisico;
            $stockReservado = (int) $inventario->stock_reservado;

            if (
                $stockFisico < 0
                || $stockReservado < 0
                || $stockReservado > $stockFisico
            ) {
                throw ValidationException::withMessages([
                    'carrito' => "El inventario de {$producto->nombre} presenta inconsistencias.",
                ]);
            }

            $stockDisponible = $stockFisico - $stockReservado;

            if ($cantidad > $stockDisponible) {
                throw ValidationException::withMessages([
                    'carrito' => "No existe suficiente stock disponible de {$producto->nombre}.",
                ]);
            }

            $precioCentavos = $this->convertirPrecioACentavos(
                (string) $producto->precio
            );

            if ($precioCentavos > intdiv(PHP_INT_MAX, $cantidad)) {
                throw ValidationException::withMessages([
                    'carrito' => 'El importe de uno de los productos supera el lÃ­mite permitido.',
                ]);
            }

            $subtotalCentavos = $precioCentavos * $cantidad;

            $idVendedor = (int) $producto->id_vendedor;

            if (! isset($grupos[$idVendedor])) {
                $grupos[$idVendedor] = [
                    'subtotal_centavos' => 0,
                    'items' => [],
                ];
            }

            $grupos[$idVendedor]['subtotal_centavos']
                += $subtotalCentavos;

            $this->validarImporteMaximo(
                $grupos[$idVendedor]['subtotal_centavos']
            );

            $grupos[$idVendedor]['items'][] = [
                'producto' => $producto,
                'cantidad' => $cantidad,
                'precio_centavos' => $precioCentavos,
            ];
        }

        return $grupos;
    }

    /**
     * Convertir un precio decimal a centavos sin utilizar float.
     */
    private function convertirPrecioACentavos(string $precio): int
    {
        if (! preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $precio)) {
            throw ValidationException::withMessages([
                'carrito' => 'Uno de los productos tiene un precio invÃ¡lido.',
            ]);
        }

        [$pesos, $centavos] = array_pad(
            explode('.', $precio, 2),
            2,
            '0'
        );

        $centavos = str_pad($centavos, 2, '0');

        $resultado = ((int) $pesos * 100) + (int) $centavos;

        if ($resultado <= 0) {
            throw ValidationException::withMessages([
                'carrito' => 'Uno de los productos tiene un precio invÃ¡lido.',
            ]);
        }

        return $resultado;
    }

    /**
     * Comprobar que el importe no exceda DECIMAL(12,2).
     */
    private function validarImporteMaximo(int $centavos): void
    {
        if (
            $centavos < 0
            || $centavos > self::TOTAL_MAXIMO_CENTAVOS
        ) {
            throw ValidationException::withMessages([
                'carrito' => 'El importe total supera el lÃ­mite permitido para generar el pedido.',
            ]);
        }
    }

    /**
     * Convertir centavos enteros a una cadena decimal.
     */
    private function formatearCentavos(int $centavos): string
    {
        return intdiv($centavos, 100)
            . '.'
            . str_pad(
                (string) ($centavos % 100),
                2,
                '0',
                STR_PAD_LEFT
            );
    }
}

```

## ARCHIVO: app\Services\RespuestaVendedorService.php
```php
<?php

namespace App\Services;

use App\Models\DetallePedido;
use App\Models\HistorialEstadoPedido;
use App\Models\HistorialRespuestaProducto;
use App\Models\Inventario;
use App\Models\PedidoVendedor;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use LogicException;

class RespuestaVendedorService
{
    public function __construct(
        private readonly NotificacionService $notificacionService
    ) {
    }
    /**
     * Registrar la respuesta del vendedor para un producto solicitado.
     */

    /**
     * Registrar la respuesta del vendedor para un producto solicitado.
     */
    public function responderProducto(
        Usuario $usuario,
        int $idDetallePedido,
        array $respuesta
    ): DetallePedido {
        $datos = Validator::make($respuesta, [
            'estado_respuesta' => [
                'required',
                'in:aceptado,rechazado',
            ],
            'disponibilidad_producto' => [
                'required',
                'boolean',
            ],
            'motivo_respuesta' => [
                'nullable',
                'string',
            ],
            'accion_publicacion' => [
                'nullable',
                'string',
                'in:mantener,pausar,retirar',
            ],
            'justificacion_publicacion' => [
                'nullable',
                'string',
            ],
        ])->validate();

        $disponible = (bool) $datos['disponibilidad_producto'];
        $aceptado = $datos['estado_respuesta'] === 'aceptado';
        $accionPublicacion = $datos['accion_publicacion'] ?? null;

        if (! $disponible && $aceptado) {
            throw ValidationException::withMessages([
                'estado_respuesta' => 'No se puede aceptar un producto que no estÃ¡ disponible.',
            ]);
        }

        if (! $aceptado && empty($datos['motivo_respuesta'])) {
            throw ValidationException::withMessages([
                'motivo_respuesta' => 'Debes indicar el motivo del rechazo.',
            ]);
        }

        if (! $disponible) {
            if ($accionPublicacion === null) {
                throw ValidationException::withMessages([
                    'accion_publicacion' => 'Debes indicar quÃ© deseas hacer con la publicaciÃ³n.',
                ]);
            }

            if (
                $accionPublicacion === 'mantener'
                && empty($datos['justificacion_publicacion'])
            ) {
                throw ValidationException::withMessages([
                    'justificacion_publicacion' => 'Debes justificar por quÃ© mantienes publicada esta publicaciÃ³n.',
                ]);
            }
        } elseif ($accionPublicacion !== null) {
            throw ValidationException::withMessages([
                'accion_publicacion' => 'La decisiÃ³n sobre la publicaciÃ³n solamente corresponde cuando el producto no estÃ¡ disponible.',
            ]);
        }

        return DB::transaction(function () use (
            $usuario,
            $idDetallePedido,
            $datos,
            $disponible,
            $aceptado,
            $accionPublicacion
        ) {
            $detalleInicial = DetallePedido::query()
                ->findOrFail($idDetallePedido);

            $solicitud = PedidoVendedor::query()
                ->whereKey($detalleInicial->id_pedido_vendedor)
                ->lockForUpdate()
                ->firstOrFail();

            $detalle = DetallePedido::query()
                ->whereKey($idDetallePedido)
                ->lockForUpdate()
                ->firstOrFail();

            $vendedor = $solicitud->vendedor()
                ->lockForUpdate()
                ->firstOrFail();

            $usuarioVendedor = Usuario::query()
                ->whereKey($vendedor->id_usuario)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                (int) $usuarioVendedor->id_usuario
                !== (int) $usuario->id_usuario
            ) {
                throw new AuthorizationException(
                    'No tienes autorizaciÃ³n para responder esta solicitud.'
                );
            }

            // Aplicar la Policy utilizando los registros bloqueados.
            $solicitud->setRelation('vendedor', $vendedor);

            Gate::forUser($usuarioVendedor)->authorize(
                'update',
                $solicitud
            );
            if (! $usuarioVendedor->activo || ! $usuario->activo) {
                throw new AuthorizationException(
                    'La cuenta del vendedor debe estar activa.'
                );
            }

            if ($vendedor->estado !== 'activo') {
                throw new AuthorizationException(
                    'El perfil de vendedor debe estar activo.'
                );
            }

            if ($detalle->estado_respuesta !== 'pendiente') {
                throw new LogicException(
                    'Este producto ya tiene una respuesta registrada.'
                );
            }

            $producto = Producto::query()
                ->whereKey($detalle->id_producto)
                ->lockForUpdate()
                ->firstOrFail();

            $inventario = Inventario::query()
                ->where('id_producto', $producto->id_producto)
                ->lockForUpdate()
                ->firstOrFail();

            $cantidad = (int) $detalle->cantidad;

            if (
                $cantidad < 1
                || $inventario->stock_fisico < 0
                || $inventario->stock_reservado < $cantidad
                || $inventario->stock_reservado > $inventario->stock_fisico
            ) {
                throw ValidationException::withMessages([
                    'inventario' => 'El inventario presenta inconsistencias. No se puede procesar la respuesta.',
                ]);
            }

            if ($aceptado && $inventario->stock_fisico < $cantidad) {
                throw ValidationException::withMessages([
                    'inventario' => 'No existe suficiente stock fÃ­sico para aceptar este producto.',
                ]);
            }

            $estadoAnterior = $detalle->estado_respuesta;

            // Aceptar: descontar stock fÃ­sico y liberar la reserva.
            // Rechazar: liberar Ãºnicamente la reserva.
            if ($aceptado) {
                $inventario->stock_fisico -= $cantidad;
            }

            $inventario->stock_reservado -= $cantidad;
            $inventario->save();

            // Aplicar la decisiÃ³n sobre la publicaciÃ³n.
            if ($disponible) {
                $producto->activo = true;
                $producto->pausada_hasta = null;
            } else {
                switch ($accionPublicacion) {
                    case 'mantener':
                        $producto->activo = true;
                        $producto->pausada_hasta = null;
                        break;

                    case 'pausar':
                        $producto->activo = false;
                        $producto->pausada_hasta = now()->addDays(7);
                        break;

                    case 'retirar':
                        $producto->activo = false;
                        $producto->pausada_hasta = null;
                        break;
                }
            }

            $producto->save();

            $fechaRespuesta = now();

            $darDeBaja = $disponible
                ? null
                : in_array(
                    $accionPublicacion,
                    ['pausar', 'retirar'],
                    true
                );

            $detalle->estado_respuesta = $datos['estado_respuesta'];
            $detalle->disponibilidad_producto = $disponible;
            $detalle->motivo_respuesta = $datos['motivo_respuesta'] ?? null;
            $detalle->accion_publicacion = $accionPublicacion;
            $detalle->dar_de_baja_publicacion = $darDeBaja;
            $detalle->justificacion_publicacion =
                $datos['justificacion_publicacion'] ?? null;
            $detalle->fecha_respuesta = $fechaRespuesta;
            $detalle->save();

            // Conservar la decisiÃ³n en el historial.
            HistorialRespuestaProducto::query()->create([
                'id_detalle_pedido' => $detalle->id_detalle_pedido,
                'id_usuario_responsable' => $usuarioVendedor->id_usuario,
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo' => $detalle->estado_respuesta,
                'disponibilidad_producto' => $disponible,
                'motivo_respuesta' => $detalle->motivo_respuesta,
                'dar_de_baja_publicacion' => $darDeBaja,
                'accion_publicacion' => $accionPublicacion,
                'justificacion_publicacion' => $detalle->justificacion_publicacion,
                'fecha_respuesta' => $fechaRespuesta,
            ]);

            $pedido = $solicitud->pedido()->firstOrFail();

            $resultado = $aceptado ? 'aceptÃ³' : 'rechazÃ³';

            $mensaje = "El vendedor {$resultado} el producto "
                . "{$detalle->nombre_producto}.";

            if (! $aceptado) {
                $mensaje .= " Motivo: {$detalle->motivo_respuesta}";
            }

            if ($accionPublicacion !== null) {
                $mensaje .= match ($accionPublicacion) {
                    'mantener' => ' El vendedor decidiÃ³ mantener la publicaciÃ³n.',
                    'pausar' => ' La publicaciÃ³n se pausÃ³ durante siete dÃ­as.',
                    'retirar' => ' La publicaciÃ³n fue retirada de la tienda.',
                };
            }

            $this->notificacionService->registrar(
                Usuario::query()->findOrFail($pedido->id_comprador),
                $aceptado
                    ? 'producto_aceptado'
                    : 'producto_rechazado',
                $mensaje,
                $solicitud->id_pedido_vendedor,
                $detalle->id_detalle_pedido
            );

            $this->actualizarEstadoSolicitud(
                $solicitud,
                $usuarioVendedor
            );

            return $detalle->fresh([
                'producto',
                'pedidoVendedor',
                'historialRespuestas',
            ]);
        }, 3);
    }


    /**
     * Actualizar el estado agregado de la solicitud del vendedor.
     */
    private function actualizarEstadoSolicitud(
        PedidoVendedor $solicitud,
        Usuario $responsable
    ): void {
        $detalles = $solicitud->detalles()->get();

        $total = $detalles->count();

        $pendientes = $detalles
            ->where('estado_respuesta', 'pendiente')
            ->count();

        $aceptados = $detalles
            ->where('estado_respuesta', 'aceptado')
            ->count();

        $rechazados = $detalles
            ->where('estado_respuesta', 'rechazado')
            ->count();

        if ($pendientes === $total) {
            $nuevoEstado = 'pendiente';
        } elseif ($pendientes > 0) {
            $nuevoEstado = 'en_proceso';
        } elseif ($aceptados === $total) {
            $nuevoEstado = 'aceptado';
        } elseif ($rechazados === $total) {
            $nuevoEstado = 'rechazado';
        } else {
            $nuevoEstado = 'parcial';
        }

        $estadoAnterior = $solicitud->estado;

        if ($estadoAnterior === $nuevoEstado) {
            return;
        }

        $solicitud->estado = $nuevoEstado;
        $solicitud->fecha_respuesta = $pendientes === 0
            ? now()
            : null;

        $solicitud->save();

        HistorialEstadoPedido::query()->create([
            'id_pedido_vendedor' => $solicitud->id_pedido_vendedor,
            'estado' => $nuevoEstado,
            'comentario' => "El estado cambiÃ³ de {$estadoAnterior} a {$nuevoEstado}.",
            'fecha_cambio' => now(),
            'id_usuario_responsable' => $responsable->id_usuario,
        ]);
    }
}

```

## ARCHIVO: app\Services\VencimientoPedidoService.php
```php
<?php

namespace App\Services;

use App\Models\DetallePedido;
use App\Models\HistorialEstadoPedido;
use App\Models\HistorialRespuestaProducto;
use App\Models\Inventario;
use App\Models\Notificacion;
use App\Models\Pedido;
use App\Models\PedidoVendedor;
use App\Models\Vendedor;
use App\Models\Usuario;
use App\Models\Rol;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class VencimientoPedidoService
{
    public function __construct(
        private readonly NotificacionService $notificacionService
    ) {
    }
    /**
     * Procesar todas las solicitudes de vendedor cuyo plazo terminÃ³.
     */
    public function procesarSolicitudesVencidas(): int
    {
        $idsSolicitudes = PedidoVendedor::query()
            ->whereIn('estado', ['pendiente', 'en_proceso'])
            ->whereNotNull('fecha_limite_respuesta')
            ->where('fecha_limite_respuesta', '<=', now())
            ->orderBy('fecha_limite_respuesta')
            ->pluck('id_pedido_vendedor');

        $procesadas = 0;

        foreach ($idsSolicitudes as $idSolicitud) {
            $procesada = DB::transaction(function () use ($idSolicitud) {
                $solicitud = PedidoVendedor::query()
                    ->whereKey($idSolicitud)
                    ->lockForUpdate()
                    ->first();

                if (
                    ! $solicitud
                    || ! in_array(
                        $solicitud->estado,
                        ['pendiente', 'en_proceso'],
                        true
                    )
                    || ! $solicitud->fecha_limite_respuesta
                    || $solicitud->fecha_limite_respuesta->isFuture()
                ) {
                    return false;
                }

                $detalles = $solicitud->detalles()
                    ->orderBy('id_detalle_pedido')
                    ->lockForUpdate()
                    ->get();

                $detallesPendientes = $detalles
                    ->where('estado_respuesta', 'pendiente');

                if ($detallesPendientes->isEmpty()) {
                    return false;
                }

                foreach ($detallesPendientes as $detalle) {
                    $this->rechazarDetallePorVencimiento($detalle);
                }

                $this->actualizarEstadoSolicitud($solicitud);

                $this->registrarIncidencia($solicitud);

                $this->notificarComprador($solicitud);

                $this->actualizarEstadoPedidoGeneral(
                    $solicitud->id_pedido
                );

                return true;
            }, 3);

            if ($procesada) {
                $procesadas++;
            }
        }

        return $procesadas;
    }

    /**
     * Rechazar un detalle pendiente y liberar su reserva.
     */
    private function rechazarDetallePorVencimiento(
        DetallePedido $detalle
    ): void {
        $inventario = Inventario::query()
            ->where('id_producto', $detalle->id_producto)
            ->lockForUpdate()
            ->firstOrFail();

        $cantidad = (int) $detalle->cantidad;

        if (
            $cantidad < 1
            || $inventario->stock_reservado < $cantidad
            || $inventario->stock_fisico < $inventario->stock_reservado
        ) {
            throw ValidationException::withMessages([
                'inventario' => 'No se puede liberar la reserva porque el inventario presenta inconsistencias.',
            ]);
        }

        $inventario->stock_reservado -= $cantidad;
        $inventario->save();

        $estadoAnterior = $detalle->estado_respuesta;

        $detalle->estado_respuesta = 'rechazado';
        $detalle->disponibilidad_producto = false;
        $detalle->motivo_respuesta =
            'El vendedor no respondiÃ³ dentro del plazo de 24 horas.';
        $detalle->fecha_respuesta = now();
        $detalle->save();

        HistorialRespuestaProducto::query()->create([
            'id_detalle_pedido' => $detalle->id_detalle_pedido,
            'id_usuario_responsable' => null,
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo' => 'rechazado',
            'disponibilidad_producto' => false,
            'motivo_respuesta' => $detalle->motivo_respuesta,
            'dar_de_baja_publicacion' => null,
            'justificacion_publicacion' => null,
            'fecha_respuesta' => now(),
        ]);
    }

    /**
     * Actualizar el estado de la solicitud del vendedor.
     */
    private function actualizarEstadoSolicitud(
        PedidoVendedor $solicitud
    ): void {
        $detalles = $solicitud->detalles()->get();

        $total = $detalles->count();

        $aceptados = $detalles
            ->where('estado_respuesta', 'aceptado')
            ->count();

        $rechazados = $detalles
            ->where('estado_respuesta', 'rechazado')
            ->count();

        if ($total > 0 && $aceptados === $total) {
            $nuevoEstado = 'aceptado';
        } elseif ($total > 0 && $rechazados === $total) {
            $nuevoEstado = 'rechazado';
        } elseif ($aceptados > 0 && $rechazados > 0) {
            $nuevoEstado = 'parcial';
        } else {
            $nuevoEstado = 'rechazado';
        }

        $estadoAnterior = $solicitud->estado;

        $solicitud->estado = $nuevoEstado;
        $solicitud->fecha_respuesta = now();
        $solicitud->save();

        if ($estadoAnterior !== $nuevoEstado) {
            HistorialEstadoPedido::query()->create([
                'id_pedido_vendedor' => $solicitud->id_pedido_vendedor,
                'estado' => $nuevoEstado,
                'comentario' => 'La solicitud fue rechazada automÃ¡ticamente porque venciÃ³ el plazo de respuesta de 24 horas.',
                'fecha_cambio' => now(),
                'id_usuario_responsable' => null,
            ]);
        }
    }

    /**
     * Registrar una Ãºnica incidencia por solicitud vencida.
     */
    private function registrarIncidencia(
        PedidoVendedor $solicitud
    ): void {
        $vendedor = Vendedor::query()
            ->whereKey($solicitud->id_vendedor)
            ->lockForUpdate()
            ->firstOrFail();

        $incidenciaExistente = DB::table('incidencias_vendedor')
            ->where('id_pedido_vendedor', $solicitud->id_pedido_vendedor)
            ->exists();

        if ($incidenciaExistente) {
            return;
        }

        $ultimoNumero = DB::table('incidencias_vendedor')
            ->where('id_vendedor', $vendedor->id_vendedor)
            ->max('numero_incidente_total');

        $numeroTotal = ((int) $ultimoNumero) + 1;

        // El sistema contempla un mÃ¡ximo de tres ciclos de nueve incidentes.
        if ($numeroTotal > 27) {
            return;
        }

        $ciclo = intdiv($numeroTotal - 1, 9) + 1;
        $numeroCiclo = (($numeroTotal - 1) % 9) + 1;

        DB::table('incidencias_vendedor')->insert([
            'id_vendedor' => $vendedor->id_vendedor,
            'id_pedido_vendedor' => $solicitud->id_pedido_vendedor,
            'numero_incidente_total' => $numeroTotal,
            'ciclo' => $ciclo,
            'numero_incidente_ciclo' => $numeroCiclo,
            'fecha_incidente' => now(),
            'created_at' => now(),

        ]);
        $this->aplicarSancionPorIncidencia(
            $vendedor,
            $solicitud,
            $ciclo,
            $numeroCiclo
        );
    }

    /**
     * Notificar al comprador sobre el vencimiento.
     */
    private function notificarComprador(
        PedidoVendedor $solicitud
    ): void {
        $pedido = Pedido::query()
            ->whereKey($solicitud->id_pedido)
            ->firstOrFail();

        $yaNotificado = Notificacion::query()
            ->where('id_pedido_vendedor', $solicitud->id_pedido_vendedor)
            ->where('tipo', 'solicitud_vendedor_vencida')
            ->exists();

        if ($yaNotificado) {
            return;
        }

        $this->notificacionService->registrar(
            Usuario::query()->findOrFail($pedido->id_comprador),
            'solicitud_vendedor_vencida',
            'El vendedor no respondiÃ³ tu solicitud dentro de las 24 horas. Los productos pendientes fueron rechazados y sus reservas de inventario liberadas.',
            $solicitud->id_pedido_vendedor
        );
    }

    /**
     * Actualizar el estado agregado del pedido general.
     */
    private function actualizarEstadoPedidoGeneral(
        int $idPedido
    ): void {
        $pedido = Pedido::query()
            ->whereKey($idPedido)
            ->lockForUpdate()
            ->firstOrFail();

        $estados = $pedido->pedidosVendedor()
            ->pluck('estado');

        $total = $estados->count();

        $pendientes = $estados->filter(
            fn ($estado) => $estado === 'pendiente'
        )->count();

        $enProceso = $estados->filter(
            fn ($estado) => $estado === 'en_proceso'
        )->count();

        $aceptados = $estados->filter(
            fn ($estado) => $estado === 'aceptado'
        )->count();

        $rechazados = $estados->filter(
            fn ($estado) => $estado === 'rechazado'
        )->count();

        if ($total > 0 && $aceptados === $total) {
            $nuevoEstado = 'aceptado';
        } elseif ($total > 0 && $rechazados === $total) {
            $nuevoEstado = 'rechazado';
        } elseif ($pendientes > 0 || $enProceso > 0) {
            $nuevoEstado = 'en_proceso';
        } elseif ($aceptados > 0 && $rechazados > 0) {
            $nuevoEstado = 'parcial';
        } else {
            $nuevoEstado = 'parcial';
        }

        $pedido->estado_general = $nuevoEstado;
        $pedido->save();
    }

    /**
     * Aplicar las amonestaciones y sanciones segÃºn el ciclo.
     */
    private function aplicarSancionPorIncidencia(
        Vendedor $vendedor,
        PedidoVendedor $solicitud,
        int $ciclo,
        int $numeroCiclo
    ): void {
        $tipoAmonestacion = match ($numeroCiclo) {
            3 => 'amonestacion_primera',
            6 => 'amonestacion_segunda',
            9 => 'amonestacion_tercera',
            default => null,
        };

        if ($tipoAmonestacion !== null) {
            DB::table('sanciones_vendedor')->insertOrIgnore([
                'id_vendedor' => $vendedor->id_vendedor,
                'ciclo' => $ciclo,
                'incidente_umbral' => $numeroCiclo,
                'tipo' => $tipoAmonestacion,
                'aplicada_en' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $mensajesAmonestacion = [
                'amonestacion_primera' => 'Has recibido tu primera amonestaciÃ³n del ciclo '.$ciclo.' por incumplir el plazo de respuesta de una solicitud.',
                'amonestacion_segunda' => 'Has recibido tu segunda amonestaciÃ³n del ciclo '.$ciclo.'. Si continÃºan los incumplimientos, se aplicarÃ¡n sanciones adicionales.',
                'amonestacion_tercera' => 'Has recibido tu tercera amonestaciÃ³n del ciclo '.$ciclo.'. Has alcanzado el umbral de amonestaciones correspondiente.',
            ];

            $this->notificarVendedor(
                $vendedor,
                $solicitud,
                $tipoAmonestacion,
                $mensajesAmonestacion[$tipoAmonestacion]
            );
        }

        if ($numeroCiclo !== 9) {
            return;
        }

        if (in_array($ciclo, [1, 2], true)) {
            $fechaInicio = now();
            $fechaFin = $fechaInicio->copy()->addDays(15);

            $vendedor->suspendido_hasta = $fechaFin;
            $vendedor->save();

            DB::table('sanciones_vendedor')->insertOrIgnore([
                'id_vendedor' => $vendedor->id_vendedor,
                'ciclo' => $ciclo,
                'incidente_umbral' => 9,
                'tipo' => 'suspension_15_dias',
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'aplicada_en' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->notificarVendedor(
                $vendedor,
                $solicitud,
                'suspension_vendedor_15_dias',
                'Tu capacidad de vender ha sido suspendida durante 15 dÃ­as al completar el ciclo '.$ciclo.' de incumplimientos. Tu cuenta de comprador permanece activa.'
            );

            return;
        }

        if ($ciclo === 3) {
            $usuario = Usuario::query()
                ->whereKey($vendedor->id_usuario)
                ->lockForUpdate()
                ->firstOrFail();

            $rolVendedor = Rol::query()
                ->where('nombre', 'vendedor')
                ->firstOrFail();

            // Retirar Ãºnicamente la capacidad de vender.
            $usuario->roles()->detach($rolVendedor->id_rol);

            $vendedor->inhabilitado_permanentemente = true;
            $vendedor->save();

            DB::table('sanciones_vendedor')->insertOrIgnore([
                'id_vendedor' => $vendedor->id_vendedor,
                'ciclo' => 3,
                'incidente_umbral' => 9,
                'tipo' => 'inhabilitacion_permanente',
                'aplicada_en' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->notificarVendedor(
                $vendedor,
                $solicitud,
                'inhabilitacion_permanente_vendedor',
                'Tu perfil de vendedor ha sido inhabilitado permanentemente al completar el tercer ciclo de incumplimientos. Se ha retirado tu capacidad de vender, pero puedes continuar utilizando tu cuenta como comprador.'
            );
        }
    }

    /**
     * Registrar una notificaciÃ³n al vendedor sin duplicarla por solicitud.
     */
    private function notificarVendedor(
        Vendedor $vendedor,
        PedidoVendedor $solicitud,
        string $tipo,
        string $mensaje
    ): void {
        $yaNotificado = Notificacion::query()
            ->where('id_pedido_vendedor', $solicitud->id_pedido_vendedor)
            ->where('tipo', $tipo)
            ->exists();

        if ($yaNotificado) {
            return;
        }

        $usuario = Usuario::query()
            ->whereKey($vendedor->id_usuario)
            ->firstOrFail();

        $this->notificacionService->registrar(
            $usuario,
            $tipo,
            $mensaje,
            $solicitud->id_pedido_vendedor
        );
    }

}

```

## ARCHIVO: app\Services\ProductoService.php
```php
<?php

namespace App\Services;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Usuario;
use App\Models\Vendedor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ProductoService
{
    public function __construct(
        private readonly UsuarioService $usuarioService,
        private readonly VendedorService $vendedorService
    ) {}

    /**
     * Lista los productos pertenecientes al vendedor.
     */
    public function listarDeVendedor(Usuario $usuario): Collection
    {
        $vendedor = $this->obtenerVendedorActivo($usuario);

        return $vendedor->productos()
            ->with(['categoria', 'inventario'])
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Obtiene un producto y comprueba que pertenezca al usuario.
     */
    public function obtener(Usuario $usuario, int $idProducto): Producto
    {
        $vendedor = $this->obtenerVendedor($usuario);

        return $vendedor->productos()
            ->with(['categoria', 'inventario'])
            ->findOrFail($idProducto);
    }

    /**
     * Crea un producto y su inventario inicial en una transacciÃ³n.
     */
    public function crear(Usuario $usuario, array $datos): Producto
    {
        Gate::forUser($usuario)->authorize('create', Producto::class);
        $vendedor = $this->obtenerVendedorActivo($usuario);

        $datosValidados = $this->validarDatosProducto($datos, true);

        $this->validarCategoriaActiva(
            $datosValidados['id_categoria']
        );

        return DB::transaction(function () use (
            $vendedor,
            $datosValidados
        ) {
            $producto = $vendedor->productos()->create([
                'id_categoria' => $datosValidados['id_categoria'],
                'nombre' => $datosValidados['nombre'],
                'descripcion' => $datosValidados['descripcion'],
                'precio' => $datosValidados['precio'],
                'imagen_principal' => $datosValidados['imagen_principal'] ?? null,
                'imagen_2' => $datosValidados['imagen_2'] ?? null,
                'imagen_3' => $datosValidados['imagen_3'] ?? null,
                'imagen_4' => $datosValidados['imagen_4'] ?? null,
                'imagen_5' => $datosValidados['imagen_5'] ?? null,
                'imagen_6' => $datosValidados['imagen_6'] ?? null,
                'imagen_7' => $datosValidados['imagen_7'] ?? null,
                'video' => $datosValidados['video'] ?? null,
            ]);

            $producto->inventario()->create([
                'stock_fisico' => $datosValidados['stock_fisico'],
                'stock_reservado' => 0,
            ]);

            return $producto->fresh([
                'categoria',
                'inventario',
                'vendedor',
            ]);
        }, 3);
    }

    /**
     * Actualiza Ãºnicamente la informaciÃ³n del producto.
     * No modifica propietario, estado ni inventario.
     */
    public function actualizar(
        Usuario $usuario,
        int $idProducto,
        array $datos
    ): Producto {
        $producto = $this->obtener($usuario, $idProducto);

        Gate::forUser($usuario)->authorize('update', $producto);

        $this->validarProductoActivo($producto);

        $datosValidados = $this->validarDatosProducto($datos, false);

        $this->validarCategoriaActiva(
            $datosValidados['id_categoria']
        );

        return DB::transaction(function () use (
            $producto,
            $datosValidados
        ) {
            $producto->update([
                'id_categoria' => $datosValidados['id_categoria'],
                'nombre' => $datosValidados['nombre'],
                'descripcion' => $datosValidados['descripcion'],
                'precio' => $datosValidados['precio'],
                'imagen_principal' => $datosValidados['imagen_principal'] ?? null,
                'imagen_2' => $datosValidados['imagen_2'] ?? null,
                'imagen_3' => $datosValidados['imagen_3'] ?? null,
                'imagen_4' => $datosValidados['imagen_4'] ?? null,
                'imagen_5' => $datosValidados['imagen_5'] ?? null,
                'imagen_6' => $datosValidados['imagen_6'] ?? null,
                'imagen_7' => $datosValidados['imagen_7'] ?? null,
                'video' => $datosValidados['video'] ?? null,
            ]);

            return $producto->fresh([
                'categoria',
                'inventario',
                'vendedor',
            ]);
        }, 3);
    }

    /**
     * Desactiva un producto sin eliminar su informaciÃ³n relacionada.
     */
    public function desactivar(
        Usuario $usuario,
        int $idProducto
    ): Producto {
        $producto = $this->obtener($usuario, $idProducto);

        Gate::forUser($usuario)->authorize('update', $producto);

        $producto->update(['activo' => false]);

        return $producto->fresh([
            'categoria',
            'inventario',
        ]);
    }

    /**
     * Reactiva un producto Ãºnicamente si su categorÃ­a sigue activa.
     */
    public function reactivar(
        Usuario $usuario,
        int $idProducto
    ): Producto {
        $this->obtenerVendedorActivo($usuario);

        $producto = $this->obtener($usuario, $idProducto);

        Gate::forUser($usuario)->authorize('update', $producto);

        $this->validarCategoriaActiva($producto->id_categoria);

        $producto->update(['activo' => true]);

        return $producto->fresh([
            'categoria',
            'inventario',
        ]);
    }

    /**
     * Elimina un producto solamente si no tiene referencias
     * en carritos ni historial de solicitudes de compra.
     */
    public function eliminar(
        Usuario $usuario,
        int $idProducto
    ): void {
        $producto = $this->obtener($usuario, $idProducto);

        Gate::forUser($usuario)->authorize('delete', $producto);

        DB::transaction(function () use ($producto) {
            $producto = Producto::query()
                ->whereKey($producto->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($producto->detallesPedido()->exists()) {
                throw ValidationException::withMessages([
                    'producto' => 'No se puede eliminar un producto que tiene solicitudes de compra asociadas.',
                ]);
            }

            if ($producto->itemsCarrito()->exists()) {
                throw ValidationException::withMessages([
                    'producto' => 'No se puede eliminar un producto que todavÃ­a estÃ¡ en un carrito. Primero debe retirarse del carrito.',
                ]);
            }

            $producto->delete();
        }, 3);
    }

    /**
     * Valida los campos permitidos para crear o editar un producto.
     */
    private function validarDatosProducto(
        array $datos,
        bool $requiereStock
    ): array {
        $reglas = [
            'id_categoria' => [
                'required',
                'integer',
                'exists:categorias,id_categoria',
            ],
            'nombre' => [
                'required',
                'string',
                'max:150',
            ],
            'descripcion' => [
                'required',
                'string',
            ],
            'precio' => [
                'required',
                'numeric',
                'min:0.01',
            ],
            'imagen_principal' => [
                'nullable',
                'string',
                'max:255',
            ],
            'imagen_2' => ['nullable', 'string', 'max:255'],
            'imagen_3' => ['nullable', 'string', 'max:255'],
            'imagen_4' => ['nullable', 'string', 'max:255'],
            'imagen_5' => ['nullable', 'string', 'max:255'],
            'imagen_6' => ['nullable', 'string', 'max:255'],
            'imagen_7' => ['nullable', 'string', 'max:255'],
            'video' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];

        if ($requiereStock) {
            $reglas['stock_fisico'] = [
                'required',
                'integer',
                'min:0',
            ];
        }

        return Validator::make($datos, $reglas)->validate();
    }

    /**
     * Obtiene el perfil de vendedor del usuario.
     */
    private function obtenerVendedor(Usuario $usuario): Vendedor
    {
        if (!$this->usuarioService->estaActivo($usuario)) {
            throw new AuthorizationException(
                'La cuenta debe estar activa para administrar productos.'
            );
        }

        return $this->vendedorService->obtenerPerfil($usuario);
    }

    /**
     * Obtiene un perfil de vendedor activo.
     */
    private function obtenerVendedorActivo(Usuario $usuario): Vendedor
    {
        $vendedor = $this->obtenerVendedor($usuario);

        if ($vendedor->estado !== 'activo') {
            throw new AuthorizationException(
                'El perfil de vendedor debe estar activo para realizar esta operaciÃ³n.'
            );
        }

        return $vendedor;
    }

    /**
     * Comprueba que la categorÃ­a exista y estÃ© activa.
     */
    private function validarCategoriaActiva(int $idCategoria): void
    {
        $categoria = Categoria::findOrFail($idCategoria);

        if (!$categoria->activa) {
            throw ValidationException::withMessages([
                'id_categoria' => 'No se pueden publicar productos en una categorÃ­a inactiva.',
            ]);
        }
    }

    /**
     * Comprueba que el producto estÃ© activo.
     */
    private function validarProductoActivo(Producto $producto): void
    {
        if (!$producto->activo) {
            throw new AuthorizationException(
                'No se puede editar un producto desactivado.'
            );
        }
    }
}

```

# 3. SERVICIOS DE APOYO

## ARCHIVO: app\Services\UsuarioService.php
```php
<?php

namespace App\Services;

use App\Models\Rol;
use App\Models\Usuario;
use App\Models\Vendedor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UsuarioService
{
    /**
     * Asignar un rol permitido sin eliminar los existentes.
     * El rol vendedor solamente se asigna mediante convertirEnVendedor().
     */
    public function asignarRol(Usuario $usuario, string $nombreRol): void
    {
        if ($nombreRol === 'administrador' || $nombreRol === 'vendedor') {
            throw new AuthorizationException(
                'Este rol requiere una operaciÃ³n de autorizaciÃ³n especÃ­fica.'
            );
        }

        if ($nombreRol !== 'comprador') {
            throw new \InvalidArgumentException('El rol indicado no es vÃ¡lido.');
        }

        $rol = $this->obtenerRol($nombreRol);

        $usuario->roles()->syncWithoutDetaching([$rol->id_rol]);
    }

    /**
     * Convertir una cuenta activa en vendedor.
     * Conserva el rol comprador y crea un perfil comercial activo.
     */
    public function convertirEnVendedor(
        Usuario $usuario,
        string $nombreComercial,
        ?string $descripcion = null,
        ?string $telefonoContacto = null
    ): Vendedor {
        if (! $this->estaActivo($usuario)) {
            throw new AuthorizationException(
                'No puedes convertir una cuenta inactiva en vendedor.'
            );
        }

        if (trim($nombreComercial) === '') {
            throw new \InvalidArgumentException(
                'El nombre comercial es obligatorio.'
            );
        }

        return DB::transaction(function () use (
            $usuario,
            $nombreComercial,
            $descripcion,
            $telefonoContacto
        ) {
            $vendedorExistente = $usuario->vendedor()
                ->lockForUpdate()
                ->first();

            if ($vendedorExistente) {
                if ($vendedorExistente->inhabilitado_permanentemente) {
                    throw new AuthorizationException(
                        'Esta cuenta tiene una inhabilitaciÃ³n comercial permanente.'
                    );
                }

                throw new AuthorizationException(
                    'Ya existe un perfil comercial para esta cuenta. '
                    . 'Utiliza la opciÃ³n de reactivaciÃ³n si estÃ¡ inactivo.'
                );
            }

            $vendedor = $usuario->vendedor()->create([
                'nombre_comercial' => $nombreComercial,
                'descripcion' => $descripcion,
                'telefono_contacto' => $telefonoContacto,
                'estado' => 'activo',
            ]);

            $rolComprador = $this->obtenerRol('comprador');
            $rolVendedor = $this->obtenerRol('vendedor');

            $usuario->roles()->syncWithoutDetaching([
                $rolComprador->id_rol,
                $rolVendedor->id_rol,
            ]);
            return $vendedor;
        });
    }

    /**
     * Desactivar el perfil comercial sin eliminar informaciÃ³n.
     * El usuario conserva sus roles y puede seguir comprando.
     */
    public function desactivarPerfilVendedor(Usuario $usuario): Vendedor
    {
        return DB::transaction(function () use ($usuario) {
            $vendedor = $usuario->vendedor()->first();

            if (! $vendedor) {
                throw (new ModelNotFoundException())
                    ->setModel(Vendedor::class);
            }

            $vendedor->estado = 'inactivo';
            $vendedor->save();

            return $vendedor;
        });
    }

    /**
     * Reactivar un perfil comercial existente.
     */
    public function reactivarPerfilVendedor(Usuario $usuario): Vendedor
    {
        if (! $this->estaActivo($usuario)) {
            throw new AuthorizationException(
                'No puedes reactivar el perfil de una cuenta inactiva.'
            );
        }

        return DB::transaction(function () use ($usuario) {
            $vendedor = $usuario->vendedor()->first();

            if (! $vendedor) {
                throw (new ModelNotFoundException())
                    ->setModel(Vendedor::class);
            }

            if ($vendedor->inhabilitado_permanentemente) {
                throw new AuthorizationException(
                    'Tu perfil comercial estÃ¡ inhabilitado permanentemente.'
                );
            }

            if (
                $vendedor->suspendido_hasta !== null
                && $vendedor->suspendido_hasta->isFuture()
            ) {
                throw new AuthorizationException(
                    'No puedes reactivar tu perfil comercial mientras estÃ© vigente la suspensiÃ³n.'
                );
            }

            $rolComprador = $this->obtenerRol('comprador');
            $rolVendedor = $this->obtenerRol('vendedor');

            $usuario->roles()->syncWithoutDetaching([
                $rolComprador->id_rol,
                $rolVendedor->id_rol,
            ]);

            $vendedor->estado = 'activo';
            $vendedor->save();

            return $vendedor;
        });
    }

    /**
     * Comprobar si el usuario tiene un rol determinado.
     */
    public function tieneRol(Usuario $usuario, string $nombreRol): bool
    {
        return $usuario->roles()
            ->where('roles.nombre', $nombreRol)
            ->exists();
    }

    /**
     * Comprobar si la cuenta estÃ¡ activa.
     */
    public function estaActivo(Usuario $usuario): bool
    {
        return (bool) $usuario->activo
            && $usuario->eliminado_en === null;
    }


    /**
     * Obtener un rol existente por su nombre.
     */
    private function obtenerRol(string $nombreRol): Rol
    {
        $rol = Rol::query()
            ->where('nombre', $nombreRol)
            ->first();

        if (! $rol) {
            throw (new ModelNotFoundException())
                ->setModel(Rol::class, [$nombreRol]);
        }

        return $rol;
    }

    /**
     * Suspender temporalmente una cuenta.
     */
    public function suspenderCuenta(Usuario $usuario): void
    {
        DB::transaction(function () use ($usuario) {
            $cuenta = Usuario::query()
                ->lockForUpdate()
                ->findOrFail($usuario->getKey());

            if ($cuenta->eliminado_en !== null) {
                throw new AuthorizationException(
                    'Una cuenta eliminada no puede suspenderse.'
                );
            }

            $cuenta->activo = false;
            $cuenta->remember_token = null;
            $cuenta->save();
        });
    }

    /**
     * Reactivar una cuenta suspendida.
     */
    public function reactivarCuenta(Usuario $usuario): void
    {
        DB::transaction(function () use ($usuario) {
            $cuenta = Usuario::query()
                ->lockForUpdate()
                ->findOrFail($usuario->getKey());

            if ($cuenta->eliminado_en !== null) {
                throw new AuthorizationException(
                    'Una cuenta eliminada no puede reactivarse.'
                );
            }

            $cuenta->activo = true;
            $cuenta->save();
        });
    }

    /**
     * Eliminar una cuenta respetando su historial comercial.
     *
     * Devuelve true si se eliminÃ³ fÃ­sicamente y false si se anonimizaron
     * sus datos para conservar las relaciones histÃ³ricas.
     */
    public function eliminarCuenta(Usuario $usuario): bool
    {
        return DB::transaction(function () use ($usuario) {
            $cuenta = Usuario::query()
                ->lockForUpdate()
                ->findOrFail($usuario->getKey());

            if ($cuenta->eliminado_en !== null) {
                throw new AuthorizationException(
                    'Esta cuenta ya fue eliminada.'
                );
            }

            $idUsuario = $cuenta->id_usuario;

            $vendedor = $cuenta->vendedor()
                ->lockForUpdate()
                ->first();

            $tienePedidosComoComprador = DB::table('pedidos')
                ->where('id_comprador', $idUsuario)
                ->exists();

            $tieneHistorialDeEstados = DB::table('historial_estados_pedido')
                ->where('id_usuario_responsable', $idUsuario)
                ->exists();

            $tieneHistorialDeRespuestas = DB::table('historial_respuestas_producto')
                ->where('id_usuario_responsable', $idUsuario)
                ->exists();

            $tieneNotificaciones = DB::table('notificaciones')
                ->where('id_usuario', $idUsuario)
                ->exists();

            $tieneHistorialComercialVendedor = false;

            if ($vendedor) {
                $tieneProductos = DB::table('productos')
                    ->where('id_vendedor', $vendedor->id_vendedor)
                    ->exists();

                $tienePedidosVendedor = DB::table('pedidos_vendedor')
                    ->where('id_vendedor', $vendedor->id_vendedor)
                    ->exists();

                $tieneHistorialComercialVendedor =
                    $tieneProductos || $tienePedidosVendedor;
            }

            $conservarHistorial =
                $tienePedidosComoComprador
                || $tieneHistorialDeEstados
                || $tieneHistorialDeRespuestas
                || $tieneNotificaciones
                || $tieneHistorialComercialVendedor;

            if (! $conservarHistorial) {
                $cuenta->delete();

                return true;
            }

            $cuenta->forceFill([
                'nombre' => 'Usuario eliminado',
                'apellidos' => 'Cuenta #' . $idUsuario,
                'correo' => 'eliminado+' . $idUsuario . '@tecnomercado.invalid',
                'contrasena' => Str::random(64),
                'correo_verificado_en' => null,
                'activo' => false,
                'eliminado_en' => now(),
                'remember_token' => null,
            ])->save();

            if ($vendedor) {
                $vendedor->forceFill([
                    'nombre_comercial' => 'Tienda eliminada #' . $vendedor->id_vendedor,
                    'descripcion' => null,
                    'telefono_contacto' => null,
                    'estado' => 'inactivo',
                ])->save();

                $vendedor->productos()->update([
                    'activo' => false,
                ]);
            }

            return false;
        });
    }

}

```

## ARCHIVO: app\Services\VendedorService.php
```php
<?php

namespace App\Services;

use App\Models\Usuario;
use App\Models\Vendedor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class VendedorService
{
    /**
     * Obtener el perfil comercial de un usuario.
     */
    public function obtenerPerfil(Usuario $usuario): Vendedor
    {
        $vendedor = $usuario->vendedor()->first();

        if (! $vendedor) {
            throw (new ModelNotFoundException())
                ->setModel(Vendedor::class);
        }

        return $vendedor;
    }

    /**
     * Actualizar los datos comerciales de un vendedor.
     */
    public function actualizarPerfil(
        Usuario $usuario,
        array $datos
    ): Vendedor {
        $this->validarCuentaActiva($usuario);

        $datosValidados = Validator::make($datos, [
            'nombre_comercial' => [
                'required',
                'string',
                'max:150',
            ],
            'descripcion' => [
                'nullable',
                'string',
            ],
            'telefono_contacto' => [
                'nullable',
                'string',
                'max:25',
            ],
        ])->validate();

        return DB::transaction(function () use (
            $usuario,
            $datosValidados
        ) {
            $vendedor = $this->obtenerPerfil($usuario);

            $this->validarPuedeOperarComercialmente($vendedor);

            $vendedor->update($datosValidados);

            return $vendedor->fresh();
        });
    }

    /**
     * Desactivar un perfil comercial sin eliminar informaciÃ³n.
     */
    public function desactivarPerfil(Usuario $usuario): Vendedor
    {
        return DB::transaction(function () use ($usuario) {
            $vendedor = $this->obtenerPerfil($usuario);

            $vendedor->estado = 'inactivo';
            $vendedor->save();

            return $vendedor;
        });
    }

    /**
     * Reactivar un perfil comercial existente.
     */
    public function reactivarPerfil(Usuario $usuario): Vendedor
    {
        $this->validarCuentaActiva($usuario);

        return DB::transaction(function () use ($usuario) {
            $vendedor = $this->obtenerPerfil($usuario);

            if ($vendedor->inhabilitado_permanentemente) {
                throw new AuthorizationException(
                    'Tu perfil comercial estÃ¡ inhabilitado permanentemente.'
                );
            }

            if (
                $vendedor->suspendido_hasta !== null
                && $vendedor->suspendido_hasta->isFuture()
            ) {
                throw new AuthorizationException(
                    'No puedes reactivar tu perfil comercial mientras estÃ© vigente la suspensiÃ³n.'
                );
            }

            $vendedor->estado = 'activo';
            $vendedor->save();

            return $vendedor;
        });
    }

    /**
     * Comprobar si un perfil pertenece a un usuario.
     */
    public function esPropietario(
        Usuario $usuario,
        Vendedor $vendedor
    ): bool {
        return (int) $vendedor->id_usuario ===
            (int) $usuario->id_usuario;
    }

    /**
     * Impedir operaciones comerciales con cuentas inactivas.
     */
    private function validarCuentaActiva(Usuario $usuario): void
    {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            throw new AuthorizationException(
                'La cuenta debe estar activa para realizar esta operaciÃ³n.'
            );
        }
    }

    /**
     * Validar que el vendedor no tenga restricciones comerciales.
     */
    private function validarPuedeOperarComercialmente(
        Vendedor $vendedor
    ): void {
        if ($vendedor->inhabilitado_permanentemente) {
            throw new AuthorizationException(
                'Tu perfil comercial estÃ¡ inhabilitado permanentemente.'
            );
        }

        if (
            $vendedor->suspendido_hasta !== null
            && $vendedor->suspendido_hasta->isFuture()
        ) {
            throw new AuthorizationException(
                'Tu perfil comercial estÃ¡ suspendido temporalmente.'
            );
        }

        if ($vendedor->estado !== 'activo') {
            throw new AuthorizationException(
                'No puedes realizar operaciones con un perfil comercial inactivo.'
            );
        }
    }
}

```

## ARCHIVO: app\Services\CategoriaService.php
```php
<?php

namespace App\Services;

use App\Models\Categoria;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CategoriaService
{
    /**
     * Obtener todas las categorias.
     * Permite filtrar solamente las activas.
     */
    public function listar(bool $soloActivas = false)
    {
        $consulta = Categoria::query()
            ->orderBy('nombre');

        if ($soloActivas) {
            $consulta->where('activa', true);
        }

        return $consulta->get();
    }

    /**
     * Obtener una categoria por su identificador.
     */
    public function obtener(int $idCategoria): Categoria
    {
        return Categoria::findOrFail($idCategoria);
    }

    /**
     * Crear una nueva categoria.
     */
    public function crear(array $datos): Categoria
    {
        $datosValidados = Validator::make($datos, [
            'nombre' => [
                'required',
                'string',
                'max:100',
                'unique:categorias,nombre',
            ],
            'descripcion' => [
                'nullable',
                'string',
                'max:255',
            ],
        ])->validate();

        return DB::transaction(function () use ($datosValidados) {
            $categoria = Categoria::create($datosValidados);

            return $categoria->fresh();
        });
    }

    /**
     * Actualizar los datos de una categoria.
     */
    public function actualizar(
        int $idCategoria,
        array $datos
    ): Categoria {
        $categoria = $this->obtener($idCategoria);

        $datosValidados = Validator::make($datos, [
            'nombre' => [
                'required',
                'string',
                'max:100',
                'unique:categorias,nombre,' . $categoria->id_categoria . ',id_categoria',
            ],
            'descripcion' => [
                'nullable',
                'string',
                'max:255',
            ],
        ])->validate();

        return DB::transaction(function () use (
            $categoria,
            $datosValidados
        ) {
            $categoria->update($datosValidados);

            return $categoria->fresh();
        });
    }

    /**
     * Desactivar una categoria sin eliminarla.
     */
    public function desactivar(int $idCategoria): Categoria
    {
        return DB::transaction(function () use ($idCategoria) {
            $categoria = $this->obtener($idCategoria);

            $categoria->activa = false;
            $categoria->save();

            return $categoria;
        });
    }

    /**
     * Reactivar una categoria existente.
     */
    public function reactivar(int $idCategoria): Categoria
    {
        return DB::transaction(function () use ($idCategoria) {
            $categoria = $this->obtener($idCategoria);

            $categoria->activa = true;
            $categoria->save();

            return $categoria;
        });
    }
}

```

## ARCHIVO: app\Services\NotificacionService.php
```php
<?php

namespace App\Services;

use App\Jobs\EnviarCorreoNotificacion;
use App\Models\Notificacion;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Collection;

class NotificacionService
{
    /**
     * Registrar una notificaciÃ³n y programar su envÃ­o por correo.
     */
    public function registrar(
        Usuario $usuario,
        string $tipo,
        string $mensaje,
        ?int $idPedidoVendedor = null,
        ?int $idDetallePedido = null
    ): Notificacion {
        $notificacion = $usuario->notificaciones()->create([
            'id_pedido_vendedor' => $idPedidoVendedor,
            'id_detalle_pedido' => $idDetallePedido,
            'tipo' => $tipo,
            'mensaje' => $mensaje,
            'leida' => false,
        ]);

        EnviarCorreoNotificacion::dispatch(
            $notificacion->id_notificacion
        )->afterCommit();

        return $notificacion;
    }

    /**
     * Obtener las notificaciones recientes de un usuario.
     */
    public function obtenerNotificaciones(
        Usuario $usuario,
        int $limite = 20
    ): Collection {
        $limite = max(1, min($limite, 100));

        return $usuario->notificaciones()
            ->orderByDesc('created_at')
            ->orderByDesc('id_notificacion')
            ->limit($limite)
            ->get();
    }

    /**
     * Marcar una notificaciÃ³n propia como leÃ­da.
     */
    public function marcarComoLeida(
        Usuario $usuario,
        int $idNotificacion
    ): Notificacion {
        $notificacion = $usuario->notificaciones()
            ->whereKey($idNotificacion)
            ->firstOrFail();

        if (! $notificacion->leida) {
            $notificacion->leida = true;
            $notificacion->fecha_lectura = now();
            $notificacion->save();
        }

        return $notificacion->refresh();
    }

    /**
     * Marcar todas las notificaciones propias como leÃ­das.
     */
    public function marcarTodasComoLeidas(Usuario $usuario): int
    {
        return $usuario->notificaciones()
            ->where('leida', false)
            ->update([
                'leida' => true,
                'fecha_lectura' => now(),
            ]);
    }

    /**
     * Contar las notificaciones pendientes de lectura.
     */
    public function contarNoLeidas(Usuario $usuario): int
    {
        return $usuario->notificaciones()
            ->where('leida', false)
            ->count();
    }
}
```

# 4. AUTORIZACION Y PERMISOS

## ARCHIVO: app\Policies\PedidoPolicy.php
```php
<?php

namespace App\Policies;

use App\Models\Pedido;
use App\Models\Usuario;

class PedidoPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->activo && $usuario->eliminado_en === null;
    }

    public function view(Usuario $usuario, Pedido $pedido): bool
    {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        return $this->esAdministrador($usuario)
            || $pedido->id_comprador === $usuario->id_usuario;
    }

    public function create(Usuario $usuario): bool
    {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        return $usuario->roles()
            ->where('roles.nombre', 'comprador')
            ->exists();
    }

    private function esAdministrador(Usuario $usuario): bool
    {
        return $usuario->roles()
            ->where('roles.nombre', 'administrador')
            ->exists();
    }
}

```

## ARCHIVO: app\Policies\PedidoVendedorPolicy.php
```php
<?php

namespace App\Policies;

use App\Models\PedidoVendedor;
use App\Models\Usuario;
use App\Models\Vendedor;

class PedidoVendedorPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        return $this->esAdministrador($usuario)
            || $usuario->vendedor()->exists();
    }

    public function view(
        Usuario $usuario,
        PedidoVendedor $pedidoVendedor
    ): bool {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        return $this->esAdministrador($usuario)
            || $pedidoVendedor->vendedor?->id_usuario === $usuario->id_usuario;
    }

    public function update(
        Usuario $usuario,
        PedidoVendedor $pedidoVendedor
    ): bool {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        $vendedor = $pedidoVendedor->vendedor;

        return $vendedor !== null
            && (int) $vendedor->id_usuario === (int) $usuario->id_usuario
            && $this->puedeOperarComercialmente($vendedor);
    }

    /**
     * Comprobar si el vendedor puede responder solicitudes.
     */
    private function puedeOperarComercialmente(Vendedor $vendedor): bool
    {
        return $vendedor->estado === 'activo'
            && ! $vendedor->inhabilitado_permanentemente
            && (
                $vendedor->suspendido_hasta === null
                || ! $vendedor->suspendido_hasta->isFuture()
            );
    }

    private function esAdministrador(Usuario $usuario): bool
    {
        return $usuario->roles()
            ->where('roles.nombre', 'administrador')
            ->exists();
    }
}

```

## ARCHIVO: app\Policies\ProductoPolicy.php
```php
<?php

namespace App\Policies;

use App\Models\Producto;
use App\Models\Usuario;
use App\Models\Vendedor;

class ProductoPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->activo && $usuario->eliminado_en === null;
    }

    public function view(Usuario $usuario, Producto $producto): bool
    {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        return (bool) $producto->activo
            || $this->esAdministrador($usuario)
            || $producto->vendedor?->id_usuario === $usuario->id_usuario;
    }

    public function create(Usuario $usuario): bool
    {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        $vendedor = $usuario->vendedor()->first();

        return $vendedor !== null
            && $this->puedeOperarComercialmente($vendedor);
    }

    public function update(Usuario $usuario, Producto $producto): bool
    {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        $vendedor = $producto->vendedor;

        return $vendedor !== null
            && (int) $vendedor->id_usuario === (int) $usuario->id_usuario
            && $this->puedeOperarComercialmente($vendedor);
    }

    public function delete(Usuario $usuario, Producto $producto): bool
    {
        return $this->update($usuario, $producto);
    }

    /**
     * Comprobar si el vendedor puede realizar operaciones comerciales.
     */
    private function puedeOperarComercialmente(Vendedor $vendedor): bool
    {
        return $vendedor->estado === 'activo'
            && ! $vendedor->inhabilitado_permanentemente
            && (
                $vendedor->suspendido_hasta === null
                || ! $vendedor->suspendido_hasta->isFuture()
            );
    }

    private function esAdministrador(Usuario $usuario): bool
    {
        return $usuario->roles()
            ->where('roles.nombre', 'administrador')
            ->exists();
    }
}

```

## ARCHIVO: app\Providers\AppServiceProvider.php
```php
<?php

namespace App\Providers;

use Carbon\CarbonImmutable;
use Illuminate\Support\Facades\Date;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\ServiceProvider;
use Illuminate\Validation\Rules\Password;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        $this->configureDefaults();
    }

    /**
     * Configure default behaviors for production-ready applications.
     */
    protected function configureDefaults(): void
    {
        Date::use(CarbonImmutable::class);

        DB::prohibitDestructiveCommands(
            app()->isProduction(),
        );

        Password::defaults(fn (): ?Password => app()->isProduction()
            ? Password::min(12)
                ->mixedCase()
                ->letters()
                ->numbers()
                ->symbols()
                ->uncompromised()
            : null,
        );
    }
}

```

## ARCHIVO: app\Providers\FortifyServiceProvider.php
```php
<?php

namespace App\Providers;

use App\Actions\Fortify\CreateNewUser;
use App\Actions\Fortify\ResetUserPassword;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Support\ServiceProvider;
use Illuminate\Support\Str;
use Laravel\Fortify\Fortify;
use App\Models\Usuario;
use Illuminate\Support\Facades\Hash;

class FortifyServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        //
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        Fortify::authenticateUsing(function (Request $request) {
            $usuario = Usuario::query()
                ->where('correo', $request->input('correo'))
                ->first();

            if (! $usuario || ! $usuario->activo || $usuario->eliminado_en !== null) {
                return null;
            }

            if (! Hash::check(
                $request->input('password'),
                $usuario->contrasena
            )) {
                return null;
            }

            return $usuario;
        });

        $this->configureActions();
        $this->configureViews();
        $this->configureRateLimiting();
    }

    /**
     * Configure Fortify actions.
     */
    private function configureActions(): void
    {
        Fortify::resetUserPasswordsUsing(ResetUserPassword::class);
        Fortify::createUsersUsing(CreateNewUser::class);
    }

    /**
     * Configure Fortify views.
     */
    private function configureViews(): void
    {
        Fortify::loginView(fn () => view('pages::auth.login'));
        Fortify::verifyEmailView(fn () => view('pages::auth.verify-email'));
        Fortify::twoFactorChallengeView(fn () => view('pages::auth.two-factor-challenge'));
        Fortify::confirmPasswordView(fn () => view('pages::auth.confirm-password'));
        Fortify::registerView(fn () => view('pages::auth.register'));
        Fortify::resetPasswordView(fn () => view('pages::auth.reset-password'));
        Fortify::requestPasswordResetLinkView(fn () => view('pages::auth.forgot-password'));
    }

    /**
     * Configure rate limiting.
     */
    private function configureRateLimiting(): void
    {
        RateLimiter::for('two-factor', function (Request $request) {
            return Limit::perMinute(5)->by($request->session()->get('login.id'));
        });

        RateLimiter::for('login', function (Request $request) {
            $throttleKey = Str::transliterate(Str::lower($request->input(Fortify::username())).'|'.$request->ip());

            return Limit::perMinute(5)->by($throttleKey);
        });

        RateLimiter::for('passkeys', function (Request $request) {
            $credentialId = $request->input('credential.id');

            return Limit::perMinute(10)->by(
                ($credentialId ?: $request->session()->getId()).'|'.$request->ip(),
            );
        });
    }
}

```

## ARCHIVO: app\Http\Middleware\VerificarCuentaActiva.php
```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VerificarCuentaActiva
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = Auth::user();
        $cuentaActualizada = $usuario?->fresh();

        if (
            ! $cuentaActualizada
            || ! $cuentaActualizada->activo
            || $cuentaActualizada->eliminado_en !== null
        ) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'correo' => 'Tu cuenta no estÃ¡ disponible para iniciar sesiÃ³n.',
                ]);
        }

        return $next($request);
    }
}

```

## ARCHIVO: app\Http\Middleware\VerificarRol.php
```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarRol
{
    /**
     * Comprobar que el usuario tenga alguno de los roles requeridos.
     */
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {
        $usuario = $request->user();

        if (! $usuario || empty($roles)) {
            abort(403, 'No tienes autorizaciÃ³n para realizar esta acciÃ³n.');
        }

        $tieneRol = $usuario->roles()
            ->whereIn('roles.nombre', $roles)
            ->exists();

        if (! $tieneRol) {
            abort(403, 'No tienes el rol necesario para acceder a este recurso.');
        }

        return $next($request);
    }
}

```

## ARCHIVO: bootstrap\app.php
```php
<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;
use App\Http\Middleware\VerificarCuentaActiva;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        $middleware->alias([
            'cuenta.activa' => \App\Http\Middleware\VerificarCuentaActiva::class,
            'rol' => \App\Http\Middleware\VerificarRol::class,
        ]);
    })


    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->expectsJson(),
        );
    })->create();

```

# 5. CONTROLADORES Y RUTAS

## ARCHIVO: app\Http\Controllers\Controller.php
```php
<?php

namespace App\Http\Controllers;

abstract class Controller
{
    //
}

```

## ARCHIVO: routes\web.php
```php
<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

/**Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});**/

Route::middleware(['auth', 'cuenta.activa', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';

```

## ARCHIVO NO ENCONTRADO: routes/api.php

## ARCHIVO: routes\console.php
```php
<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;


Schedule::command('pedidos:procesar-vencidos')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('publicaciones:reactivar-pausadas')
    ->everyMinute()
    ->withoutOverlapping();


Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

```

# 6. MODELOS

## ARCHIVO: app\Models\Usuario.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;


class Usuario extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * Tabla asociada al modelo.
     */
    protected $table = 'usuarios';

    /**
     * Clave primaria personalizada.
     */
    protected $primaryKey = 'id_usuario';

    /**
     * Campos que se pueden asignar masivamente.
     */
    protected $fillable = [
        'nombre',
        'apellidos',
        'correo',
        'contrasena',
        'activo',
    ];

    /**
     * Campos que no deben exponerse.
     */
    protected $hidden = [
        'contrasena',
    ];

    /**
     * Conversiones de atributos.
     */
    protected function casts(): array
    {
        return [
            'correo_verificado_en' => 'datetime',
            'eliminado_en' => 'datetime',
            'contrasena' => 'hashed',
            'activo' => 'boolean',
        ];
    }




    /**
     * Nombre completo del usuario.
     */
    public function getNameAttribute(): string
    {
        return trim($this->nombre . ' ' . $this->apellidos);
    }

    /**
     * Correo electrÃ³nico del usuario.
     */
    public function getEmailAttribute(): string
    {
        return $this->correo;
    }

    /**
     * Obtener las iniciales del usuario.
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1) . Str::substr($initials, -1)
            : $initials;
    }

    /**
     * Nombre de la columna que almacena la contraseÃ±a.
     */
    public function getAuthPasswordName(): string
    {
        return 'contrasena';
    }

    /**
     * Nombre del atributo utilizado para recuperar contraseÃ±as.
     */
    public function getEmailForPasswordReset(): string
    {
        return $this->correo;
    }

    /**
     * DirecciÃ³n de correo utilizada para enviar notificaciones.
     */
    public function routeNotificationForMail($notification = null): string
    {
        return $this->correo;
    }

    /**
     * Roles que tiene asignados el usuario.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Rol::class,
            'usuario_roles',
            'id_usuario',
            'id_rol',
            'id_usuario',
            'id_rol'
        )->using(UsuarioRol::class);
    }

    /**
     * Perfil de vendedor asociado al usuario.
     */
    public function vendedor(): HasOne
    {
        return $this->hasOne(
            Vendedor::class,
            'id_usuario',
            'id_usuario'
        );
    }

    /**
     * Productos guardados en favoritos por el usuario.
     */
    public function productosFavoritos(): BelongsToMany
    {
        return $this->belongsToMany(
            Producto::class,
            'favoritos',
            'id_usuario',
            'id_producto',
            'id_usuario',
            'id_producto'
        )
            ->using(Favorito::class)
            ->withPivot('created_at');

    }


    /**
     * Carritos pertenecientes al usuario.
     */
    public function carritos(): HasMany
    {
        return $this->hasMany(
            Carrito::class,
            'id_usuario',
            'id_usuario'
        );
    }

    /**
     * Pedidos realizados por el usuario como comprador.
     */
    public function pedidos(): HasMany
    {
        return $this->hasMany(
            Pedido::class,
            'id_comprador',
            'id_usuario'
        );
    }

    /**
     * Registros de historial en los que el usuario fue responsable.
     */
    public function historialesEstadosResponsable(): HasMany
    {
        return $this->hasMany(
            HistorialEstadoPedido::class,
            'id_usuario_responsable',
            'id_usuario'
        );
    }

    /**
     * Notificaciones recibidas por el usuario.
     */
    public function notificaciones(): HasMany
    {
        return $this->hasMany(
            Notificacion::class,
            'id_usuario',
            'id_usuario'
        );
    }

}

```

## ARCHIVO: app\Models\Rol.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Rol extends Model
{
    protected $table = 'roles';

    protected $primaryKey = 'id_rol';

    protected $fillable = [
        'nombre',
        'descripcion',
    ];

    /*** Usuarios que tienen asignado este rol.*/
    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(
            Usuario::class,
            'usuario_roles',
            'id_rol',
            'id_usuario',
            'id_rol',
            'id_usuario'
        )->using(UsuarioRol::class);
    }
}

```

## ARCHIVO: app\Models\Vendedor.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendedor extends Model
{
    protected $table = 'vendedores';

    protected $primaryKey = 'id_vendedor';

    protected $fillable = [
        'id_usuario',
        'nombre_comercial',
        'descripcion',
        'telefono_contacto',
        'estado',
        'suspendido_hasta',
        'inhabilitado_permanentemente',
    ];

    protected function casts(): array
    {
        return [
            'suspendido_hasta' => 'datetime',
            'inhabilitado_permanentemente' => 'boolean',
        ];
    }


    /**
     * Usuario propietario del perfil de vendedor.
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(
            Usuario::class,
            'id_usuario',
            'id_usuario'
        );
    }

    /**
     * Productos publicados por el vendedor.
     */
    public function productos(): HasMany
    {
        return $this->hasMany(
            Producto::class,
            'id_vendedor',
            'id_vendedor'
        );
    }

    /**
     * Solicitudes de compra recibidas por el vendedor.
     */
    public function pedidosVendedor(): HasMany
    {
        return $this->hasMany(
            PedidoVendedor::class,
            'id_vendedor',
            'id_vendedor'
        );
    }

}

```

## ARCHIVO: app\Models\Producto.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;


class Producto extends Model
{
    protected $table = 'productos';

    protected $primaryKey = 'id_producto';

    protected $fillable = [
        'id_vendedor',
        'id_categoria',
        'nombre',
        'descripcion',
        'precio',
        'imagen_principal',
        'imagen_2',
        'imagen_3',
        'imagen_4',
        'imagen_5',
        'imagen_6',
        'imagen_7',
        'video',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'activo' => 'boolean',
            'pausada_hasta' => 'datetime',
        ];
    }

    /**
     * CategorÃ­a a la que pertenece el producto.
     */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(
            Categoria::class,
            'id_categoria',
            'id_categoria'
        );
    }

    /**
     * Vendedor propietario del producto.
     */
    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(
            Vendedor::class,
            'id_vendedor',
            'id_vendedor'
        );
    }

    /**
     * Inventario asociado al producto.
     */
    public function inventario(): HasOne
    {
        return $this->hasOne(
            Inventario::class,
            'id_producto',
            'id_producto'
        );
    }

    /**
     * Usuarios que tienen este producto en favoritos.
     */
    public function usuariosQueLoMarcaronFavorito(): BelongsToMany
    {
        return $this->belongsToMany(
            Usuario::class,
            'favoritos',
            'id_producto',
            'id_usuario',
            'id_producto',
            'id_usuario'
        )
            ->using(Favorito::class)
            ->withPivot('created_at');
    }


    /**
     * ArtÃ­culos de carrito que hacen referencia a este producto.
     */
    public function itemsCarrito(): HasMany
    {
        return $this->hasMany(
            ItemCarrito::class,
            'id_producto',
            'id_producto'
        );
    }

    /**
     * Detalles de solicitudes en los que aparece este producto.
     */
    public function detallesPedido(): HasMany
    {
        return $this->hasMany(
            DetallePedido::class,
            'id_producto',
            'id_producto'
        );
    }

    /**
     * Historial de respuestas de pedidos relacionados con este producto.
     */
    public function historialRespuestasPedido(): HasManyThrough
    {
        return $this->hasManyThrough(
            HistorialRespuestaProducto::class,
            DetallePedido::class,
            'id_producto',
            'id_detalle_pedido',
            'id_producto',
            'id_detalle_pedido'
        );
    }





}

```

## ARCHIVO: app\Models\Categoria.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categoria extends Model
{
    protected $table = 'categorias';

    protected $primaryKey = 'id_categoria';

    protected $fillable = [
        'nombre',
        'descripcion',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
        ];
    }

    /*** Productos pertenecientes a esta categorÃ­a.*/
    public function productos(): HasMany
    {
        return $this->hasMany(
            Producto::class,
            'id_categoria',
            'id_categoria'
        );
    }
}

```

## ARCHIVO: app\Models\Inventario.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inventario extends Model
{
    protected $table = 'inventarios';

    protected $primaryKey = 'id_inventario';

    public const CREATED_AT = null;

    protected $fillable = [
        'id_producto',
        'stock_fisico',
        'stock_reservado',
    ];

    protected function casts(): array
    {
        return [
            'stock_fisico' => 'integer',
            'stock_reservado' => 'integer',
        ];
    }

    /**
     * Calcula las unidades disponibles para venta.
     */
    protected function stockDisponible(): Attribute
    {
        return Attribute::make(
            get: fn (): int => $this->stock_fisico - $this->stock_reservado
        );
    }

    /**
     * Producto al que pertenece este inventario.
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(
            Producto::class,
            'id_producto',
            'id_producto'
        );
    }
}

```

## ARCHIVO: app\Models\Carrito.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Carrito extends Model
{
    protected $table = 'carritos';

    protected $primaryKey = 'id_carrito';

    protected $fillable = [
        'id_usuario',
        'estado',
    ];


    /*** Usuario propietario del carrito.*/
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(
            Usuario::class,
            'id_usuario',
            'id_usuario'
        );
    }

    /*** ArtÃ­culos que contiene el carrito.*/
    public function items(): HasMany
    {
        return $this->hasMany(
            ItemCarrito::class,
            'id_carrito',
            'id_carrito'
        );
    }
}

```

## ARCHIVO: app\Models\ItemCarrito.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemCarrito extends Model
{
    protected $table = 'items_carrito';

    protected $primaryKey = 'id_item_carrito';

    protected $fillable = [
        'id_carrito',
        'id_producto',
        'cantidad',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
        ];
    }

    /**
     * Carrito al que pertenece el artÃ­culo.
     */
    public function carrito(): BelongsTo
    {
        return $this->belongsTo(
            Carrito::class,
            'id_carrito',
            'id_carrito'
        );
    }

    /**
     * Producto agregado al carrito.
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(
            Producto::class,
            'id_producto',
            'id_producto'
        );
    }
}

```

## ARCHIVO: app\Models\Pedido.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pedido extends Model
{
    protected $table = 'pedidos';

    protected $primaryKey = 'id_pedido';

    protected $fillable = [
        'id_comprador',
        'fecha_solicitud',
        'total_referencia',
        'estado_general',
    ];

    protected function casts(): array
    {
        return [
            'fecha_solicitud' => 'datetime',
            'total_referencia' => 'decimal:2',
        ];
    }

    /**
     * Comprador que realizÃ³ el pedido.
     */
    public function comprador(): BelongsTo
    {
        return $this->belongsTo(
            Usuario::class,
            'id_comprador',
            'id_usuario'
        );
    }

    /**
     * Solicitudes individuales generadas para los vendedores.
     */
    public function pedidosVendedor(): HasMany
    {
        return $this->hasMany(
            PedidoVendedor::class,
            'id_pedido',
            'id_pedido'
        );
    }
}

```

## ARCHIVO: app\Models\PedidoVendedor.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PedidoVendedor extends Model
{
    protected $table = 'pedidos_vendedor';

    protected $primaryKey = 'id_pedido_vendedor';

    protected $fillable = [
        'id_pedido',
        'id_vendedor',
        'subtotal_referencia',
        'estado',
        'fecha_respuesta',
        'fecha_limite_respuesta',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_referencia' => 'decimal:2',
            'fecha_respuesta' => 'datetime',
            'fecha_limite_respuesta' => 'datetime',
        ];
    }

    /**
     * Pedido general al que pertenece esta solicitud.
     */
    public function pedido(): BelongsTo
    {
        return $this->belongsTo(
            Pedido::class,
            'id_pedido',
            'id_pedido'
        );
    }

    /**
     * Vendedor que recibe esta solicitud.
     */
    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(
            Vendedor::class,
            'id_vendedor',
            'id_vendedor'
        );
    }

    /**
     * Detalles de productos incluidos en esta solicitud.
     */
    public function detalles(): HasMany
    {
        return $this->hasMany(
            DetallePedido::class,
            'id_pedido_vendedor',
            'id_pedido_vendedor'
        );
    }

    /**
     * Historial de cambios de estado de esta solicitud.
     */
    public function historialEstados(): HasMany
    {
        return $this->hasMany(
            HistorialEstadoPedido::class,
            'id_pedido_vendedor',
            'id_pedido_vendedor'
        );
    }

    /**
     * Notificaciones relacionadas con esta solicitud.
     */
    public function notificaciones(): HasMany
    {
        return $this->hasMany(
            Notificacion::class,
            'id_pedido_vendedor',
            'id_pedido_vendedor'
        );
    }

}

```

## ARCHIVO NO ENCONTRADO: app\Models\DetallePedidoVendedor.php

## ARCHIVO: app\Models\Notificacion.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notificacion extends Model
{
    protected $table = 'notificaciones';

    protected $primaryKey = 'id_notificacion';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_usuario',
        'id_pedido_vendedor',
        'id_detalle_pedido',
        'tipo',
        'mensaje',
        'leida',
        'fecha_lectura',
    ];

    protected function casts(): array
    {
        return [
            'leida' => 'boolean',
            'fecha_lectura' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Usuario que recibe la notificaciÃ³n.
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(
            Usuario::class,
            'id_usuario',
            'id_usuario'
        );
    }

    /**
     * Solicitud de vendedor relacionada con la notificaciÃ³n.
     */
    public function pedidoVendedor(): BelongsTo
    {
        return $this->belongsTo(
            PedidoVendedor::class,
            'id_pedido_vendedor',
            'id_pedido_vendedor'
        );
    }

    /**
     * Producto especÃ­fico al que hace referencia la notificaciÃ³n.
     */
    public function detallePedido(): BelongsTo
    {
        return $this->belongsTo(
            DetallePedido::class,
            'id_detalle_pedido',
            'id_detalle_pedido'
        );
    }
}

```

## ARCHIVO NO ENCONTRADO: app\Models\IncidenteVendedor.php

## ARCHIVO: app\Models\HistorialEstadoPedido.php
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistorialEstadoPedido extends Model
{
    protected $table = 'historial_estados_pedido';

    protected $primaryKey = 'id_historial';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_pedido_vendedor',
        'estado',
        'comentario',
        'fecha_cambio',
        'id_usuario_responsable',
    ];

    protected function casts(): array
    {
        return [
            'fecha_cambio' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Solicitud del vendedor cuyo estado se modificÃ³.
     */
    public function pedidoVendedor(): BelongsTo
    {
        return $this->belongsTo(
            PedidoVendedor::class,
            'id_pedido_vendedor',
            'id_pedido_vendedor'
        );
    }

    /**
     * Usuario responsable del cambio de estado.
     *
     * Puede ser null si el usuario fue eliminado.
     */
    public function usuarioResponsable(): BelongsTo
    {
        return $this->belongsTo(
            Usuario::class,
            'id_usuario_responsable',
            'id_usuario'
        );
    }
}

```

# 7. FACTORIES Y SEEDERS

## ARCHIVO: database\factories\UserFactory.php
```php
<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
}

```

## ARCHIVO: database\factories\UsuarioFactory.php
```php
<?php

namespace Database\Factories;

use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Usuario>
 */
class UsuarioFactory extends Factory
{
    protected $model = Usuario::class;

    public function definition(): array
    {
        return [
            'nombre' => fake()->firstName(),
            'apellidos' => fake()->lastName(),
            'correo' => fake()->unique()->safeEmail(),
            'contrasena' => 'password',
            'activo' => true,
        ];
    }
}
```

## ARCHIVO: database\seeders\DatabaseSeeder.php
```php
<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    /**
     * Ejecutar los seeders principales de TecnoMercado.
     */
    public function run(): void
    {
        $this->call([
            RolSeeder::class,
        ]);
    }
}

```

## ARCHIVO: database\seeders\RolSeeder.php
```php
<?php

namespace Database\Seeders;

use App\Models\Rol;
use Illuminate\Database\Seeder;

class RolSeeder extends Seeder
{
    /**
     * Registrar los roles iniciales de TecnoMercado.
     */
    public function run(): void
    {
        $roles = [
            [
                'nombre' => 'comprador',
                'descripcion' => 'Usuario que puede explorar productos y solicitar compras.',
            ],
            [
                'nombre' => 'vendedor',
                'descripcion' => 'Usuario que puede publicar y administrar sus productos.',
            ],
            [
                'nombre' => 'administrador',
                'descripcion' => 'Usuario autorizado para administrar la plataforma.',
            ],
        ];

        foreach ($roles as $datos) {
            Rol::updateOrCreate(
                ['nombre' => $datos['nombre']],
                ['descripcion' => $datos['descripcion']]
            );
        }
    }
}

```

# 8. PRUEBAS EXISTENTES - SOLO INSPECCION

## ARCHIVO: tests\Feature\Services\CarritoServiceTest.php
```php
<?php

use App\Models\Carrito;
use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Usuario;
use App\Services\CarritoService;
use App\Services\ProductoService;
use App\Services\UsuarioService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;


uses(DatabaseTransactions::class);

/*
|--------------------------------------------------------------------------
| Funciones auxiliares para las pruebas del carrito
|--------------------------------------------------------------------------
*/

function crearUsuarioParaCarritoTest(): Usuario
{
    $usuario = Usuario::factory()->create();

    Carrito::create([
        'id_usuario' => $usuario->id_usuario,
        'estado' => 'activo',
    ]);

    return $usuario;
}

function crearVendedorParaCarritoTest(): Usuario
{
    $usuario = crearUsuarioParaCarritoTest();

    app(UsuarioService::class)->convertirEnVendedor(
        $usuario,
        'Tienda para pruebas de carrito'
    );

    return $usuario;
}

function crearProductoParaCarritoTest(
    Usuario $usuario,
    float $precio = 150.00,
    int $stockInicial = 10
): Producto {
    $categoria = Categoria::create([
        'nombre' => fake()->unique()->word(),
        'descripcion' => 'CategorÃ­a para pruebas de carrito',
        'activa' => true,
    ]);

    return app(ProductoService::class)->crear($usuario, [
        'id_categoria' => $categoria->id_categoria,
        'nombre' => 'Producto para pruebas de carrito',
        'descripcion' => 'Producto utilizado en pruebas automatizadas',
        'precio' => $precio,
        'stock_fisico' => $stockInicial,
    ]);
}

/*
|--------------------------------------------------------------------------
| Consultar carrito
|--------------------------------------------------------------------------
*/

test('un usuario puede consultar su carrito permanente', function () {
    $usuario = crearUsuarioParaCarritoTest();

    $carrito = app(CarritoService::class)->consultar($usuario);

    expect($carrito)
        ->toBeInstanceOf(Carrito::class)
        ->and($carrito->id_usuario)->toBe($usuario->id_usuario)
        ->and($carrito->estado)->toBe('activo')
        ->and($carrito->items)->toHaveCount(0);
});

test('consultar el carrito carga las relaciones de sus productos', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor);

    app(CarritoService::class)->agregar(
        $usuario,
        $producto->id_producto,
        2
    );

    $carrito = app(CarritoService::class)->consultar($usuario);

    $item = $carrito->items->first();

    expect($item->relationLoaded('producto'))->toBeTrue()
        ->and($item->producto->relationLoaded('categoria'))->toBeTrue()
        ->and($item->producto->relationLoaded('vendedor'))->toBeTrue()
        ->and($item->producto->relationLoaded('inventario'))->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| Agregar productos
|--------------------------------------------------------------------------
*/

test('un usuario puede agregar un producto al carrito', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor, 150.00, 10);

    $item = app(CarritoService::class)->agregar(
        $usuario,
        $producto->id_producto,
        3
    );

    expect($item->cantidad)->toBe(3)
        ->and($item->id_producto)->toBe($producto->id_producto)
        ->and($usuario->carritos()->first()->items)->toHaveCount(1);
});

test('agregar un producto existente incrementa su cantidad', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor, 150.00, 10);

    $servicio = app(CarritoService::class);

    $servicio->agregar($usuario, $producto->id_producto, 2);
    $item = $servicio->agregar($usuario, $producto->id_producto, 3);

    expect($item->cantidad)->toBe(5)
        ->and($usuario->carritos()->first()->items)->toHaveCount(1);
});

test('agregar productos no modifica ni reserva el inventario', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor, 150.00, 10);

    app(CarritoService::class)->agregar(
        $usuario,
        $producto->id_producto,
        4
    );

    $inventario = $producto->inventario()->firstOrFail();

    expect($inventario->stock_fisico)->toBe(10)
        ->and($inventario->stock_reservado)->toBe(0);
});

test('no se puede agregar un producto inactivo', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor);

    $producto->update([
        'activo' => false,
    ]);

    expect(fn () => app(CarritoService::class)->agregar(
        $usuario,
        $producto->id_producto,
        1
    ))->toThrow(ModelNotFoundException::class);
});

test('no se puede agregar una cantidad superior al stock disponible', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor, 150.00, 10);

    expect(fn () => app(CarritoService::class)->agregar(
        $usuario,
        $producto->id_producto,
        11
    ))->toThrow(ValidationException::class);
});

test('al agregar se considera el stock reservado', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor, 150.00, 10);

    $producto->inventario->update([
        'stock_reservado' => 5,
    ]);

    expect(fn () => app(CarritoService::class)->agregar(
        $usuario,
        $producto->id_producto,
        6
    ))->toThrow(ValidationException::class);
});

test('no se puede agregar una cantidad igual a cero', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor);

    expect(fn () => app(CarritoService::class)->agregar(
        $usuario,
        $producto->id_producto,
        0
    ))->toThrow(ValidationException::class);
});

/*
|--------------------------------------------------------------------------
| Actualizar cantidades
|--------------------------------------------------------------------------
*/

test('un usuario puede actualizar la cantidad de un producto', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor, 150.00, 10);

    $servicio = app(CarritoService::class);

    $servicio->agregar($usuario, $producto->id_producto, 2);

    $item = $servicio->actualizarCantidad(
        $usuario,
        $producto->id_producto,
        5
    );

    expect($item->cantidad)->toBe(5);
});

test('no se puede actualizar una cantidad superior al stock disponible', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor, 150.00, 10);

    $servicio = app(CarritoService::class);

    $servicio->agregar($usuario, $producto->id_producto, 2);

    expect(fn () => $servicio->actualizarCantidad(
        $usuario,
        $producto->id_producto,
        11
    ))->toThrow(ValidationException::class);

    $item = $usuario->carritos()->first()->items()->first();

    expect($item->cantidad)->toBe(2);
});

test('no se puede actualizar una cantidad igual a cero', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor);

    app(CarritoService::class)->agregar(
        $usuario,
        $producto->id_producto,
        2
    );

    expect(fn () => app(CarritoService::class)->actualizarCantidad(
        $usuario,
        $producto->id_producto,
        0
    ))->toThrow(ValidationException::class);
});

/*
|--------------------------------------------------------------------------
| Quitar productos
|--------------------------------------------------------------------------
*/

test('un usuario puede quitar un producto de su carrito', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor);

    $servicio = app(CarritoService::class);

    $servicio->agregar($usuario, $producto->id_producto, 2);

    $resultado = $servicio->quitar(
        $usuario,
        $producto->id_producto
    );

    expect($resultado)->toBeTrue()
        ->and($usuario->carritos()->first()->items)->toHaveCount(0);
});

test('quitar devuelve false cuando el producto no existe en el carrito', function () {
    $usuario = crearUsuarioParaCarritoTest();

    $resultado = app(CarritoService::class)->quitar(
        $usuario,
        999999
    );

    expect($resultado)->toBeFalse();
});

/*
|--------------------------------------------------------------------------
| Vaciar carrito
|--------------------------------------------------------------------------
*/

test('un usuario puede vaciar su carrito sin eliminarlo', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $productoUno = crearProductoParaCarritoTest($vendedor);
    $productoDos = crearProductoParaCarritoTest($vendedor);

    $servicio = app(CarritoService::class);

    $servicio->agregar($usuario, $productoUno->id_producto, 2);
    $servicio->agregar($usuario, $productoDos->id_producto, 3);

    $carritoOriginal = $usuario->carritos()->firstOrFail();

    $cantidadEliminada = $servicio->vaciar($usuario);

    $carrito = $usuario->carritos()->firstOrFail();

    expect($cantidadEliminada)->toBe(2)
        ->and($carrito->id_carrito)->toBe($carritoOriginal->id_carrito)
        ->and($carrito->items()->count())->toBe(0);
});

/*
|--------------------------------------------------------------------------
| Calcular total
|--------------------------------------------------------------------------
*/

test('el total del carrito se calcula correctamente', function () {
    $usuario = crearUsuarioParaCarritoTest();

    $vendedorUno = crearVendedorParaCarritoTest();
    $vendedorDos = crearVendedorParaCarritoTest();

    $productoUno = crearProductoParaCarritoTest(
        $vendedorUno,
        150.00,
        10
    );

    $productoDos = crearProductoParaCarritoTest(
        $vendedorDos,
        25.50,
        10
    );

    $servicio = app(CarritoService::class);

    $servicio->agregar($usuario, $productoUno->id_producto, 2);
    $servicio->agregar($usuario, $productoDos->id_producto, 3);

    $total = $servicio->calcularTotal($usuario);

    expect($total)->toBe('376.50');
});

/*
|--------------------------------------------------------------------------
| Cuenta y consistencia del carrito
|--------------------------------------------------------------------------
*/

test('una cuenta inactiva no puede consultar su carrito', function () {
    $usuario = crearUsuarioParaCarritoTest();

    $usuario->activo = false;
    $usuario->save();

    expect(fn () => app(CarritoService::class)->consultar(
        $usuario
    ))->toThrow(AuthorizationException::class);
});

test('una cuenta inactiva no puede agregar productos al carrito', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor);

    $usuario->activo = false;
    $usuario->save();

    expect(fn () => app(CarritoService::class)->agregar(
        $usuario,
        $producto->id_producto,
        1
    ))->toThrow(AuthorizationException::class);
});

test('se genera una excepciÃ³n cuando el usuario no tiene carrito', function () {
    $usuario = Usuario::factory()->create();

    expect(fn () => app(CarritoService::class)->consultar(
        $usuario
    ))->toThrow(ModelNotFoundException::class);
});

test('se detecta cuando un usuario tiene carritos duplicados', function () {
    $usuario = crearUsuarioParaCarritoTest();

    Carrito::create([
        'id_usuario' => $usuario->id_usuario,
        'estado' => 'activo',
    ]);

    expect(fn () => app(CarritoService::class)->consultar(
        $usuario
    ))->toThrow(LogicException::class);
});

test('no se puede administrar un carrito que no estÃ¡ activo', function () {
    $usuario = crearUsuarioParaCarritoTest();

    $carrito = $usuario->carritos()->firstOrFail();

    $carrito->update([
        'estado' => 'inactivo',
    ]);

    expect(fn () => app(CarritoService::class)->consultar(
        $usuario
    ))->toThrow(AuthorizationException::class);
});

```

## ARCHIVO: tests\Feature\Services\CategoriaServiceTest.php
```php
<?php

use App\Models\Categoria;
use App\Services\CategoriaService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;

uses(DatabaseTransactions::class);

test('se pueden listar todas las categorias', function () {
    Categoria::create(['nombre' => 'Electronica']);
    Categoria::create(['nombre' => 'Ropa']);

    $categorias = app(CategoriaService::class)->listar();

    expect($categorias)->toHaveCount(2);
});

test('se pueden listar solamente las categorias activas', function () {
    Categoria::create([
        'nombre' => 'Electronica',
        'activa' => true,
    ]);

    Categoria::create([
        'nombre' => 'Ropa',
        'activa' => false,
    ]);

    $categorias = app(CategoriaService::class)->listar(true);

    expect($categorias)->toHaveCount(1)
        ->and($categorias->first()->nombre)->toBe('Electronica');
});

test('se puede consultar una categoria existente', function () {
    $categoria = Categoria::create([
        'nombre' => 'Electronica',
    ]);

    $resultado = app(CategoriaService::class)
        ->obtener($categoria->id_categoria);

    expect($resultado->nombre)->toBe('Electronica');
});

test('no se puede consultar una categoria inexistente', function () {
    expect(fn () => app(CategoriaService::class)->obtener(999999))
        ->toThrow(ModelNotFoundException::class);
});

test('se puede crear una categoria', function () {
    $categoria = app(CategoriaService::class)->crear([
        'nombre' => 'Electronica',
        'descripcion' => 'Productos electronicos',
    ]);

    expect($categoria->nombre)->toBe('Electronica')
        ->and($categoria->descripcion)->toBe('Productos electronicos')
        ->and($categoria->activa)->toBeTrue();
});

test('no se permite crear categorias con nombres duplicados', function () {
    Categoria::create([
        'nombre' => 'Electronica',
    ]);

    expect(fn () => app(CategoriaService::class)->crear([
        'nombre' => 'Electronica',
    ]))->toThrow(ValidationException::class);
});

test('se puede actualizar una categoria conservando su nombre', function () {
    $categoria = Categoria::create([
        'nombre' => 'Electronica',
        'descripcion' => 'Descripcion original',
    ]);

    $actualizada = app(CategoriaService::class)->actualizar(
        $categoria->id_categoria,
        [
            'nombre' => 'Electronica',
            'descripcion' => 'Descripcion actualizada',
        ]
    );

    expect($actualizada->nombre)->toBe('Electronica')
        ->and($actualizada->descripcion)->toBe('Descripcion actualizada');
});

test('la actualizacion no permite modificar campos protegidos', function () {
    $categoria = Categoria::create([
        'nombre' => 'Electronica',
        'activa' => true,
    ]);

    $actualizada = app(CategoriaService::class)->actualizar(
        $categoria->id_categoria,
        [
            'nombre' => 'Electronica',
            'descripcion' => 'Actualizada',
            'id_categoria' => 999999,
            'activa' => false,
        ]
    );

    expect($actualizada->id_categoria)->toBe($categoria->id_categoria)
        ->and($actualizada->activa)->toBeTrue();
});

test('se puede desactivar una categoria sin eliminarla', function () {
    $categoria = Categoria::create([
        'nombre' => 'Electronica',
    ]);

    $desactivada = app(CategoriaService::class)
        ->desactivar($categoria->id_categoria);

    expect($desactivada->activa)->toBeFalse()
        ->and(Categoria::whereKey($categoria->id_categoria)->exists())
        ->toBeTrue();
});

test('se puede reactivar una categoria', function () {
    $categoria = Categoria::create([
        'nombre' => 'Electronica',
        'activa' => false,
    ]);

    $reactivada = app(CategoriaService::class)
        ->reactivar($categoria->id_categoria);

    expect($reactivada->activa)->toBeTrue();
});

```

## ARCHIVO: tests\Feature\Services\FavoritoServiceTest.php
```php
<?php

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Usuario;
use App\Services\FavoritoService;
use App\Services\ProductoService;
use App\Services\UsuarioService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

/*
|--------------------------------------------------------------------------
| Funciones auxiliares
|--------------------------------------------------------------------------
*/

function crearUsuarioParaFavoritosTest(): Usuario
{
    return Usuario::factory()->create();
}

function crearVendedorParaFavoritosTest(): Usuario
{
    $usuario = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $usuario,
        'Tienda para favoritos'
    );

    return $usuario;
}

function crearProductoParaFavoritosTest(
    Usuario $vendedor,
    bool $activo = true
): Producto {
    $categoria = Categoria::create([
        'nombre' => fake()->unique()->word(),
        'descripcion' => 'Categoria para pruebas de favoritos',
        'activa' => true,
    ]);

    $producto = app(ProductoService::class)->crear($vendedor, [
        'id_categoria' => $categoria->id_categoria,
        'nombre' => 'Producto para favoritos',
        'descripcion' => 'Producto utilizado en pruebas',
        'precio' => 150.00,
        'stock_fisico' => 10,
    ]);

    if (! $activo) {
        $producto->update(['activo' => false]);
    }

    return $producto;
}

/*
|--------------------------------------------------------------------------
| Agregar favoritos
|--------------------------------------------------------------------------
*/

test('un usuario puede agregar un producto activo a favoritos', function () {
    $usuario = crearUsuarioParaFavoritosTest();
    $vendedor = crearVendedorParaFavoritosTest();

    $producto = crearProductoParaFavoritosTest($vendedor);

    $resultado = app(FavoritoService::class)->agregar(
        $usuario,
        $producto->id_producto
    );

    expect($resultado)->toBeInstanceOf(Producto::class)
        ->and($resultado->id_producto)->toBe($producto->id_producto)
        ->and($usuario->productosFavoritos()->count())->toBe(1);
});

test('agregar dos veces el mismo producto no genera duplicados', function () {
    $usuario = crearUsuarioParaFavoritosTest();
    $vendedor = crearVendedorParaFavoritosTest();

    $producto = crearProductoParaFavoritosTest($vendedor);

    $servicio = app(FavoritoService::class);

    $servicio->agregar($usuario, $producto->id_producto);
    $servicio->agregar($usuario, $producto->id_producto);

    expect($usuario->productosFavoritos()->count())->toBe(1);
});

test('no se puede agregar un producto inactivo a favoritos', function () {
    $usuario = crearUsuarioParaFavoritosTest();
    $vendedor = crearVendedorParaFavoritosTest();

    $producto = crearProductoParaFavoritosTest($vendedor, false);

    expect(fn () => app(FavoritoService::class)->agregar(
        $usuario,
        $producto->id_producto
    ))->toThrow(ModelNotFoundException::class);

    expect($usuario->productosFavoritos()->count())->toBe(0);
});

test('no se puede agregar un producto inexistente a favoritos', function () {
    $usuario = crearUsuarioParaFavoritosTest();

    expect(fn () => app(FavoritoService::class)->agregar(
        $usuario,
        999999
    ))->toThrow(ModelNotFoundException::class);
});

/*
|--------------------------------------------------------------------------
| Quitar favoritos
|--------------------------------------------------------------------------
*/

test('un usuario puede quitar un producto de favoritos', function () {
    $usuario = crearUsuarioParaFavoritosTest();
    $vendedor = crearVendedorParaFavoritosTest();

    $producto = crearProductoParaFavoritosTest($vendedor);

    $servicio = app(FavoritoService::class);

    $servicio->agregar($usuario, $producto->id_producto);

    $resultado = $servicio->quitar(
        $usuario,
        $producto->id_producto
    );

    expect($resultado)->toBeTrue()
        ->and($usuario->productosFavoritos()->count())->toBe(0);
});

test('quitar un producto que no estaba en favoritos devuelve false', function () {
    $usuario = crearUsuarioParaFavoritosTest();
    $vendedor = crearVendedorParaFavoritosTest();

    $producto = crearProductoParaFavoritosTest($vendedor);

    $resultado = app(FavoritoService::class)->quitar(
        $usuario,
        $producto->id_producto
    );

    expect($resultado)->toBeFalse()
        ->and($usuario->productosFavoritos()->count())->toBe(0);
});

/*
|--------------------------------------------------------------------------
| Consultar favoritos
|--------------------------------------------------------------------------
*/

test('un usuario puede consultar sus productos favoritos', function () {
    $usuario = crearUsuarioParaFavoritosTest();
    $vendedor = crearVendedorParaFavoritosTest();

    $producto1 = crearProductoParaFavoritosTest($vendedor);
    $producto2 = crearProductoParaFavoritosTest($vendedor);

    $servicio = app(FavoritoService::class);

    $servicio->agregar($usuario, $producto1->id_producto);
    $servicio->agregar($usuario, $producto2->id_producto);

    $favoritos = $servicio->listar($usuario);

    expect($favoritos)->toHaveCount(2)
        ->and($favoritos->pluck('id_producto')->all())
        ->toContain($producto1->id_producto, $producto2->id_producto);
});

test('la lista de favoritos no incluye productos desactivados', function () {
    $usuario = crearUsuarioParaFavoritosTest();
    $vendedor = crearVendedorParaFavoritosTest();

    $productoActivo = crearProductoParaFavoritosTest($vendedor);
    $productoDesactivado = crearProductoParaFavoritosTest($vendedor);

    $servicio = app(FavoritoService::class);

    $servicio->agregar($usuario, $productoActivo->id_producto);
    $servicio->agregar($usuario, $productoDesactivado->id_producto);

    $productoDesactivado->update(['activo' => false]);

    $favoritos = $servicio->listar($usuario);

    expect($favoritos)->toHaveCount(1)
        ->and($favoritos->first()->id_producto)
        ->toBe($productoActivo->id_producto);
});

test('los favoritos de un usuario no aparecen en la lista de otro', function () {
    $usuario1 = crearUsuarioParaFavoritosTest();
    $usuario2 = crearUsuarioParaFavoritosTest();
    $vendedor = crearVendedorParaFavoritosTest();

    $producto = crearProductoParaFavoritosTest($vendedor);

    $servicio = app(FavoritoService::class);

    $servicio->agregar($usuario1, $producto->id_producto);

    expect($servicio->listar($usuario1))->toHaveCount(1)
        ->and($servicio->listar($usuario2))->toHaveCount(0);
});

/*
|--------------------------------------------------------------------------
| Permisos de cuenta
|--------------------------------------------------------------------------
*/

test('una cuenta inactiva no puede agregar favoritos', function () {
    $usuario = crearUsuarioParaFavoritosTest();
    $vendedor = crearVendedorParaFavoritosTest();

    $producto = crearProductoParaFavoritosTest($vendedor);

    $usuario->activo = false;
    $usuario->save();

    expect(fn () => app(FavoritoService::class)->agregar(
        $usuario,
        $producto->id_producto
    ))->toThrow(AuthorizationException::class);
});

test('una cuenta inactiva no puede quitar favoritos', function () {
    $usuario = crearUsuarioParaFavoritosTest();
    $vendedor = crearVendedorParaFavoritosTest();

    $producto = crearProductoParaFavoritosTest($vendedor);

    $servicio = app(FavoritoService::class);

    $servicio->agregar($usuario, $producto->id_producto);

    $usuario->activo = false;
    $usuario->save();

    expect(fn () => $servicio->quitar(
        $usuario,
        $producto->id_producto
    ))->toThrow(AuthorizationException::class);
});

test('una cuenta inactiva no puede consultar favoritos', function () {
    $usuario = crearUsuarioParaFavoritosTest();

    $usuario->activo = false;
    $usuario->save();

    expect(fn () => app(FavoritoService::class)->listar(
        $usuario
    ))->toThrow(AuthorizationException::class);
});

```

## ARCHIVO: tests\Feature\Services\InventarioServiceTest.php
```php
<?php

use App\Models\Categoria;
use App\Models\Inventario;
use App\Models\Producto;
use App\Models\Usuario;
use App\Services\InventarioService;
use App\Services\ProductoService;
use App\Services\UsuarioService;
use App\Services\VendedorService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;

uses(DatabaseTransactions::class);

/*
|--------------------------------------------------------------------------
| Funciones auxiliares para las pruebas de inventario
|--------------------------------------------------------------------------
*/

function crearVendedorParaInventarioTest(): Usuario
{
    $usuario = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $usuario,
        'Tienda de inventario'
    );

    return $usuario;
}

function crearCategoriaParaInventarioTest(): Categoria
{
    return Categoria::create([
        'nombre' => fake()->unique()->word(),
        'descripcion' => 'Categoria para pruebas de inventario',
        'activa' => true,
    ]);
}

function crearProductoParaInventarioTest(
    Usuario $usuario,
    int $stockInicial = 10
): Producto {
    $categoria = crearCategoriaParaInventarioTest();

    return app(ProductoService::class)->crear($usuario, [
        'id_categoria' => $categoria->id_categoria,
        'nombre' => 'Producto para inventario',
        'descripcion' => 'Producto utilizado en pruebas',
        'precio' => 150.00,
        'stock_fisico' => $stockInicial,
    ]);
}

/*
|--------------------------------------------------------------------------
| Consultar inventario
|--------------------------------------------------------------------------
*/

test('un vendedor puede consultar el inventario de su producto', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario, 10);

    $inventario = app(InventarioService::class)->consultar(
        $usuario,
        $producto->id_producto
    );

    expect($inventario)->toBeInstanceOf(Inventario::class)
        ->and($inventario->stock_fisico)->toBe(10)
        ->and($inventario->stock_reservado)->toBe(0)
        ->and($inventario->stock_disponible)->toBe(10);
});

test('el stock disponible se calcula restando las unidades reservadas', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario, 20);

    $producto->inventario->update([
        'stock_reservado' => 5,
    ]);

    $inventario = app(InventarioService::class)->consultar(
        $usuario,
        $producto->id_producto
    );

    expect($inventario->stock_fisico)->toBe(20)
        ->and($inventario->stock_reservado)->toBe(5)
        ->and($inventario->stock_disponible)->toBe(15);
});

/*
|--------------------------------------------------------------------------
| Aumentar stock fÃ­sico
|--------------------------------------------------------------------------
*/

test('un vendedor puede aumentar el stock fÃ­sico de su producto', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario, 10);

    $inventario = app(InventarioService::class)->aumentarStock(
        $usuario,
        $producto->id_producto,
        5
    );

    expect($inventario->stock_fisico)->toBe(15)
        ->and($inventario->stock_reservado)->toBe(0)
        ->and($inventario->stock_disponible)->toBe(15);
});

test('aumentar el stock no modifica las unidades reservadas', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario, 20);

    $producto->inventario->update([
        'stock_reservado' => 5,
    ]);

    $inventario = app(InventarioService::class)->aumentarStock(
        $usuario,
        $producto->id_producto,
        10
    );

    expect($inventario->stock_fisico)->toBe(30)
        ->and($inventario->stock_reservado)->toBe(5)
        ->and($inventario->stock_disponible)->toBe(25);
});

/*
|--------------------------------------------------------------------------
| Reducir stock fÃ­sico
|--------------------------------------------------------------------------
*/

test('un vendedor puede reducir el stock disponible de su producto', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario, 20);

    $producto->inventario->update([
        'stock_reservado' => 5,
    ]);

    $inventario = app(InventarioService::class)->reducirStock(
        $usuario,
        $producto->id_producto,
        10
    );

    expect($inventario->stock_fisico)->toBe(10)
        ->and($inventario->stock_reservado)->toBe(5)
        ->and($inventario->stock_disponible)->toBe(5);
});

test('no se puede reducir el stock fÃ­sico por debajo del reservado', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario, 10);

    $producto->inventario->update([
        'stock_reservado' => 5,
    ]);

    expect(fn () => app(InventarioService::class)->reducirStock(
        $usuario,
        $producto->id_producto,
        6
    ))->toThrow(ValidationException::class);

    $inventario = $producto->inventario()->firstOrFail();

    expect($inventario->stock_fisico)->toBe(10)
        ->and($inventario->stock_reservado)->toBe(5);
});

/*
|--------------------------------------------------------------------------
| Actualizar stock fÃ­sico
|--------------------------------------------------------------------------
*/

test('un vendedor puede establecer una nueva cantidad de stock fÃ­sico', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario, 10);

    $inventario = app(InventarioService::class)->actualizarStockFisico(
        $usuario,
        $producto->id_producto,
        25
    );

    expect($inventario->stock_fisico)->toBe(25)
        ->and($inventario->stock_reservado)->toBe(0)
        ->and($inventario->stock_disponible)->toBe(25);
});

test('se puede actualizar el stock fÃ­sico hasta la cantidad reservada', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario, 20);

    $producto->inventario->update([
        'stock_reservado' => 5,
    ]);

    $inventario = app(InventarioService::class)->actualizarStockFisico(
        $usuario,
        $producto->id_producto,
        5
    );

    expect($inventario->stock_fisico)->toBe(5)
        ->and($inventario->stock_reservado)->toBe(5)
        ->and($inventario->stock_disponible)->toBe(0);
});

test('no se puede establecer un stock fÃ­sico menor al reservado', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario, 20);

    $producto->inventario->update([
        'stock_reservado' => 5,
    ]);

    expect(fn () => app(InventarioService::class)->actualizarStockFisico(
        $usuario,
        $producto->id_producto,
        4
    ))->toThrow(ValidationException::class);
});

/*
|--------------------------------------------------------------------------
| Validaciones de cantidades
|--------------------------------------------------------------------------
*/

test('no se puede aumentar el stock con una cantidad igual a cero', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario);

    expect(fn () => app(InventarioService::class)->aumentarStock(
        $usuario,
        $producto->id_producto,
        0
    ))->toThrow(ValidationException::class);
});

test('no se puede reducir el stock con una cantidad negativa', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario);

    expect(fn () => app(InventarioService::class)->reducirStock(
        $usuario,
        $producto->id_producto,
        -1
    ))->toThrow(ValidationException::class);
});

test('no se puede establecer un stock fÃ­sico negativo', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario);

    expect(fn () => app(InventarioService::class)->actualizarStockFisico(
        $usuario,
        $producto->id_producto,
        -1
    ))->toThrow(ValidationException::class);
});

/*
|--------------------------------------------------------------------------
| Propiedad y permisos
|--------------------------------------------------------------------------
*/

test('un vendedor no puede consultar el inventario de otro vendedor', function () {
    $propietario = crearVendedorParaInventarioTest();
    $otroVendedor = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($propietario);

    expect(fn () => app(InventarioService::class)->consultar(
        $otroVendedor,
        $producto->id_producto
    ))->toThrow(ModelNotFoundException::class);
});

test('un vendedor no puede modificar el inventario de otro vendedor', function () {
    $propietario = crearVendedorParaInventarioTest();
    $otroVendedor = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($propietario);

    expect(fn () => app(InventarioService::class)->aumentarStock(
        $otroVendedor,
        $producto->id_producto,
        5
    ))->toThrow(ModelNotFoundException::class);
});

test('una cuenta inactiva no puede administrar inventarios', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario);

    $usuario->activo = false;
    $usuario->save();

    expect(fn () => app(InventarioService::class)->consultar(
        $usuario,
        $producto->id_producto
    ))->toThrow(AuthorizationException::class);
});

test('un perfil de vendedor inactivo no puede modificar inventarios', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario);

    app(VendedorService::class)->desactivarPerfil($usuario);

    expect(fn () => app(InventarioService::class)->aumentarStock(
        $usuario,
        $producto->id_producto,
        5
    ))->toThrow(AuthorizationException::class);
});

```

## ARCHIVO: tests\Feature\Services\NotificacionServiceTest.php
```php
<?php

use App\Models\Notificacion;
use App\Models\Usuario;
use App\Services\NotificacionService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

test('registra y consulta notificaciones Ãºnicamente del usuario correspondiente', function () {
    $servicio = app(NotificacionService::class);

    $usuario = Usuario::factory()->create();
    $otroUsuario = Usuario::factory()->create();

    $primera = $servicio->registrar(
        $usuario,
        'pedido_actualizado',
        'Tu pedido fue actualizado.'
    );

    $segunda = $servicio->registrar(
        $usuario,
        'producto_rechazado',
        'Un producto fue rechazado.'
    );

    $servicio->registrar(
        $otroUsuario,
        'pedido_actualizado',
        'NotificaciÃ³n de otro usuario.'
    );

    $notificaciones = $servicio->obtenerNotificaciones($usuario);

    expect($primera->id_usuario)->toBe($usuario->id_usuario)
        ->and($primera->leida)->toBeFalse()
        ->and($notificaciones)->toHaveCount(2)
        ->and($notificaciones->pluck('id_notificacion')->all())
        ->toContain($primera->id_notificacion, $segunda->id_notificacion)
        ->and($servicio->contarNoLeidas($usuario))->toBe(2)
        ->and($servicio->obtenerNotificaciones($otroUsuario))->toHaveCount(1);
});

test('limita la cantidad de notificaciones consultadas', function () {
    $servicio = app(NotificacionService::class);
    $usuario = Usuario::factory()->create();

    for ($i = 1; $i <= 5; $i++) {
        $servicio->registrar(
            $usuario,
            'prueba',
            'NotificaciÃ³n '.$i
        );
    }

    expect($servicio->obtenerNotificaciones($usuario, 2))->toHaveCount(2)
        ->and($servicio->obtenerNotificaciones($usuario, 0))->toHaveCount(1)
        ->and($servicio->obtenerNotificaciones($usuario, 150))->toHaveCount(5);
});

test('marca una notificaciÃ³n propia como leÃ­da sin modificar las demÃ¡s', function () {
    $servicio = app(NotificacionService::class);

    $usuario = Usuario::factory()->create();
    $otroUsuario = Usuario::factory()->create();

    $notificacion = $servicio->registrar(
        $usuario,
        'pedido_actualizado',
        'Tu pedido fue actualizado.'
    );

    $notificacionAjena = $servicio->registrar(
        $otroUsuario,
        'pedido_actualizado',
        'NotificaciÃ³n privada.'
    );

    $resultado = $servicio->marcarComoLeida(
        $usuario,
        $notificacion->id_notificacion
    );

    expect($resultado->leida)->toBeTrue()
        ->and($resultado->fecha_lectura)->not->toBeNull()
        ->and($servicio->contarNoLeidas($usuario))->toBe(0)
        ->and($notificacionAjena->fresh()->leida)->toBeFalse();

    expect(fn () => $servicio->marcarComoLeida(
        $usuario,
        $notificacionAjena->id_notificacion
    ))->toThrow(ModelNotFoundException::class);
});

test('marca todas las notificaciones propias como leÃ­das', function () {
    $servicio = app(NotificacionService::class);

    $usuario = Usuario::factory()->create();
    $otroUsuario = Usuario::factory()->create();

    for ($i = 1; $i <= 3; $i++) {
        $servicio->registrar(
            $usuario,
            'prueba',
            'NotificaciÃ³n '.$i
        );
    }

    $notificacionAjena = $servicio->registrar(
        $otroUsuario,
        'prueba',
        'NotificaciÃ³n ajena.'
    );

    expect($servicio->marcarTodasComoLeidas($usuario))->toBe(3)
        ->and($servicio->contarNoLeidas($usuario))->toBe(0)
        ->and($notificacionAjena->fresh()->leida)->toBeFalse()
        ->and($servicio->marcarTodasComoLeidas($usuario))->toBe(0);
});
```

## ARCHIVO: tests\Feature\Services\PedidoServiceTest.php
```php
<?php

use App\Models\Carrito;
use App\Models\Categoria;
use App\Models\ItemCarrito;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Usuario;
use App\Services\PedidoService;
use App\Services\ProductoService;
use App\Services\UsuarioService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;

uses(DatabaseTransactions::class);

/*
|--------------------------------------------------------------------------
| Funciones auxiliares para las pruebas de pedidos
|--------------------------------------------------------------------------
*/

function crearCompradorParaPedidoTest(): Usuario
{
    $usuario = Usuario::factory()->create();

    app(UsuarioService::class)->asignarRol(
        $usuario,
        'comprador'
    );

    Carrito::create([
        'id_usuario' => $usuario->id_usuario,
        'estado' => 'activo',
    ]);

    return $usuario;
}

function crearVendedorParaPedidoTest(): Usuario
{
    $usuario = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $usuario,
        'Tienda para pruebas de pedidos'
    );

    return $usuario;
}

function crearProductoParaPedidoTest(
    Usuario $vendedor,
    float $precio = 150.00,
    int $stockInicial = 10
): Producto {
    $categoria = Categoria::create([
        'nombre' => fake()->unique()->word(),
        'descripcion' => 'CategorÃ­a para pruebas de pedidos',
        'activa' => true,
    ]);

    return app(ProductoService::class)->crear($vendedor, [
        'id_categoria' => $categoria->id_categoria,
        'nombre' => 'Producto para pruebas de pedidos',
        'descripcion' => 'Producto utilizado en pruebas automatizadas',
        'precio' => $precio,
        'stock_fisico' => $stockInicial,
    ]);
}

function agregarProductoParaPedidoTest(
    Usuario $comprador,
    Producto $producto,
    int $cantidad
): ItemCarrito {
    $carrito = $comprador->carritos()->firstOrFail();

    return ItemCarrito::create([
        'id_carrito' => $carrito->id_carrito,
        'id_producto' => $producto->id_producto,
        'cantidad' => $cantidad,
    ]);
}

/*
|--------------------------------------------------------------------------
| GeneraciÃ³n de pedidos
|--------------------------------------------------------------------------
*/

test('un comprador puede generar un pedido con un vendedor', function () {
    $comprador = crearCompradorParaPedidoTest();
    $vendedor = crearVendedorParaPedidoTest();

    $producto = crearProductoParaPedidoTest(
        $vendedor,
        150.00,
        10
    );

    agregarProductoParaPedidoTest(
        $comprador,
        $producto,
        2
    );

    $pedido = app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    );

    expect($pedido)
        ->toBeInstanceOf(Pedido::class)
        ->and($pedido->estado_general)->toBe('pendiente')
        ->and($pedido->total_referencia)->toBe('300.00')
        ->and($pedido->pedidosVendedor)->toHaveCount(1);

    $solicitud = $pedido->pedidosVendedor->first();

    expect($solicitud->estado)->toBe('pendiente')
        ->and($solicitud->subtotal_referencia)->toBe('300.00')
        ->and($solicitud->detalles)->toHaveCount(1)
        ->and($solicitud->detalles->first()->cantidad)->toBe(2);
});

test('un comprador puede generar un pedido con varios productos del mismo vendedor', function () {
    $comprador = crearCompradorParaPedidoTest();
    $vendedor = crearVendedorParaPedidoTest();

    $productoUno = crearProductoParaPedidoTest(
        $vendedor,
        100.00,
        10
    );

    $productoDos = crearProductoParaPedidoTest(
        $vendedor,
        50.00,
        10
    );

    agregarProductoParaPedidoTest(
        $comprador,
        $productoUno,
        2
    );

    agregarProductoParaPedidoTest(
        $comprador,
        $productoDos,
        1
    );

    $pedido = app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    );

    expect($pedido->total_referencia)->toBe('250.00')
        ->and($pedido->pedidosVendedor)->toHaveCount(1)
        ->and($pedido->pedidosVendedor->first()->detalles)->toHaveCount(2);
});

test('un comprador puede generar un pedido general con varios vendedores', function () {
    $comprador = crearCompradorParaPedidoTest();

    $vendedorUno = crearVendedorParaPedidoTest();
    $vendedorDos = crearVendedorParaPedidoTest();

    $productoUno = crearProductoParaPedidoTest(
        $vendedorUno,
        100.00,
        10
    );

    $productoDos = crearProductoParaPedidoTest(
        $vendedorUno,
        50.00,
        10
    );

    $productoTres = crearProductoParaPedidoTest(
        $vendedorDos,
        25.50,
        10
    );

    agregarProductoParaPedidoTest(
        $comprador,
        $productoUno,
        2
    );

    agregarProductoParaPedidoTest(
        $comprador,
        $productoDos,
        1
    );

    agregarProductoParaPedidoTest(
        $comprador,
        $productoTres,
        2
    );

    $pedido = app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    );

    $solicitudes = $pedido->pedidosVendedor;

    expect($pedido->total_referencia)->toBe('301.00')
        ->and($pedido->estado_general)->toBe('pendiente')
        ->and($solicitudes)->toHaveCount(2);

    $subtotales = $solicitudes
        ->pluck('subtotal_referencia')
        ->sort()
        ->values()
        ->all();

    expect($subtotales)->toBe([
        '51.00',
        '250.00',
    ]);

    foreach ($solicitudes as $solicitud) {
        expect($solicitud->estado)->toBe('pendiente');
    }
});

/*
|--------------------------------------------------------------------------
| Reserva de inventario
|--------------------------------------------------------------------------
*/

test('generar un pedido aumenta el stock reservado sin reducir el fÃ­sico', function () {
    $comprador = crearCompradorParaPedidoTest();
    $vendedor = crearVendedorParaPedidoTest();

    $producto = crearProductoParaPedidoTest(
        $vendedor,
        150.00,
        10
    );

    agregarProductoParaPedidoTest(
        $comprador,
        $producto,
        4
    );

    app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    );

    $inventario = $producto->inventario()->firstOrFail();

    expect($inventario->stock_fisico)->toBe(10)
        ->and($inventario->stock_reservado)->toBe(4)
        ->and($inventario->stock_disponible)->toBe(6);
});

test('la generaciÃ³n de pedidos considera las reservas anteriores', function () {
    $comprador = crearCompradorParaPedidoTest();
    $vendedor = crearVendedorParaPedidoTest();

    $producto = crearProductoParaPedidoTest(
        $vendedor,
        100.00,
        10
    );

    $producto->inventario->update([
        'stock_reservado' => 8,
    ]);

    agregarProductoParaPedidoTest(
        $comprador,
        $producto,
        3
    );

    expect(fn () => app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    ))->toThrow(ValidationException::class);

    $inventario = $producto->inventario()->firstOrFail();

    expect($inventario->stock_fisico)->toBe(10)
        ->and($inventario->stock_reservado)->toBe(8)
        ->and(Pedido::count())->toBe(0);
});

/*
|--------------------------------------------------------------------------
| Datos histÃ³ricos del pedido
|--------------------------------------------------------------------------
*/

test('el pedido conserva el nombre y precio originales del producto', function () {
    $comprador = crearCompradorParaPedidoTest();
    $vendedor = crearVendedorParaPedidoTest();

    $producto = crearProductoParaPedidoTest(
        $vendedor,
        19.90,
        10
    );

    $nombreOriginal = $producto->nombre;

    agregarProductoParaPedidoTest(
        $comprador,
        $producto,
        2
    );

    $pedido = app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    );

    $detalle = $pedido->pedidosVendedor
        ->first()
        ->detalles
        ->first();

    $producto->update([
        'nombre' => 'Producto modificado posteriormente',
        'precio' => 99.90,
    ]);

    $detalle->refresh();

    expect($detalle->nombre_producto)->toBe($nombreOriginal)
        ->and($detalle->precio_unitario_referencia)->toBe('19.90')
        ->and($detalle->cantidad)->toBe(2)
        ->and($pedido->total_referencia)->toBe('39.80');
});

/*
|--------------------------------------------------------------------------
| ConservaciÃ³n y vaciado del carrito
|--------------------------------------------------------------------------
*/

test('generar un pedido vacÃ­a los artÃ­culos pero conserva el carrito', function () {
    $comprador = crearCompradorParaPedidoTest();
    $vendedor = crearVendedorParaPedidoTest();

    $producto = crearProductoParaPedidoTest(
        $vendedor,
        100.00,
        10
    );

    agregarProductoParaPedidoTest(
        $comprador,
        $producto,
        2
    );

    $carritoOriginal = $comprador->carritos()->firstOrFail();

    app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    );

    $carrito = $comprador->carritos()->firstOrFail();

    expect($carrito->id_carrito)->toBe($carritoOriginal->id_carrito)
        ->and($carrito->estado)->toBe('activo')
        ->and($carrito->items()->count())->toBe(0)
        ->and($comprador->carritos()->count())->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Validaciones del carrito y productos
|--------------------------------------------------------------------------
*/

test('no se puede generar un pedido con el carrito vacÃ­o', function () {
    $comprador = crearCompradorParaPedidoTest();

    expect(fn () => app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    ))->toThrow(ValidationException::class);

    expect(Pedido::count())->toBe(0);
});

test('no se puede generar un pedido con un producto inactivo', function () {
    $comprador = crearCompradorParaPedidoTest();
    $vendedor = crearVendedorParaPedidoTest();

    $producto = crearProductoParaPedidoTest($vendedor);

    agregarProductoParaPedidoTest(
        $comprador,
        $producto,
        1
    );

    $producto->update([
        'activo' => false,
    ]);

    expect(fn () => app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    ))->toThrow(ValidationException::class);

    expect(Pedido::count())->toBe(0)
        ->and($producto->inventario()->firstOrFail()->stock_reservado)->toBe(0)
        ->and($comprador->carritos()->first()->items()->count())->toBe(1);
});

test('no se puede generar un pedido con stock fÃ­sico insuficiente', function () {
    $comprador = crearCompradorParaPedidoTest();
    $vendedor = crearVendedorParaPedidoTest();

    $producto = crearProductoParaPedidoTest(
        $vendedor,
        100.00,
        5
    );

    agregarProductoParaPedidoTest(
        $comprador,
        $producto,
        6
    );

    expect(fn () => app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    ))->toThrow(ValidationException::class);

    expect(Pedido::count())->toBe(0)
        ->and($producto->inventario()->firstOrFail()->stock_reservado)->toBe(0);
});

/*
|--------------------------------------------------------------------------
| Validaciones de comprador
|--------------------------------------------------------------------------
*/

test('una cuenta inactiva no puede generar pedidos', function () {
    $comprador = crearCompradorParaPedidoTest();

    $comprador->activo = false;
    $comprador->save();

    expect(fn () => app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    ))->toThrow(AuthorizationException::class);

    expect(Pedido::count())->toBe(0);
});

test('un usuario sin rol comprador no puede generar pedidos', function () {
    $usuario = Usuario::factory()->create();

    Carrito::create([
        'id_usuario' => $usuario->id_usuario,
        'estado' => 'activo',
    ]);

    expect(fn () => app(PedidoService::class)->generarDesdeCarrito(
        $usuario
    ))->toThrow(AuthorizationException::class);

    expect(Pedido::count())->toBe(0);
});

test('un usuario sin carrito no puede generar pedidos', function () {
    $comprador = Usuario::factory()->create();

    app(UsuarioService::class)->asignarRol(
        $comprador,
        'comprador'
    );

    expect(fn () => app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    ))->toThrow(ModelNotFoundException::class);

    expect(Pedido::count())->toBe(0);
});

/*
|--------------------------------------------------------------------------
| Validaciones de vendedores
|--------------------------------------------------------------------------
*/

test('no se puede generar un pedido si la cuenta del vendedor estÃ¡ inactiva', function () {
    $comprador = crearCompradorParaPedidoTest();
    $vendedor = crearVendedorParaPedidoTest();

    $producto = crearProductoParaPedidoTest($vendedor);

    agregarProductoParaPedidoTest(
        $comprador,
        $producto,
        1
    );

    $vendedor->activo = false;
    $vendedor->save();

    expect(fn () => app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    ))->toThrow(ValidationException::class);

    expect(Pedido::count())->toBe(0);
});

test('no se puede generar un pedido si el perfil del vendedor estÃ¡ inactivo', function () {
    $comprador = crearCompradorParaPedidoTest();
    $vendedor = crearVendedorParaPedidoTest();

    $producto = crearProductoParaPedidoTest($vendedor);

    agregarProductoParaPedidoTest(
        $comprador,
        $producto,
        1
    );

    app(UsuarioService::class)->desactivarPerfilVendedor(
        $vendedor
    );

    expect(fn () => app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    ))->toThrow(ValidationException::class);

    expect(Pedido::count())->toBe(0);
});

test('al generar un pedido se notifica al comprador y a cada vendedor', function () {
    $comprador = crearCompradorParaPedidoTest();

    $vendedorUno = crearVendedorParaPedidoTest();
    $vendedorDos = crearVendedorParaPedidoTest();

    $productoUno = crearProductoParaPedidoTest($vendedorUno);
    $productoDos = crearProductoParaPedidoTest($vendedorDos);

    agregarProductoParaPedidoTest($comprador, $productoUno, 1);
    agregarProductoParaPedidoTest($comprador, $productoDos, 2);

    $pedido = app(PedidoService::class)->generarDesdeCarrito($comprador);

    expect(
        $comprador->notificaciones()
            ->where('tipo', 'pedido_generado')
            ->count()
    )->toBe(1);

    $solicitudes = $pedido->pedidosVendedor;

    expect($solicitudes)->toHaveCount(2);

    foreach ($solicitudes as $solicitud) {
        $usuarioVendedor = $solicitud->vendedor->usuario;

        $notificacion = $usuarioVendedor->notificaciones()
            ->where('tipo', 'nueva_solicitud_pedido')
            ->first();

        expect($notificacion)->not->toBeNull()
            ->and($notificacion->id_pedido_vendedor)
            ->toBe($solicitud->id_pedido_vendedor);
    }
});

test('un fallo al reservar inventario revierte todo el pedido', function () {
    $comprador = crearCompradorParaPedidoTest();
    $vendedor = crearVendedorParaPedidoTest();

    $producto = crearProductoParaPedidoTest(
        $vendedor,
        150.00,
        10
    );

    agregarProductoParaPedidoTest(
        $comprador,
        $producto,
        2
    );

    $carrito = $comprador->carritos()->firstOrFail();
    $inventario = $producto->inventario()->firstOrFail();

    $pedidosAntes = Pedido::count();
    $notificacionesCompradorAntes = $comprador->notificaciones()->count();
    $notificacionesVendedorAntes = $vendedor->notificaciones()->count();

    $fallarActualizacionInventario = true;

    \Illuminate\Support\Facades\DB::connection()->beforeExecuting(
        function (string $query) use (&$fallarActualizacionInventario): void {
            $consulta = strtolower(ltrim($query));

            if (
                $fallarActualizacionInventario
                && str_starts_with($consulta, 'update `inventarios`')
            ) {
                $fallarActualizacionInventario = false;

                throw new RuntimeException(
                    'Fallo controlado durante la reserva del inventario.'
                );
            }
        }
    );

    expect(fn () => app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    ))->toThrow(RuntimeException::class);

    $inventario->refresh();
    $carrito->refresh();

    expect(Pedido::count())->toBe($pedidosAntes)
        ->and($comprador->notificaciones()->count())
        ->toBe($notificacionesCompradorAntes)
        ->and($vendedor->notificaciones()->count())
        ->toBe($notificacionesVendedorAntes)
        ->and($inventario->stock_fisico)->toBe(10)
        ->and($inventario->stock_reservado)->toBe(0)
        ->and($carrito->items()->count())->toBe(1);
});
```

## ARCHIVO: tests\Feature\Services\ProductoServiceTest.php
```php
<?php

use App\Models\Categoria;
use App\Models\Carrito;
use App\Models\DetallePedido;
use App\Models\ItemCarrito;
use App\Models\Producto;
use App\Models\Usuario;
use App\Services\ProductoService;
use App\Services\UsuarioService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;

uses(DatabaseTransactions::class);

function crearVendedorParaPrueba(): Usuario
{
    $usuario = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $usuario,
        'Tienda de prueba'
    );

    return $usuario;
}

function crearCategoriaParaPrueba(bool $activa = true): Categoria
{
    return Categoria::create([
        'nombre' => fake()->unique()->word(),
        'descripcion' => 'Categoria de prueba',
        'activa' => $activa,
    ]);
}

function datosProductoParaPrueba(Categoria $categoria): array
{
    return [
        'id_categoria' => $categoria->id_categoria,
        'nombre' => 'Producto de prueba',
        'descripcion' => 'Descripcion del producto de prueba',
        'precio' => 150.00,
        'stock_fisico' => 10,
    ];
}

test('un vendedor puede crear un producto con su inventario inicial', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $producto = app(ProductoService::class)->crear(
        $usuario,
        datosProductoParaPrueba($categoria)
    );

    expect($producto)->toBeInstanceOf(Producto::class)
        ->and($producto->id_categoria)->toBe($categoria->id_categoria)
        ->and($producto->vendedor->id_usuario)->toBe($usuario->id_usuario)
        ->and($producto->activo)->toBeTrue()
        ->and($producto->inventario->stock_fisico)->toBe(10)
        ->and($producto->inventario->stock_reservado)->toBe(0);
});

test('un producto puede crearse sin imagenes ni video', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $producto = app(ProductoService::class)->crear(
        $usuario,
        datosProductoParaPrueba($categoria)
    );

    expect($producto->imagen_principal)->toBeNull()
        ->and($producto->imagen_2)->toBeNull()
        ->and($producto->video)->toBeNull();
});

test('no se puede publicar en una categoria inactiva', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba(false);

    expect(fn () => app(ProductoService::class)->crear(
        $usuario,
        datosProductoParaPrueba($categoria)
    ))->toThrow(ValidationException::class);
});

test('no se puede crear un producto con precio igual a cero', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $datos = datosProductoParaPrueba($categoria);
    $datos['precio'] = 0;

    expect(fn () => app(ProductoService::class)->crear(
        $usuario,
        $datos
    ))->toThrow(ValidationException::class);
});

test('no se puede crear un producto con stock negativo', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $datos = datosProductoParaPrueba($categoria);
    $datos['stock_fisico'] = -1;

    expect(fn () => app(ProductoService::class)->crear(
        $usuario,
        $datos
    ))->toThrow(ValidationException::class);
});

test('un vendedor puede consultar sus productos', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    app(ProductoService::class)->crear(
        $usuario,
        datosProductoParaPrueba($categoria)
    );

    $productos = app(ProductoService::class)
        ->listarDeVendedor($usuario);

    expect($productos)->toHaveCount(1);
});

test('un vendedor no puede consultar el producto de otro vendedor', function () {
    $propietario = crearVendedorParaPrueba();
    $otroVendedor = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $producto = app(ProductoService::class)->crear(
        $propietario,
        datosProductoParaPrueba($categoria)
    );

    expect(fn () => app(ProductoService::class)->obtener(
        $otroVendedor,
        $producto->id_producto
    ))->toThrow(ModelNotFoundException::class);
});

test('un vendedor puede actualizar su producto sin modificar el inventario', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $producto = app(ProductoService::class)->crear(
        $usuario,
        datosProductoParaPrueba($categoria)
    );

    $producto->inventario->update([
        'stock_fisico' => 20,
        'stock_reservado' => 5,
    ]);

    $datos = datosProductoParaPrueba($categoria);
    unset($datos['stock_fisico']);
    $datos['nombre'] = 'Producto actualizado';
    $datos['precio'] = 200;

    $actualizado = app(ProductoService::class)->actualizar(
        $usuario,
        $producto->id_producto,
        $datos
    );

    expect($actualizado->nombre)->toBe('Producto actualizado')
        ->and($actualizado->precio)->toBe('200.00')
        ->and($actualizado->inventario->stock_fisico)->toBe(20)
        ->and($actualizado->inventario->stock_reservado)->toBe(5);
});

test('la actualizacion ignora campos protegidos', function () {
    $usuario = crearVendedorParaPrueba();
    $otroUsuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $producto = app(ProductoService::class)->crear(
        $usuario,
        datosProductoParaPrueba($categoria)
    );

    $datos = datosProductoParaPrueba($categoria);
    unset($datos['stock_fisico']);

    $datos['id_vendedor'] = $otroUsuario->vendedor->id_vendedor;
    $datos['activo'] = false;
    $datos['stock_reservado'] = 999;

    $actualizado = app(ProductoService::class)->actualizar(
        $usuario,
        $producto->id_producto,
        $datos
    );

    expect($actualizado->id_vendedor)->toBe($producto->id_vendedor)
        ->and($actualizado->activo)->toBeTrue()
        ->and($actualizado->inventario->stock_reservado)->toBe(0);
});

test('un vendedor puede desactivar su producto', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $producto = app(ProductoService::class)->crear(
        $usuario,
        datosProductoParaPrueba($categoria)
    );

    $desactivado = app(ProductoService::class)->desactivar(
        $usuario,
        $producto->id_producto
    );

    expect($desactivado->activo)->toBeFalse()
        ->and(Producto::whereKey($producto->id_producto)->exists())
        ->toBeTrue();
});

test('un vendedor puede reactivar su producto', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $producto = app(ProductoService::class)->crear(
        $usuario,
        datosProductoParaPrueba($categoria)
    );

    app(ProductoService::class)->desactivar(
        $usuario,
        $producto->id_producto
    );

    $reactivado = app(ProductoService::class)->reactivar(
        $usuario,
        $producto->id_producto
    );

    expect($reactivado->activo)->toBeTrue();
});

test('no se puede reactivar un producto cuya categoria esta inactiva', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $producto = app(ProductoService::class)->crear(
        $usuario,
        datosProductoParaPrueba($categoria)
    );

    app(ProductoService::class)->desactivar(
        $usuario,
        $producto->id_producto
    );

    $categoria->update(['activa' => false]);

    expect(fn () => app(ProductoService::class)->reactivar(
        $usuario,
        $producto->id_producto
    ))->toThrow(ValidationException::class);
});

test('no se puede eliminar un producto que tiene solicitudes asociadas', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $producto = app(ProductoService::class)->crear(
        $usuario,
        datosProductoParaPrueba($categoria)
    );

    $producto->detallesPedido()->create([
        'id_pedido_vendedor' => 999999,
        'nombre_producto' => $producto->nombre,
        'cantidad' => 1,
        'precio_unitario_referencia' => $producto->precio,
    ]);
})->throws(\Illuminate\Database\QueryException::class);

test('un vendedor puede eliminar un producto sin referencias', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $producto = app(ProductoService::class)->crear(
        $usuario,
        datosProductoParaPrueba($categoria)
    );

    app(ProductoService::class)->eliminar(
        $usuario,
        $producto->id_producto
    );

    expect(Producto::whereKey($producto->id_producto)->exists())
        ->toBeFalse();
});

```

## ARCHIVO: tests\Feature\Services\ReactivacionPublicacionServiceTest.php
```php
<?php

use App\Models\Categoria;
use App\Models\Usuario;
use App\Services\NotificacionService;
use App\Services\ProductoService;
use App\Services\ReactivacionPublicacionService;
use App\Services\UsuarioService;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

test('reactiva una publicaciÃ³n vencida y notifica al vendedor una sola vez', function () {
    $vendedor = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $vendedor,
        'Tienda de reactivaciÃ³n'
    );

    $categoria = Categoria::create([
        'nombre' => fake()->unique()->word(),
        'descripcion' => 'CategorÃ­a para pruebas de reactivaciÃ³n',
        'activa' => true,
    ]);

    $producto = app(ProductoService::class)->crear($vendedor, [
        'id_categoria' => $categoria->id_categoria,
        'nombre' => 'Producto pausado de prueba',
        'descripcion' => 'Producto para probar la reactivaciÃ³n automÃ¡tica',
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
```

## ARCHIVO: tests\Feature\Services\RespuestaVendedorServiceTest.php
```php
<?php

use App\Models\Carrito;
use App\Models\Categoria;
use App\Models\HistorialRespuestaProducto;
use App\Models\Inventario;
use App\Models\ItemCarrito;
use App\Models\Notificacion;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Usuario;
use App\Services\PedidoService;
use App\Services\ProductoService;
use App\Services\RespuestaVendedorService;
use App\Services\UsuarioService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;

uses(DatabaseTransactions::class);

function crearCompradorRespuestaTest(): Usuario
{
    $usuario = Usuario::factory()->create();

    app(UsuarioService::class)->asignarRol($usuario, 'comprador');

    Carrito::create([
        'id_usuario' => $usuario->id_usuario,
        'estado' => 'activo',
    ]);

    return $usuario;
}

function crearVendedorRespuestaTest(): Usuario
{
    $usuario = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $usuario,
        'Tienda de respuestas de prueba'
    );

    return $usuario;
}

function crearPedidoRespuestaTest(
    ?Usuario $comprador = null,
    ?Usuario $vendedor = null,
    int $cantidad = 2
): array {
    $comprador ??= crearCompradorRespuestaTest();
    $vendedor ??= crearVendedorRespuestaTest();

    $categoria = Categoria::create([
        'nombre' => fake()->unique()->word(),
        'descripcion' => 'CategorÃ­a de prueba',
        'activa' => true,
    ]);

    $producto = app(ProductoService::class)->crear($vendedor, [
        'id_categoria' => $categoria->id_categoria,
        'nombre' => 'Producto de prueba',
        'descripcion' => 'Producto para probar respuestas',
        'precio' => 100,
        'stock_fisico' => 10,
    ]);

    $carrito = $comprador->carritos()->firstOrFail();

    ItemCarrito::create([
        'id_carrito' => $carrito->id_carrito,
        'id_producto' => $producto->id_producto,
        'cantidad' => $cantidad,
    ]);

    $pedido = app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    );

    $solicitud = $pedido->pedidosVendedor->first();
    $detalle = $solicitud->detalles->first();

    return compact(
        'comprador',
        'vendedor',
        'producto',
        'pedido',
        'solicitud',
        'detalle'
    );
}

test('el vendedor puede aceptar un producto y se descuenta el inventario', function () {
    $datos = crearPedidoRespuestaTest();

    $resultado = app(RespuestaVendedorService::class)
        ->responderProducto($datos['vendedor'], $datos['detalle']->id_detalle_pedido, [
            'estado_respuesta' => 'aceptado',
            'disponibilidad_producto' => true,
        ]);

    $inventario = Inventario::where(
        'id_producto',
        $datos['producto']->id_producto
    )->firstOrFail();

    expect($resultado->estado_respuesta)->toBe('aceptado')
        ->and($inventario->stock_fisico)->toBe(8)
        ->and($inventario->stock_reservado)->toBe(0)
        ->and($datos['solicitud']->fresh()->estado)->toBe('aceptado')
        ->and(Notificacion::where('id_usuario', $datos['comprador']->id_usuario)->where('tipo', 'producto_aceptado')->count())->toBe(1)
        ->and(HistorialRespuestaProducto::count())->toBe(1);
});

test('el vendedor puede rechazar un producto y liberar solamente la reserva', function () {
    $datos = crearPedidoRespuestaTest();

    app(RespuestaVendedorService::class)
        ->responderProducto($datos['vendedor'], $datos['detalle']->id_detalle_pedido, [
            'estado_respuesta' => 'rechazado',
            'disponibilidad_producto' => true,
            'motivo_respuesta' => 'El vendedor decidiÃ³ no realizar la venta.',
        ]);

    $inventario = Inventario::where(
        'id_producto',
        $datos['producto']->id_producto
    )->firstOrFail();

    expect($inventario->stock_fisico)->toBe(10)
        ->and($inventario->stock_reservado)->toBe(0)
        ->and($datos['solicitud']->fresh()->estado)->toBe('rechazado')
        ->and(Notificacion::where('id_usuario', $datos['comprador']->id_usuario)->exists())->toBeTrue();
});

test('un producto no disponible puede dar de baja su publicaciÃ³n', function () {
    $datos = crearPedidoRespuestaTest();

    app(RespuestaVendedorService::class)
        ->responderProducto($datos['vendedor'], $datos['detalle']->id_detalle_pedido, [
            'estado_respuesta' => 'rechazado',
            'disponibilidad_producto' => false,
            'motivo_respuesta' => 'El producto ya fue vendido por fuera.',
            'accion_publicacion' => 'retirar',
        ]);

    expect($datos['producto']->fresh()->activo)->toBeFalse()
        ->and($datos['detalle']->fresh()->estado_respuesta)->toBe('rechazado');
});

test('un producto no disponible exige una decisiÃ³n sobre su publicaciÃ³n', function () {
    $datos = crearPedidoRespuestaTest();

    expect(fn () => app(RespuestaVendedorService::class)
        ->responderProducto($datos['vendedor'], $datos['detalle']->id_detalle_pedido, [
            'estado_respuesta' => 'rechazado',
            'disponibilidad_producto' => false,
            'motivo_respuesta' => 'No tengo existencias.',
        ]))->toThrow(ValidationException::class);

    expect($datos['detalle']->fresh()->estado_respuesta)->toBe('pendiente')
        ->and(HistorialRespuestaProducto::count())->toBe(0);
});

test('mantener publicada una oferta no disponible exige justificaciÃ³n', function () {
    $datos = crearPedidoRespuestaTest();

    expect(fn () => app(RespuestaVendedorService::class)
        ->responderProducto($datos['vendedor'], $datos['detalle']->id_detalle_pedido, [
            'estado_respuesta' => 'rechazado',
            'disponibilidad_producto' => false,
            'motivo_respuesta' => 'No tengo existencias.',
            'accion_publicacion' => 'mantener',
        ]))->toThrow(ValidationException::class);

    expect($datos['detalle']->fresh()->estado_respuesta)->toBe('pendiente');
});

test('un vendedor diferente no puede responder la solicitud', function () {
    $datos = crearPedidoRespuestaTest();
    $otroVendedor = crearVendedorRespuestaTest();

    expect(fn () => app(RespuestaVendedorService::class)
        ->responderProducto($otroVendedor, $datos['detalle']->id_detalle_pedido, [
            'estado_respuesta' => 'aceptado',
            'disponibilidad_producto' => true,
        ]))->toThrow(AuthorizationException::class);

    expect($datos['detalle']->fresh()->estado_respuesta)->toBe('pendiente');
});

test('un producto no puede recibir dos respuestas', function () {
    $datos = crearPedidoRespuestaTest();

    $servicio = app(RespuestaVendedorService::class);

    $servicio->responderProducto(
        $datos['vendedor'],
        $datos['detalle']->id_detalle_pedido,
        [
            'estado_respuesta' => 'aceptado',
            'disponibilidad_producto' => true,
        ]
    );

    expect(fn () => $servicio->responderProducto(
        $datos['vendedor'],
        $datos['detalle']->id_detalle_pedido,
        [
            'estado_respuesta' => 'rechazado',
            'disponibilidad_producto' => true,
            'motivo_respuesta' => 'Otra respuesta.',
        ]
    ))->toThrow(LogicException::class);

    expect(HistorialRespuestaProducto::count())->toBe(1)
        ->and(Notificacion::where('id_usuario', $datos['comprador']->id_usuario)->where('tipo', 'producto_aceptado')->count())->toBe(1);
});

```

## ARCHIVO: tests\Feature\Services\UsuarioServiceTest.php
```php

<?php

use App\Models\Rol;
use App\Models\Usuario;
use App\Services\UsuarioService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

beforeEach(function () {
    Rol::firstOrCreate(
        ['nombre' => 'comprador'],
        ['descripcion' => 'Usuario que puede realizar compras.']
    );

    Rol::firstOrCreate(
        ['nombre' => 'vendedor'],
        ['descripcion' => 'Usuario que puede vender productos.']
    );
});

test('un comprador puede convertirse en vendedor conservando ambos roles', function () {
    $usuario = Usuario::factory()->create();

    $vendedor = app(UsuarioService::class)->convertirEnVendedor(
        $usuario,
        'Tienda de prueba'
    );

    expect($vendedor->estado)->toBe('activo')
        ->and($usuario->fresh()->roles->pluck('nombre')->all())
        ->toContain('comprador', 'vendedor');
});

test('un vendedor puede desactivar su perfil sin perder sus roles', function () {
    $usuario = Usuario::factory()->create();

    $servicio = app(UsuarioService::class);

    $servicio->convertirEnVendedor($usuario, 'Tienda de prueba');
    $vendedor = $servicio->desactivarPerfilVendedor($usuario);

    expect($vendedor->estado)->toBe('inactivo')
        ->and($usuario->fresh()->roles->pluck('nombre')->all())
        ->toContain('comprador', 'vendedor');
});

test('un vendedor puede reactivar su perfil comercial', function () {
    $usuario = Usuario::factory()->create();

    $servicio = app(UsuarioService::class);

    $servicio->convertirEnVendedor($usuario, 'Tienda de prueba');
    $servicio->desactivarPerfilVendedor($usuario);

    $vendedor = $servicio->reactivarPerfilVendedor($usuario);

    expect($vendedor->estado)->toBe('activo')
        ->and($usuario->fresh()->roles->pluck('nombre')->all())
        ->toContain('comprador', 'vendedor');
});

test('una cuenta inactiva no puede convertirse en vendedor', function () {
    $usuario = Usuario::factory()->create([
        'activo' => false,
    ]);

    expect(fn () => app(UsuarioService::class)
        ->convertirEnVendedor($usuario, 'Tienda de prueba'))
        ->toThrow(AuthorizationException::class);
});

test('una cuenta inactiva no puede reactivar su perfil comercial', function () {
    $usuario = Usuario::factory()->create();

    $servicio = app(UsuarioService::class);

    $servicio->convertirEnVendedor($usuario, 'Tienda de prueba');
    $servicio->desactivarPerfilVendedor($usuario);

    $usuario->activo = false;
    $usuario->save();

    expect(fn () => $servicio->reactivarPerfilVendedor($usuario))
        ->toThrow(AuthorizationException::class);
});

test('una cuenta puede suspenderse temporalmente', function () {
    $usuario = Usuario::factory()->create();

    $servicio = app(UsuarioService::class);

    $servicio->suspenderCuenta($usuario);

    expect($usuario->fresh()->activo)->toBeFalse();
});

test('una cuenta suspendida puede reactivarse', function () {
    $usuario = Usuario::factory()->create();

    $servicio = app(UsuarioService::class);

    $servicio->suspenderCuenta($usuario);
    $servicio->reactivarCuenta($usuario);

    expect($usuario->fresh()->activo)->toBeTrue();
});

test('una cuenta eliminada no puede reactivarse', function () {
    $usuario = Usuario::factory()->create([
        'activo' => false,
    ]);

    $usuario->forceFill([
        'eliminado_en' => now(),
    ])->save();

    expect(fn () => app(UsuarioService::class)
        ->reactivarCuenta($usuario))
        ->toThrow(AuthorizationException::class);
});

test('una cuenta sin historial puede eliminarse fÃ­sicamente', function () {
    $usuario = Usuario::factory()->create();

    $resultado = app(UsuarioService::class)
        ->eliminarCuenta($usuario);

    expect($resultado)->toBeTrue()
        ->and(Usuario::find($usuario->id_usuario))->toBeNull();
});

```

## ARCHIVO: tests\Feature\Services\VencimientoPedidoServiceTest.php
```php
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
        'descripcion' => 'CategorÃ­a para pruebas de vencimiento',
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
```

## ARCHIVO: tests\Feature\Services\VendedorServiceTest.php
```php
<?php

use App\Models\Usuario;
use App\Services\UsuarioService;
use App\Services\VendedorService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

test('un vendedor puede consultar su perfil comercial', function () {
    $usuario = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $usuario,
        'Tienda de prueba'
    );

    $perfil = app(VendedorService::class)->obtenerPerfil($usuario);

    expect($perfil->nombre_comercial)->toBe('Tienda de prueba')
        ->and($perfil->id_usuario)->toBe($usuario->id_usuario);
});

test('un vendedor puede actualizar sus datos comerciales', function () {
    $usuario = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $usuario,
        'Tienda original'
    );

    $perfil = app(VendedorService::class)->actualizarPerfil(
        $usuario,
        [
            'nombre_comercial' => 'Nueva tienda',
            'descripcion' => 'DescripciÃ³n de prueba',
            'telefono_contacto' => '9991234567',
        ]
    );

    expect($perfil->nombre_comercial)->toBe('Nueva tienda')
        ->and($perfil->descripcion)->toBe('DescripciÃ³n de prueba')
        ->and($perfil->telefono_contacto)->toBe('9991234567');
});

test('no se permite actualizar un perfil comercial inactivo', function () {
    $usuario = Usuario::factory()->create();

    $usuarioService = app(UsuarioService::class);
    $vendedorService = app(VendedorService::class);

    $usuarioService->convertirEnVendedor($usuario, 'Tienda de prueba');
    $vendedorService->desactivarPerfil($usuario);

    expect(fn () => $vendedorService->actualizarPerfil(
        $usuario,
        ['nombre_comercial' => 'Cambio no permitido']
    ))->toThrow(AuthorizationException::class);
});

test('un vendedor puede desactivar su perfil comercial', function () {
    $usuario = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $usuario,
        'Tienda de prueba'
    );

    $perfil = app(VendedorService::class)->desactivarPerfil($usuario);

    expect($perfil->estado)->toBe('inactivo')
        ->and($usuario->fresh()->roles->pluck('nombre')->all())
        ->toContain('comprador', 'vendedor');
});

test('una cuenta activa puede reactivar su perfil comercial', function () {
    $usuario = Usuario::factory()->create();

    $usuarioService = app(UsuarioService::class);
    $vendedorService = app(VendedorService::class);

    $usuarioService->convertirEnVendedor($usuario, 'Tienda de prueba');
    $vendedorService->desactivarPerfil($usuario);

    $perfil = $vendedorService->reactivarPerfil($usuario);

    expect($perfil->estado)->toBe('activo');
});

test('una cuenta inactiva no puede reactivar su perfil comercial', function () {
    $usuario = Usuario::factory()->create();

    $usuarioService = app(UsuarioService::class);
    $vendedorService = app(VendedorService::class);

    $usuarioService->convertirEnVendedor($usuario, 'Tienda de prueba');
    $vendedorService->desactivarPerfil($usuario);

    $usuario->activo = false;
    $usuario->save();

    expect(fn () => $vendedorService->reactivarPerfil($usuario))
        ->toThrow(AuthorizationException::class);
});

test('un usuario no puede consultar un perfil comercial inexistente', function () {
    $usuario = Usuario::factory()->create();

    expect(fn () => app(VendedorService::class)->obtenerPerfil($usuario))
        ->toThrow(ModelNotFoundException::class);
});


test('un usuario no puede consultar el perfil de otro vendedor', function () {
    $propietario = Usuario::factory()->create();
    $otroUsuario = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $propietario,
        'Tienda privada'
    );

    expect(fn () => app(VendedorService::class)
        ->obtenerPerfil($otroUsuario))
        ->toThrow(ModelNotFoundException::class);
});

test('la actualizaciÃ³n no permite modificar campos protegidos', function () {
    $usuario = Usuario::factory()->create();

    $perfilOriginal = app(UsuarioService::class)->convertirEnVendedor(
        $usuario,
        'Tienda original'
    );

    $otroUsuario = Usuario::factory()->create();

    $perfil = app(VendedorService::class)->actualizarPerfil(
        $usuario,
        [
            'nombre_comercial' => 'Tienda modificada',
            'id_usuario' => $otroUsuario->id_usuario,
            'estado' => 'inactivo',
        ]
    );

    expect($perfil->id_usuario)->toBe($usuario->id_usuario)
        ->and($perfil->estado)->toBe('activo')
        ->and($perfil->id_vendedor)->toBe($perfilOriginal->id_vendedor);
});

```

## ARCHIVO: tests\Feature\Integracion\BloqueosMySQLTest.php
```php
<?php

use Illuminate\Support\Facades\DB;

test('MySQL impide modificar desde otra conexiÃ³n una fila bloqueada', function () {
    $conexionPrincipal = DB::connection();

    $configuracion = config('database.connections.mysql');

    $segundaConexion = new PDO(
        sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $configuracion['host'],
            $configuracion['port'],
            $configuracion['database']
        ),
        $configuracion['username'],
        $configuracion['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]
    );

    $tabla = 'usuarios';

    $id = DB::table($tabla)->value('id_usuario');

    expect($id)->not->toBeNull();

    $conexionPrincipal->beginTransaction();

    try {
        $conexionPrincipal->table($tabla)
            ->where('id_usuario', $id)
            ->lockForUpdate()
            ->first();

        $segundaConexion->exec('SET SESSION innodb_lock_wait_timeout = 2');

        $segundaConexion->beginTransaction();

        try {
            $segundaConexion->exec(
                'UPDATE usuarios SET activo = activo WHERE id_usuario = '
                . (int) $id
            );

            $this->fail(
                'La segunda conexiÃ³n modificÃ³ una fila que seguÃ­a bloqueada.'
            );
        } catch (PDOException $exception) {
            expect((string) $exception->getCode())
                ->toBe('HY000');

            expect(str_contains(
                $exception->getMessage(),
                'Lock wait timeout exceeded'
            ))->toBeTrue();
        } finally {
            if ($segundaConexion->inTransaction()) {
                $segundaConexion->rollBack();
            }
        }
    } finally {
        if ($conexionPrincipal->transactionLevel() > 0) {
            $conexionPrincipal->rollBack();
        }

        $segundaConexion = null;
    }
});

```

## ARCHIVO: tests\Feature\Integracion\ProductoRollbackTest.php
```php
<?php

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Usuario;
use App\Services\ProductoService;
use App\Services\UsuarioService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

test('la creaciÃ³n revierte el producto si falla la creaciÃ³n de su inventario', function () {
    $vendedor = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $vendedor,
        'Tienda para prueba de rollback'
    );

    $categoria = Categoria::create([
        'nombre' => fake()->unique()->word(),
        'descripcion' => 'CategorÃ­a para prueba de rollback',
        'activa' => true,
    ]);

    $datos = [
        'id_categoria' => $categoria->id_categoria,
        'nombre' => 'Producto para probar rollback',
        'descripcion' => 'Se provocarÃ¡ un fallo al crear su inventario',
        'precio' => 150.00,
        'stock_fisico' => 10,
    ];

    $productosAntes = Producto::count();
    $inventariosAntes = DB::table('inventarios')->count();

    $fallarInsercionInventario = true;

    DB::connection()->beforeExecuting(
        function (string $query) use (&$fallarInsercionInventario): void {
            $consulta = strtolower($query);

            if (
                $fallarInsercionInventario
                && str_contains($consulta, 'insert into `inventarios`')
            ) {
                $fallarInsercionInventario = false;

                throw new RuntimeException(
                    'Fallo controlado durante la creaciÃ³n del inventario.'
                );
            }
        }
    );

    expect(fn () => app(ProductoService::class)->crear(
        $vendedor,
        $datos
    ))->toThrow(RuntimeException::class);

    expect(Producto::count())->toBe($productosAntes)
        ->and(DB::table('inventarios')->count())->toBe($inventariosAntes);
});
```

## ARCHIVO: tests\Feature\Policies\AutorizacionPoliciesTest.php
```php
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
```

## ARCHIVO: tests\Feature\Auth\AuthenticationTest.php
```php
<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Fortify\Features;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $correo = fake()->unique()->safeEmail();

    $response = $this->post(route('register.store'), [
        'nombre' => 'John',
        'apellidos' => 'Doe',
        'correo' => $correo,
        'contrasena' => 'password',
        'contrasena_confirmation' => 'password',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

```

## ARCHIVO: tests\Feature\Auth\EmailVerificationTest.php
```php
<?php

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::emailVerification());
});

test('email verification screen can be rendered', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get(route('verification.notice'));

    $response->assertOk();
});

test('unverified users are redirected to the email verification prompt', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get(route('appearance.edit'));

    $response->assertRedirect(route('verification.notice'));
});

test('email can be verified', function () {
    $user = User::factory()->unverified()->create();

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)],
    );

    $response = $this->actingAs($user)->get($verificationUrl);

    Event::assertDispatched(Verified::class);

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
});

test('email is not verified with invalid hash', function () {
    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1('wrong-email')],
    );

    $this->actingAs($user)->get($verificationUrl);

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('already verified user visiting verification link is redirected without firing event again', function () {
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)],
    );

    $this->actingAs($user)->get($verificationUrl)
        ->assertRedirect(route('dashboard', absolute: false).'?verified=1');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    Event::assertNotDispatched(Verified::class);
});

```

## ARCHIVO: tests\Feature\Auth\InicioSesionTest.php
```php
<?php

use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

test('un usuario puede iniciar sesion con su correo y contrasena', function () {
    $usuario = Usuario::factory()->create([
        'correo' => 'login-correcto@example.com',
        'contrasena' => 'password',
        'activo' => true,
    ]);

    $respuesta = $this->post(route('login.store'), [
        'correo' => 'login-correcto@example.com',
        'password' => 'password',
    ]);

    $respuesta->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($usuario);
});

test('no permite iniciar sesion con un correo inexistente', function () {
    $respuesta = $this->post(route('login.store'), [
        'correo' => 'inexistente@example.com',
        'password' => 'password',
    ]);

    $respuesta->assertSessionHasErrors();
    $this->assertGuest();
});

test('no permite iniciar sesion con una contrasena incorrecta', function () {
    Usuario::factory()->create([
        'correo' => 'password-incorrecto@example.com',
        'contrasena' => 'password',
        'activo' => true,
    ]);

    $respuesta = $this->post(route('login.store'), [
        'correo' => 'password-incorrecto@example.com',
        'password' => 'incorrecta',
    ]);

    $respuesta->assertSessionHasErrors();
    $this->assertGuest();
});

test('no permite iniciar sesion a una cuenta inactiva', function () {
    Usuario::factory()->create([
        'correo' => 'cuenta-inactiva@example.com',
        'contrasena' => 'password',
        'activo' => false,
    ]);

    $respuesta = $this->post(route('login.store'), [
        'correo' => 'cuenta-inactiva@example.com',
        'password' => 'password',
    ]);

    $respuesta->assertSessionHasErrors();
    $this->assertGuest();
});

test('no permite iniciar sesion a una cuenta eliminada', function () {
    $usuario = Usuario::factory()->create([
        'correo' => 'cuenta-eliminada@example.com',
        'contrasena' => 'password',
        'activo' => true,
    ]);

    $usuario->forceFill([
        'eliminado_en' => now(),
    ])->save();

    $respuesta = $this->post(route('login.store'), [
        'correo' => 'cuenta-eliminada@example.com',
        'password' => 'password',
    ]);

    $respuesta->assertSessionHasErrors();
    $this->assertGuest();
});

test('un usuario autenticado puede cerrar sesion', function () {
    $usuario = Usuario::factory()->create([
        'activo' => true,
    ]);

    $this->actingAs($usuario);

    $respuesta = $this->post(route('logout'));

    $respuesta->assertRedirect();
    $this->assertGuest();
});

test('recordar sesion genera un remember token', function () {
    $usuario = Usuario::factory()->create([
        'correo' => 'recordar-sesion@example.com',
        'contrasena' => 'password',
        'activo' => true,
    ]);

    $respuesta = $this->post(route('login.store'), [
        'correo' => 'recordar-sesion@example.com',
        'password' => 'password',
        'remember' => 'on',
    ]);

    $respuesta->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($usuario);

    expect($usuario->fresh()->getRememberToken())
        ->not->toBeNull()
        ->not->toBe('');
});

test('un visitante no puede acceder al dashboard', function () {
    $respuesta = $this->get(route('dashboard'));

    $respuesta->assertRedirect(route('login'));
    $this->assertGuest();
});

test('un usuario activo autenticado puede acceder al dashboard', function () {
    $usuario = Usuario::factory()->create([
        'activo' => true,
    ]);

    $respuesta = $this->actingAs($usuario)
        ->get(route('dashboard'));

    $respuesta->assertOk();
});
```

## ARCHIVO: tests\Feature\Auth\PasswordConfirmationTest.php
```php
<?php

use App\Models\User;

test('confirm password screen can be rendered', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('password.confirm'));

    $response->assertOk();
});

```

## ARCHIVO: tests\Feature\Auth\PasswordResetTest.php
```php
<?php

use App\Models\Usuario;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::resetPasswords());
});

test('reset password link screen can be rendered', function () {
    $response = $this->get(route('password.request'));

    $response->assertOk();
});

test('reset password link can be requested', function () {
    Notification::fake();

    $usuario = Usuario::factory()->create();

    $this->post(route('password.request'), [
        'correo' => $usuario->correo,
    ]);

    Notification::assertSentTo($usuario, ResetPassword::class);
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $usuario = Usuario::factory()->create();

    $this->post(route('password.request'), [
        'correo' => $usuario->correo,
    ]);

    Notification::assertSentTo(
        $usuario,
        ResetPassword::class,
        function ($notification) use ($usuario) {
            $response = $this->get(route('password.reset', [
                'token' => $notification->token,
                'email' => $usuario->correo,
            ]));

            $response->assertOk();

            return true;
        }
    );
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $usuario = Usuario::factory()->create();

    $this->post(route('password.request'), [
        'correo' => $usuario->correo,
    ]);

    Notification::assertSentTo(
        $usuario,
        ResetPassword::class,
        function ($notification) use ($usuario) {
            $response = $this->post(route('password.update'), [
                'token' => $notification->token,
                'correo' => $usuario->correo,
                'password' => 'NuevaPassword123!',
                'password_confirmation' => 'NuevaPassword123!',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login', absolute: false));

            return true;
        }
    );

    expect(password_verify(
        'NuevaPassword123!',
        $usuario->fresh()->contrasena
    ))->toBeTrue();
});
```

## ARCHIVO: tests\Feature\Auth\RegistrationTest.php
```php
<?php

use App\Models\Usuario;
use Laravel\Fortify\Features;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register with the buyer role and an active cart', function () {
    $correo = fake()->unique()->safeEmail();

    $response = $this->post(route('register.store'), [
        'nombre' => 'John',
        'apellidos' => 'Doe',
        'correo' => $correo,
        'contrasena' => 'password',
        'contrasena_confirmation' => 'password',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();

    $usuario = Usuario::where('correo', $correo)->firstOrFail();

    expect($usuario->activo)->toBeTrue()
        ->and($usuario->roles()->pluck('nombre')->all())
        ->toBe(['comprador']);

    $this->assertDatabaseHas('carritos', [
        'id_usuario' => $usuario->id_usuario,
        'estado' => 'activo',
    ]);
});



test('public registration cannot assign the administrator role', function () {
    $response = $this->post(route('register.store'), [
        'nombre' => 'John',
        'apellidos' => 'Doe',
        'correo' => 'admin-attempt@example.com',
        'contrasena' => 'password',
        'contrasena_confirmation' => 'password',
        'rol' => 'administrador',
    ]);

    $response->assertSessionHasNoErrors();

    $usuario = Usuario::where('correo', 'admin-attempt@example.com')->firstOrFail();

    expect($usuario->roles()->pluck('nombre')->all())
        ->toBe(['comprador']);

    expect($usuario->roles()->where('roles.nombre', 'administrador')->exists())
        ->toBeFalse();
});

```

## ARCHIVO: tests\Feature\Auth\TwoFactorChallengeTest.php
```php
<?php

use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());
});

test('two factor challenge redirects to login when not authenticated', function () {
    $response = $this->get(route('two-factor.login'));

    $response->assertRedirect(route('login'));
});

test('two factor challenge can be rendered', function () {
    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('two-factor.login'));
});

```

## ARCHIVO: tests\Pest.php
```php
<?php

use Tests\TestCase;
/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

```

## ARCHIVO: phpunit.xml
```php
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         colors="true"
>
    <testsuites>
        <testsuite name="Unit">
            <directory>tests/Unit</directory>
        </testsuite>
        <testsuite name="Feature">
            <directory>tests/Feature</directory>
        </testsuite>
    </testsuites>
    <source>
        <include>
            <directory>app</directory>
        </include>
    </source>
    <php>
        <env name="APP_ENV" value="testing"/>
        <env name="APP_MAINTENANCE_DRIVER" value="file"/>
        <env name="BCRYPT_ROUNDS" value="4"/>
        <env name="BROADCAST_CONNECTION" value="null"/>
        <env name="CACHE_STORE" value="array"/>

        <env name="DB_CONNECTION" value="mysql"/>
        <env name="DB_HOST" value="127.0.0.1"/>
        <env name="DB_PORT" value="3306"/>
        <env name="DB_DATABASE" value="tecnomercado_laravel"/>
        <env name="DB_USERNAME" value="root"/>

        <env name="DB_URL" value=""/>
        <env name="MAIL_MAILER" value="array"/>
        <env name="QUEUE_CONNECTION" value="sync"/>
        <env name="SESSION_DRIVER" value="array"/>
        <env name="PULSE_ENABLED" value="false"/>
        <env name="TELESCOPE_ENABLED" value="false"/>
        <env name="NIGHTWATCH_ENABLED" value="false"/>
    </php>
</phpunit>

```

# 9. DOCUMENTACION

## ARCHIVO: contexto_tecnomercado.txt
```php

=== FILE: composer.json ===
{
    "$schema": "https://getcomposer.org/schema.json",
    "name": "laravel/livewire-starter-kit",
    "type": "project",
    "description": "The official Laravel starter kit for Livewire.",
    "keywords": [
        "laravel",
        "framework"
    ],
    "license": "MIT",
    "require": {
        "php": "^8.3",
        "laravel/chisel": "^0.1.0",
        "laravel/fortify": "^1.37.2",
        "laravel/framework": "^13.17",
        "laravel/tinker": "^3.0",
        "livewire/blaze": "^1.0",
        "livewire/flux": "^2.13.1",
        "livewire/livewire": "^4.1"
    },
    "require-dev": {
        "fakerphp/faker": "^1.24",
        "larastan/larastan": "^3.9",
        "laravel/boost": "^2.2",
        "laravel/pail": "^1.2.5",
        "laravel/pao": "^1.0.6",
        "laravel/pint": "^1.27",
        "laravel/sail": "^1.53",
        "mockery/mockery": "^1.6",
        "nunomaduro/collision": "^8.9.3",
        "pestphp/pest": "^5.3",
        "pestphp/pest-plugin-laravel": "^5.0"
    },
    "autoload": {
        "psr-4": {
            "App\\": "app/",
            "Database\\Factories\\": "database/factories/",
            "Database\\Seeders\\": "database/seeders/"
        }
    },
    "autoload-dev": {
        "psr-4": {
            "Tests\\": "tests/"
        }
    },
    "scripts": {
        "setup": [
            "composer install",
            "@php -r \"file_exists('.env') || copy('.env.example', '.env');\"",
            "@php artisan key:generate",
            "@php artisan migrate --force",
            "npm install",
            "npm run build"
        ],
        "dev": [
            "Composer\\Config::disableProcessTimeout",
            "@php artisan dev"
        ],
        "lint": [
            "pint --parallel"
        ],
        "lint:check": [
            "pint --parallel --test"
        ],
        "ci:check": [
            "Composer\\Config::disableProcessTimeout",
            "@test"
        ],
        "types:check": [
            "phpstan analyse"
        ],
        "test": [
            "@php artisan config:clear --ansi",
            "@lint:check",
            "@types:check",
            "@php artisan test"
        ],
        "post-autoload-dump": [
            "Illuminate\\Foundation\\ComposerScripts::postAutoloadDump",
            "@php artisan package:discover --ansi"
        ],
        "post-update-cmd": [
            "@php artisan vendor:publish --tag=laravel-assets --ansi --force",
            "@php artisan boost:update --ansi"
        ],
        "post-root-package-install": [
            "@php -r \"file_exists('.env') || copy('.env.example', '.env');\""
        ],
        "post-create-project-cmd": [
            "@php artisan key:generate --ansi",
            "@php -r \"file_exists('database/database.sqlite') || touch('database/database.sqlite');\"",
            "@php artisan migrate --graceful --ansi"
        ],
        "pre-package-uninstall": [
            "Illuminate\\Foundation\\ComposerScripts::prePackageUninstall"
        ]
    },
    "extra": {
        "laravel": {
            "dont-discover": [],
            "installer": {
                "post-create-project": []
            }
        }
    },
    "config": {
        "optimize-autoloader": true,
        "preferred-install": "dist",
        "sort-packages": true,
        "allow-plugins": {
            "pestphp/pest-plugin": true,
            "php-http/discovery": true
        }
    },
    "minimum-stability": "stable",
    "prefer-stable": true
}
=== FILE: phpunit.xml ===
<?xml version="1.0" encoding="UTF-8"?>
<phpunit xmlns:xsi="http://www.w3.org/2001/XMLSchema-instance"
         xsi:noNamespaceSchemaLocation="vendor/phpunit/phpunit/phpunit.xsd"
         bootstrap="vendor/autoload.php"
         colors="true"
>
    <testsuites>
        <testsuite name="Unit">
            <directory>tests/Unit</directory>
        </testsuite>
        <testsuite name="Feature">
            <directory>tests/Feature</directory>
        </testsuite>
    </testsuites>
    <source>
        <include>
            <directory>app</directory>
        </include>
    </source>
    <php>
        <env name="APP_ENV" value="testing"/>
        <env name="APP_MAINTENANCE_DRIVER" value="file"/>
        <env name="BCRYPT_ROUNDS" value="4"/>
        <env name="BROADCAST_CONNECTION" value="null"/>
        <env name="CACHE_STORE" value="array"/>

        <env name="DB_CONNECTION" value="mysql"/>
        <env name="DB_HOST" value="127.0.0.1"/>
        <env name="DB_PORT" value="3306"/>
        <env name="DB_DATABASE" value="tecnomercado_laravel"/>
        <env name="DB_USERNAME" value="root"/>

        <env name="DB_URL" value=""/>
        <env name="MAIL_MAILER" value="array"/>
        <env name="QUEUE_CONNECTION" value="sync"/>
        <env name="SESSION_DRIVER" value="array"/>
        <env name="PULSE_ENABLED" value="false"/>
        <env name="TELESCOPE_ENABLED" value="false"/>
        <env name="NIGHTWATCH_ENABLED" value="false"/>
    </php>
</phpunit>

=== FILE: .\routes\console.php ===
<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;
use Illuminate\Support\Facades\Schedule;


Schedule::command('pedidos:procesar-vencidos')
    ->everyMinute()
    ->withoutOverlapping();

Schedule::command('publicaciones:reactivar-pausadas')
    ->everyMinute()
    ->withoutOverlapping();


Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

=== FILE: .\routes\settings.php ===
<?php

use Illuminate\Support\Facades\Route;

Route::middleware(['auth', 'cuenta.activa'])->group(function () {
    Route::redirect('settings', 'settings/profile');

    Route::livewire('settings/profile', 'pages::settings.profile')
        ->name('profile.edit');
});

Route::middleware(['auth', 'cuenta.activa', 'verified'])->group(function () {
    Route::livewire('settings/appearance', 'pages::settings.appearance')
        ->name('appearance.edit');

    Route::livewire('settings/security', 'pages::settings.security')
        ->middleware(['password.confirm'])
        ->name('security.edit');
});

Route::get('.well-known/passkey-endpoints', function () {
    return response()->json([
        'enroll' => route('security.edit'),
        'manage' => route('security.edit'),
    ]);
})->name('well-known.passkeys');

=== FILE: .\routes\web.php ===
<?php

use Illuminate\Support\Facades\Route;

Route::view('/', 'welcome')->name('home');

/**Route::middleware(['auth', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});**/

Route::middleware(['auth', 'cuenta.activa', 'verified'])->group(function () {
    Route::view('dashboard', 'dashboard')->name('dashboard');
});

require __DIR__.'/settings.php';

=== FILE: .\database\migrations\0001_01_01_000000_create_users_table.php ===
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('users', function (Blueprint $table) {
            $table->id();
            $table->string('name');
            $table->string('email')->unique();
            $table->timestamp('email_verified_at')->nullable();
            $table->string('password');
            $table->rememberToken();
            $table->timestamps();
        });

        Schema::create('password_reset_tokens', function (Blueprint $table) {
            $table->string('email')->primary();
            $table->string('token');
            $table->timestamp('created_at')->nullable();
        });

        Schema::create('sessions', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->foreignId('user_id')->nullable()->index();
            $table->string('ip_address', 45)->nullable();
            $table->text('user_agent')->nullable();
            $table->longText('payload');
            $table->integer('last_activity')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('users');
        Schema::dropIfExists('password_reset_tokens');
        Schema::dropIfExists('sessions');
    }
};

=== FILE: .\database\migrations\0001_01_01_000001_create_cache_table.php ===
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('cache', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->mediumText('value');
            $table->bigInteger('expiration')->index();
        });

        Schema::create('cache_locks', function (Blueprint $table) {
            $table->string('key')->primary();
            $table->string('owner');
            $table->bigInteger('expiration')->index();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('cache');
        Schema::dropIfExists('cache_locks');
    }
};

=== FILE: .\database\migrations\0001_01_01_000002_create_jobs_table.php ===
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('jobs', function (Blueprint $table) {
            $table->id();
            $table->string('queue')->index();
            $table->longText('payload');
            $table->unsignedSmallInteger('attempts');
            $table->unsignedInteger('reserved_at')->nullable();
            $table->unsignedInteger('available_at');
            $table->unsignedInteger('created_at');
        });

        Schema::create('job_batches', function (Blueprint $table) {
            $table->string('id')->primary();
            $table->string('name');
            $table->integer('total_jobs');
            $table->integer('pending_jobs');
            $table->integer('failed_jobs');
            $table->longText('failed_job_ids');
            $table->mediumText('options')->nullable();
            $table->integer('cancelled_at')->nullable();
            $table->integer('created_at');
            $table->integer('finished_at')->nullable();
        });

        Schema::create('failed_jobs', function (Blueprint $table) {
            $table->id();
            $table->string('uuid')->unique();
            $table->string('connection');
            $table->string('queue');
            $table->longText('payload');
            $table->longText('exception');
            $table->timestamp('failed_at')->useCurrent();

            $table->index(['connection', 'queue', 'failed_at']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('jobs');
        Schema::dropIfExists('job_batches');
        Schema::dropIfExists('failed_jobs');
    }
};

=== FILE: .\database\migrations\2024_01_01_000000_create_passkeys_table.php ===
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('passkeys', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained()->cascadeOnDelete();
            $table->string('name');
            $table->string('credential_id')->unique();
            $table->json('credential');
            $table->timestamp('last_used_at')->nullable();
            $table->timestamps();

            $table->index('user_id');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('passkeys');
    }
};

=== FILE: .\database\migrations\2025_08_14_170933_add_two_factor_columns_to_users_table.php ===
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->text('two_factor_secret')->after('password')->nullable();
            $table->text('two_factor_recovery_codes')->after('two_factor_secret')->nullable();
            $table->timestamp('two_factor_confirmed_at')->after('two_factor_recovery_codes')->nullable();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropColumn([
                'two_factor_secret',
                'two_factor_recovery_codes',
                'two_factor_confirmed_at',
            ]);
        });
    }
};

=== FILE: .\database\migrations\2026_11_02_224604_create_usuarios_table.php ===

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuarios', function (Blueprint $table) {

            // Identificador principal
            $table->bigIncrements('id_usuario');

            // Datos personales
            $table->string('nombre', 100);
            $table->string('apellidos', 150);

            // Datos de acceso
            $table->string('correo', 255)->unique();
            $table->string('contrasena', 255);

            // VerificaciÃ³n del correo
            $table->timestamp('correo_verificado_en')->nullable();

            // Estado de la cuenta
            $table->boolean('activo')->default(true);

            // Fechas de creaciÃ³n y actualizaciÃ³n
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};

=== FILE: .\database\migrations\2026_11_02_230341_create_roles_table.php ===
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('usuario_roles', function (Blueprint $table) {
            $table->unsignedBigInteger('id_usuario');
            $table->unsignedBigInteger('id_rol');

            $table->timestamps();

            $table->primary(['id_usuario', 'id_rol']);

            $table->foreign('id_usuario')
                ->references('id_usuario')
                ->on('usuarios')
                ->cascadeOnDelete();

            $table->foreign('id_rol')
                ->references('id_rol')
                ->on('roles')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuario_roles');
    }
};

=== FILE: .\database\migrations\2026_11_02_230342_create_usuario_roles_table.php ===
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('roles', function (Blueprint $table) {
            $table->bigIncrements('id_rol');
            $table->string('nombre', 50)->unique();
            $table->string('descripcion', 255)->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('roles');
    }
};

=== FILE: .\database\migrations\2026_11_02_230353_create_vendedores_table.php ===
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('vendedores', function (Blueprint $table) {
            $table->bigIncrements('id_vendedor');

            $table->unsignedBigInteger('id_usuario')->unique();

            $table->string('nombre_comercial', 150);
            $table->text('descripcion')->nullable();
            $table->string('telefono_contacto', 25)->nullable();
            $table->string('estado', 20);

            $table->timestamps();

            $table->foreign('id_usuario')
                ->references('id_usuario')
                ->on('usuarios')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('vendedores');
    }
};

=== FILE: .\database\migrations\2026_11_02_230407_create_categorias_table.php ===
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('categorias', function (Blueprint $table) {
            $table->bigIncrements('id_categoria');

            $table->string('nombre', 100)->unique();
            $table->string('descripcion', 255)->nullable();
            $table->boolean('activa')->default(true);

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('categorias');
    }
};

=== FILE: .\database\migrations\2026_11_02_230422_create_productos_table.php ===
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('productos', function (Blueprint $table) {
            $table->bigIncrements('id_producto');

            $table->unsignedBigInteger('id_vendedor');
            $table->unsignedBigInteger('id_categoria');

            $table->string('nombre', 150);
            $table->text('descripcion');
            $table->decimal('precio', 10, 2);

            $table->string('imagen_principal', 255)->nullable();
            $table->string('imagen_2', 255)->nullable();
            $table->string('imagen_3', 255)->nullable();
            $table->string('imagen_4', 255)->nullable();
            $table->string('imagen_5', 255)->nullable();
            $table->string('imagen_6', 255)->nullable();
            $table->string('imagen_7', 255)->nullable();
            $table->string('video', 255)->nullable();

            $table->boolean('activo')->default(true);

            $table->timestamps();

            $table->foreign('id_vendedor')
                ->references('id_vendedor')
                ->on('vendedores')
                ->restrictOnDelete();

            $table->foreign('id_categoria')
                ->references('id_categoria')
                ->on('categorias')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('productos');
    }
};

=== FILE: .\database\migrations\2026_11_02_230431_create_inventarios_table.php ===
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('inventarios', function (Blueprint $table) {
            $table->bigIncrements('id_inventario');

            $table->unsignedBigInteger('id_producto')->unique();

            $table->unsignedInteger('stock_fisico')->default(0);
            $table->unsignedInteger('stock_reservado')->default(0);

            $table->timestamp('updated_at')->nullable();

            $table->foreign('id_producto')
                ->references('id_producto')
                ->on('productos')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('inventarios');
    }
};

=== FILE: .\database\migrations\2026_11_02_230442_create_favoritos_table.php ===
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('favoritos', function (Blueprint $table) {
            $table->unsignedBigInteger('id_usuario');
            $table->unsignedBigInteger('id_producto');

            $table->timestamp('created_at')->nullable();

            $table->primary(['id_usuario', 'id_producto']);

            $table->foreign('id_usuario')
                ->references('id_usuario')
                ->on('usuarios')
                ->cascadeOnDelete();

            $table->foreign('id_producto')
                ->references('id_producto')
                ->on('productos')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('favoritos');
    }
};

=== FILE: .\database\migrations\2026_11_02_230451_create_carritos_table.php ===
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('carritos', function (Blueprint $table) {
            $table->bigIncrements('id_carrito');

            $table->unsignedBigInteger('id_usuario');

            $table->string('estado', 20);

            $table->timestamps();

            $table->foreign('id_usuario')
                ->references('id_usuario')
                ->on('usuarios')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('carritos');
    }
};

=== FILE: .\database\migrations\2026_11_02_230501_create_items_carrito_table.php ===
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('items_carrito', function (Blueprint $table) {
            $table->bigIncrements('id_item_carrito');

            $table->unsignedBigInteger('id_carrito');
            $table->unsignedBigInteger('id_producto');

            $table->unsignedInteger('cantidad');

            $table->timestamps();

            $table->unique(['id_carrito', 'id_producto']);

            $table->foreign('id_carrito')
                ->references('id_carrito')
                ->on('carritos')
                ->cascadeOnDelete();

            $table->foreign('id_producto')
                ->references('id_producto')
                ->on('productos')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('items_carrito');
    }
};

=== FILE: .\database\migrations\2026_11_02_230510_create_pedidos_table.php ===
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos', function (Blueprint $table) {
            $table->bigIncrements('id_pedido');

            $table->unsignedBigInteger('id_comprador');

            $table->timestamp('fecha_solicitud');

            $table->decimal('total_referencia', 12, 2);

            $table->string('estado_general', 30);

            $table->timestamps();

            $table->foreign('id_comprador')
                ->references('id_usuario')
                ->on('usuarios')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedidos');
    }
};

=== FILE: .\database\migrations\2026_11_02_230518_create_pedidos_vendedor_table.php ===
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('pedidos_vendedor', function (Blueprint $table) {
            $table->bigIncrements('id_pedido_vendedor');

            $table->unsignedBigInteger('id_pedido');
            $table->unsignedBigInteger('id_vendedor');

            $table->decimal('subtotal_referencia', 12, 2);

            $table->string('estado', 30);

            $table->timestamp('fecha_respuesta')->nullable();

            $table->timestamps();

            $table->unique(['id_pedido', 'id_vendedor']);

            $table->foreign('id_pedido')
                ->references('id_pedido')
                ->on('pedidos')
                ->restrictOnDelete();

            $table->foreign('id_vendedor')
                ->references('id_vendedor')
                ->on('vendedores')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('pedidos_vendedor');
    }
};

=== FILE: .\database\migrations\2026_11_02_230524_create_detalles_pedido_table.php ===
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('detalles_pedido', function (Blueprint $table) {
            $table->bigIncrements('id_detalle_pedido');

            $table->unsignedBigInteger('id_pedido_vendedor');
            $table->unsignedBigInteger('id_producto');

            $table->string('nombre_producto', 150);

            $table->unsignedInteger('cantidad');

            $table->decimal('precio_unitario_referencia', 10, 2);

            $table->timestamps();

            $table->foreign('id_pedido_vendedor')
                ->references('id_pedido_vendedor')
                ->on('pedidos_vendedor')
                ->restrictOnDelete();

            $table->foreign('id_producto')
                ->references('id_producto')
                ->on('productos')
                ->restrictOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('detalles_pedido');
    }
};

=== FILE: .\database\migrations\2026_11_02_230533_create_notificaciones_table.php ===
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('notificaciones', function (Blueprint $table) {
            $table->bigIncrements('id_notificacion');

            $table->unsignedBigInteger('id_usuario');
            $table->unsignedBigInteger('id_pedido_vendedor')->nullable();

            $table->string('tipo', 50);
            $table->text('mensaje');

            $table->boolean('leida')->default(false);

            $table->timestamp('fecha_lectura')->nullable();
            $table->timestamp('created_at')->nullable();

            $table->foreign('id_usuario')
                ->references('id_usuario')
                ->on('usuarios')
                ->cascadeOnDelete();

            $table->foreign('id_pedido_vendedor')
                ->references('id_pedido_vendedor')
                ->on('pedidos_vendedor')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('notificaciones');
    }
};

=== FILE: .\database\migrations\2026_11_02_230540_create_historial_estados_pedido_table.php ===
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('historial_estados_pedido', function (Blueprint $table) {
            $table->bigIncrements('id_historial');

            $table->unsignedBigInteger('id_pedido_vendedor');

            $table->string('estado', 30);

            $table->text('comentario')->nullable();

            $table->timestamp('fecha_cambio');

            $table->unsignedBigInteger('id_usuario_responsable')->nullable();

            $table->timestamp('created_at')->nullable();

            $table->foreign('id_pedido_vendedor')
                ->references('id_pedido_vendedor')
                ->on('pedidos_vendedor')
                ->restrictOnDelete();

            $table->foreign('id_usuario_responsable')
                ->references('id_usuario')
                ->on('usuarios')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('historial_estados_pedido');
    }
};

=== FILE: .\database\migrations\2026_11_08_165350_add_remember_token_to_usuarios_table.php ===
<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->rememberToken();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('usuarios', function (Blueprint $table) {
            $table->dropRememberToken();
        });
    }
};
=== FILE: .\database\migrations\2026_11_18_143133_add_responses_to_order_details_and_notifications.php ===

<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('detalles_pedido', function (Blueprint $table) {
            $table->string('estado_respuesta', 20)
                ->default('pendiente');

            $table->boolean('disponibilidad_producto')
                ->nullable();

            $table->text('motivo_respuesta')
                ->nullable();

            $table->boolean('dar_de_baja_publicacion')
                ->nullable();

            $table->text('justificacion_publicacion')
                ->nullable();

            $table->timestamp('fecha_respuesta')
                ->nullable();
        });

        Schema::create('historial_respuestas_producto', function (Blueprint $table) {
            $table->bigIncrements('id_historial_respuesta');

            $table->unsignedBigInteger('id_detalle_pedido');
            $table->unsignedBigInteger('id_usuario_responsable')->nullable();

            $table->string('estado_anterior', 20)->nullable();
            $table->string('estado_nuevo', 20);

            $table->boolean('disponibilidad_producto')->nullable();
            $table->text('motivo_respuesta')->nullable();
            $table->boolean('dar_de_baja_publicacion')->nullable();
            $table->text('justificacion_publicacion')->nullable();

            $table->timestamp('fecha_respuesta');
            $table->timestamp('created_at')->nullable();

            $table->foreign('id_detalle_pedido')
                ->references('id_detalle_pedido')
                ->on('detalles_pedido')
                ->restrictOnDelete();

            $table->foreign('id_usuario_responsable')
                ->references('id_usuario')
                ->on('usuarios')
                ->nullOnDelete();
        });

        Schema::table('notificaciones', function (Blueprint $table) {
            $table->unsignedBigInteger('id_detalle_pedido')->nullable();

            $table->foreign('id_detalle_pedido')
                ->references('id_detalle_pedido')
                ->on('detalles_pedido')
                ->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('notificaciones', function (Blueprint $table) {
            $table->dropForeign(['id_detalle_pedido']);
            $table->dropColumn('id_detalle_pedido');
        });

        Schema::dropIfExists('historial_respuestas_producto');

        Schema::table('detalles_pedido', function (Blueprint $table) {
            $table->dropColumn([
                'estado_respuesta',
                'disponibilidad_producto',
                'motivo_respuesta',
                'dar_de_baja_publicacion',
                'justificacion_publicacion',
                'fecha_respuesta',
            ]);
        });
    }
};

=== FILE: .\database\migrations\2026_11_23_042213_agregar_plazo_respuesta_a_pedidos_vendedor_tabla.php ===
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

=== FILE: .\database\migrations\2026_11_23_042214_crear_incidencias_vendedor_tabla.php ===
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

            // Evita duplicar la numeraciÃ³n de incidencias de un vendedor.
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

=== FILE: .\database\migrations\2026_11_23_042216_crear_sanciones_vendedor_tabla.php ===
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
            // umbral, como una amonestaciÃ³n y una suspensiÃ³n.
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

=== FILE: .\database\migrations\2026_11_23_042217_agregar_periodo_pausa_a_productos_tabla.php ===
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

=== FILE: .\database\migrations\2026_11_23_190245_agregar_accion_publicacion_a_detalles_y_historial_respuestas.php ===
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

=== FILE: .\database\factories\UserFactory.php ===
<?php

namespace Database\Factories;

use App\Models\User;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Str;

/**
 * @extends Factory<User>
 */
class UserFactory extends Factory
{
    /**
     * The current password being used by the factory.
     */
    protected static ?string $password;

    /**
     * Define the model's default state.
     *
     * @return array<string, mixed>
     */
    public function definition(): array
    {
        return [
            'name' => fake()->name(),
            'email' => fake()->unique()->safeEmail(),
            'email_verified_at' => now(),
            'password' => static::$password ??= Hash::make('password'),
            'remember_token' => Str::random(10),
            'two_factor_secret' => null,
            'two_factor_recovery_codes' => null,
            'two_factor_confirmed_at' => null,
        ];
    }

    /**
     * Indicate that the model's email address should be unverified.
     */
    public function unverified(): static
    {
        return $this->state(fn (array $attributes) => [
            'email_verified_at' => null,
        ]);
    }

    /**
     * Indicate that the model has two-factor authentication configured.
     */
    public function withTwoFactor(): static
    {
        return $this->state(fn (array $attributes) => [
            'two_factor_secret' => encrypt('secret'),
            'two_factor_recovery_codes' => encrypt(json_encode(['recovery-code-1'])),
            'two_factor_confirmed_at' => now(),
        ]);
    }
}

=== FILE: .\database\factories\UsuarioFactory.php ===
<?php

namespace Database\Factories;

use App\Models\Usuario;
use Illuminate\Database\Eloquent\Factories\Factory;

/**
 * @extends Factory<Usuario>
 */
class UsuarioFactory extends Factory
{
    protected $model = Usuario::class;

    public function definition(): array
    {
        return [
            'nombre' => fake()->firstName(),
            'apellidos' => fake()->lastName(),
            'correo' => fake()->unique()->safeEmail(),
            'contrasena' => 'password',
            'activo' => true,
        ];
    }
}
=== FILE: .\app\Models\Carrito.php ===
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Carrito extends Model
{
    protected $table = 'carritos';

    protected $primaryKey = 'id_carrito';

    protected $fillable = [
        'id_usuario',
        'estado',
    ];


    /*** Usuario propietario del carrito.*/
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(
            Usuario::class,
            'id_usuario',
            'id_usuario'
        );
    }

    /*** ArtÃ­culos que contiene el carrito.*/
    public function items(): HasMany
    {
        return $this->hasMany(
            ItemCarrito::class,
            'id_carrito',
            'id_carrito'
        );
    }
}

=== FILE: .\app\Models\Categoria.php ===
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Categoria extends Model
{
    protected $table = 'categorias';

    protected $primaryKey = 'id_categoria';

    protected $fillable = [
        'nombre',
        'descripcion',
        'activa',
    ];

    protected function casts(): array
    {
        return [
            'activa' => 'boolean',
        ];
    }

    /*** Productos pertenecientes a esta categorÃ­a.*/
    public function productos(): HasMany
    {
        return $this->hasMany(
            Producto::class,
            'id_categoria',
            'id_categoria'
        );
    }
}

=== FILE: .\app\Models\DetallePedido.php ===
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class DetallePedido extends Model
{
    protected $table = 'detalles_pedido';

    protected $primaryKey = 'id_detalle_pedido';

    protected $fillable = [
        'id_pedido_vendedor',
        'id_producto',
        'nombre_producto',
        'cantidad',
        'precio_unitario_referencia',
        'estado_respuesta',
        'disponibilidad_producto',
        'motivo_respuesta',
        'dar_de_baja_publicacion',
        'justificacion_publicacion',
        'fecha_respuesta',
        'accion_publicacion',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
            'precio_unitario_referencia' => 'decimal:2',
            'disponibilidad_producto' => 'boolean',
            'dar_de_baja_publicacion' => 'boolean',
            'fecha_respuesta' => 'datetime',
        ];
    }

    /**
     * Solicitud del vendedor a la que pertenece este detalle.
     */
    public function pedidoVendedor(): BelongsTo
    {
        return $this->belongsTo(
            PedidoVendedor::class,
            'id_pedido_vendedor',
            'id_pedido_vendedor'
        );
    }

    /**
     * Producto al que corresponde este detalle.
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(
            Producto::class,
            'id_producto',
            'id_producto'
        );
    }

    /**
     * Historial de respuestas registradas para este producto solicitado.
     */
    public function historialRespuestas(): HasMany
    {
        return $this->hasMany(
            HistorialRespuestaProducto::class,
            'id_detalle_pedido',
            'id_detalle_pedido'
        );
    }

    /**
     * Notificaciones relacionadas con este detalle del pedido.
     */
    public function notificaciones(): HasMany
    {
        return $this->hasMany(
            Notificacion::class,
            'id_detalle_pedido',
            'id_detalle_pedido'
        );
    }
}

=== FILE: .\app\Models\Favorito.php ===
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class Favorito extends Pivot
{
    protected $table = 'favoritos';

    protected $fillable = [
        'id_usuario',
        'id_producto',
    ];

    public $timestamps = false;

    protected function casts(): array
    {
        return [
            'created_at' => 'datetime',
        ];
    }
}

=== FILE: .\app\Models\HistorialEstadoPedido.php ===
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistorialEstadoPedido extends Model
{
    protected $table = 'historial_estados_pedido';

    protected $primaryKey = 'id_historial';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_pedido_vendedor',
        'estado',
        'comentario',
        'fecha_cambio',
        'id_usuario_responsable',
    ];

    protected function casts(): array
    {
        return [
            'fecha_cambio' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Solicitud del vendedor cuyo estado se modificÃ³.
     */
    public function pedidoVendedor(): BelongsTo
    {
        return $this->belongsTo(
            PedidoVendedor::class,
            'id_pedido_vendedor',
            'id_pedido_vendedor'
        );
    }

    /**
     * Usuario responsable del cambio de estado.
     *
     * Puede ser null si el usuario fue eliminado.
     */
    public function usuarioResponsable(): BelongsTo
    {
        return $this->belongsTo(
            Usuario::class,
            'id_usuario_responsable',
            'id_usuario'
        );
    }
}

=== FILE: .\app\Models\HistorialRespuestaProducto.php ===
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class HistorialRespuestaProducto extends Model
{
    protected $table = 'historial_respuestas_producto';

    protected $primaryKey = 'id_historial_respuesta';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_detalle_pedido',
        'id_usuario_responsable',
        'estado_anterior',
        'estado_nuevo',
        'disponibilidad_producto',
        'motivo_respuesta',
        'dar_de_baja_publicacion',
        'justificacion_publicacion',
        'fecha_respuesta',
        'accion_publicacion',
    ];

    protected function casts(): array
    {
        return [
            'disponibilidad_producto' => 'boolean',
            'dar_de_baja_publicacion' => 'boolean',
            'fecha_respuesta' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Detalle del pedido cuya respuesta fue registrada.
     */
    public function detallePedido(): BelongsTo
    {
        return $this->belongsTo(
            DetallePedido::class,
            'id_detalle_pedido',
            'id_detalle_pedido'
        );
    }

    /**
     * Usuario responsable de registrar la respuesta.
     */
    public function usuarioResponsable(): BelongsTo
    {
        return $this->belongsTo(
            Usuario::class,
            'id_usuario_responsable',
            'id_usuario'
        );
    }
}

=== FILE: .\app\Models\Inventario.php ===
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Inventario extends Model
{
    protected $table = 'inventarios';

    protected $primaryKey = 'id_inventario';

    public const CREATED_AT = null;

    protected $fillable = [
        'id_producto',
        'stock_fisico',
        'stock_reservado',
    ];

    protected function casts(): array
    {
        return [
            'stock_fisico' => 'integer',
            'stock_reservado' => 'integer',
        ];
    }

    /**
     * Calcula las unidades disponibles para venta.
     */
    protected function stockDisponible(): Attribute
    {
        return Attribute::make(
            get: fn (): int => $this->stock_fisico - $this->stock_reservado
        );
    }

    /**
     * Producto al que pertenece este inventario.
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(
            Producto::class,
            'id_producto',
            'id_producto'
        );
    }
}

=== FILE: .\app\Models\ItemCarrito.php ===
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ItemCarrito extends Model
{
    protected $table = 'items_carrito';

    protected $primaryKey = 'id_item_carrito';

    protected $fillable = [
        'id_carrito',
        'id_producto',
        'cantidad',
    ];

    protected function casts(): array
    {
        return [
            'cantidad' => 'integer',
        ];
    }

    /**
     * Carrito al que pertenece el artÃ­culo.
     */
    public function carrito(): BelongsTo
    {
        return $this->belongsTo(
            Carrito::class,
            'id_carrito',
            'id_carrito'
        );
    }

    /**
     * Producto agregado al carrito.
     */
    public function producto(): BelongsTo
    {
        return $this->belongsTo(
            Producto::class,
            'id_producto',
            'id_producto'
        );
    }
}

=== FILE: .\app\Models\Notificacion.php ===
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class Notificacion extends Model
{
    protected $table = 'notificaciones';

    protected $primaryKey = 'id_notificacion';

    public const UPDATED_AT = null;

    protected $fillable = [
        'id_usuario',
        'id_pedido_vendedor',
        'id_detalle_pedido',
        'tipo',
        'mensaje',
        'leida',
        'fecha_lectura',
    ];

    protected function casts(): array
    {
        return [
            'leida' => 'boolean',
            'fecha_lectura' => 'datetime',
            'created_at' => 'datetime',
        ];
    }

    /**
     * Usuario que recibe la notificaciÃ³n.
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(
            Usuario::class,
            'id_usuario',
            'id_usuario'
        );
    }

    /**
     * Solicitud de vendedor relacionada con la notificaciÃ³n.
     */
    public function pedidoVendedor(): BelongsTo
    {
        return $this->belongsTo(
            PedidoVendedor::class,
            'id_pedido_vendedor',
            'id_pedido_vendedor'
        );
    }

    /**
     * Producto especÃ­fico al que hace referencia la notificaciÃ³n.
     */
    public function detallePedido(): BelongsTo
    {
        return $this->belongsTo(
            DetallePedido::class,
            'id_detalle_pedido',
            'id_detalle_pedido'
        );
    }
}

=== FILE: .\app\Models\Pedido.php ===
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Pedido extends Model
{
    protected $table = 'pedidos';

    protected $primaryKey = 'id_pedido';

    protected $fillable = [
        'id_comprador',
        'fecha_solicitud',
        'total_referencia',
        'estado_general',
    ];

    protected function casts(): array
    {
        return [
            'fecha_solicitud' => 'datetime',
            'total_referencia' => 'decimal:2',
        ];
    }

    /**
     * Comprador que realizÃ³ el pedido.
     */
    public function comprador(): BelongsTo
    {
        return $this->belongsTo(
            Usuario::class,
            'id_comprador',
            'id_usuario'
        );
    }

    /**
     * Solicitudes individuales generadas para los vendedores.
     */
    public function pedidosVendedor(): HasMany
    {
        return $this->hasMany(
            PedidoVendedor::class,
            'id_pedido',
            'id_pedido'
        );
    }
}

=== FILE: .\app\Models\PedidoVendedor.php ===
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PedidoVendedor extends Model
{
    protected $table = 'pedidos_vendedor';

    protected $primaryKey = 'id_pedido_vendedor';

    protected $fillable = [
        'id_pedido',
        'id_vendedor',
        'subtotal_referencia',
        'estado',
        'fecha_respuesta',
        'fecha_limite_respuesta',
    ];

    protected function casts(): array
    {
        return [
            'subtotal_referencia' => 'decimal:2',
            'fecha_respuesta' => 'datetime',
            'fecha_limite_respuesta' => 'datetime',
        ];
    }

    /**
     * Pedido general al que pertenece esta solicitud.
     */
    public function pedido(): BelongsTo
    {
        return $this->belongsTo(
            Pedido::class,
            'id_pedido',
            'id_pedido'
        );
    }

    /**
     * Vendedor que recibe esta solicitud.
     */
    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(
            Vendedor::class,
            'id_vendedor',
            'id_vendedor'
        );
    }

    /**
     * Detalles de productos incluidos en esta solicitud.
     */
    public function detalles(): HasMany
    {
        return $this->hasMany(
            DetallePedido::class,
            'id_pedido_vendedor',
            'id_pedido_vendedor'
        );
    }

    /**
     * Historial de cambios de estado de esta solicitud.
     */
    public function historialEstados(): HasMany
    {
        return $this->hasMany(
            HistorialEstadoPedido::class,
            'id_pedido_vendedor',
            'id_pedido_vendedor'
        );
    }

    /**
     * Notificaciones relacionadas con esta solicitud.
     */
    public function notificaciones(): HasMany
    {
        return $this->hasMany(
            Notificacion::class,
            'id_pedido_vendedor',
            'id_pedido_vendedor'
        );
    }

}

=== FILE: .\app\Models\Producto.php ===
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;


class Producto extends Model
{
    protected $table = 'productos';

    protected $primaryKey = 'id_producto';

    protected $fillable = [
        'id_vendedor',
        'id_categoria',
        'nombre',
        'descripcion',
        'precio',
        'imagen_principal',
        'imagen_2',
        'imagen_3',
        'imagen_4',
        'imagen_5',
        'imagen_6',
        'imagen_7',
        'video',
        'activo',
    ];

    protected function casts(): array
    {
        return [
            'precio' => 'decimal:2',
            'activo' => 'boolean',
            'pausada_hasta' => 'datetime',
        ];
    }

    /**
     * CategorÃ­a a la que pertenece el producto.
     */
    public function categoria(): BelongsTo
    {
        return $this->belongsTo(
            Categoria::class,
            'id_categoria',
            'id_categoria'
        );
    }

    /**
     * Vendedor propietario del producto.
     */
    public function vendedor(): BelongsTo
    {
        return $this->belongsTo(
            Vendedor::class,
            'id_vendedor',
            'id_vendedor'
        );
    }

    /**
     * Inventario asociado al producto.
     */
    public function inventario(): HasOne
    {
        return $this->hasOne(
            Inventario::class,
            'id_producto',
            'id_producto'
        );
    }

    /**
     * Usuarios que tienen este producto en favoritos.
     */
    public function usuariosQueLoMarcaronFavorito(): BelongsToMany
    {
        return $this->belongsToMany(
            Usuario::class,
            'favoritos',
            'id_producto',
            'id_usuario',
            'id_producto',
            'id_usuario'
        )
            ->using(Favorito::class)
            ->withPivot('created_at');
    }


    /**
     * ArtÃ­culos de carrito que hacen referencia a este producto.
     */
    public function itemsCarrito(): HasMany
    {
        return $this->hasMany(
            ItemCarrito::class,
            'id_producto',
            'id_producto'
        );
    }

    /**
     * Detalles de solicitudes en los que aparece este producto.
     */
    public function detallesPedido(): HasMany
    {
        return $this->hasMany(
            DetallePedido::class,
            'id_producto',
            'id_producto'
        );
    }

    /**
     * Historial de respuestas de pedidos relacionados con este producto.
     */
    public function historialRespuestasPedido(): HasManyThrough
    {
        return $this->hasManyThrough(
            HistorialRespuestaProducto::class,
            DetallePedido::class,
            'id_producto',
            'id_detalle_pedido',
            'id_producto',
            'id_detalle_pedido'
        );
    }





}

=== FILE: .\app\Models\Rol.php ===
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;

class Rol extends Model
{
    protected $table = 'roles';

    protected $primaryKey = 'id_rol';

    protected $fillable = [
        'nombre',
        'descripcion',
    ];

    /*** Usuarios que tienen asignado este rol.*/
    public function usuarios(): BelongsToMany
    {
        return $this->belongsToMany(
            Usuario::class,
            'usuario_roles',
            'id_rol',
            'id_usuario',
            'id_rol',
            'id_usuario'
        )->using(UsuarioRol::class);
    }
}

=== FILE: .\app\Models\User.php ===
<?php

namespace App\Models;

use Database\Factories\UserFactory;
use Illuminate\Contracts\Auth\MustVerifyEmail;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;
use Laravel\Fortify\Contracts\PasskeyUser;
use Laravel\Fortify\PasskeyAuthenticatable;
use Laravel\Fortify\TwoFactorAuthenticatable;

/**
 * @property int $id
 * @property string $name
 * @property string $email
 * @property Carbon|null $email_verified_at
 * @property string $password
 * @property string|null $two_factor_secret
 * @property string|null $two_factor_recovery_codes
 * @property Carbon|null $two_factor_confirmed_at
 * @property string|null $remember_token
 * @property Carbon|null $created_at
 * @property Carbon|null $updated_at
 */
#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'two_factor_secret', 'two_factor_recovery_codes', 'remember_token'])]
class User extends Authenticatable implements MustVerifyEmail, PasskeyUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable, PasskeyAuthenticatable, TwoFactorAuthenticatable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
        ];
    }

    /**
     * Get the user's initials
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1).Str::substr($initials, -1)
            : $initials;
    }
}

=== FILE: .\app\Models\Usuario.php ===
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Illuminate\Support\Str;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Relations\HasMany;


class Usuario extends Authenticatable
{
    use HasFactory, Notifiable;

    /**
     * Tabla asociada al modelo.
     */
    protected $table = 'usuarios';

    /**
     * Clave primaria personalizada.
     */
    protected $primaryKey = 'id_usuario';

    /**
     * Campos que se pueden asignar masivamente.
     */
    protected $fillable = [
        'nombre',
        'apellidos',
        'correo',
        'contrasena',
        'activo',
    ];

    /**
     * Campos que no deben exponerse.
     */
    protected $hidden = [
        'contrasena',
    ];

    /**
     * Conversiones de atributos.
     */
    protected function casts(): array
    {
        return [
            'correo_verificado_en' => 'datetime',
            'eliminado_en' => 'datetime',
            'contrasena' => 'hashed',
            'activo' => 'boolean',
        ];
    }




    /**
     * Nombre completo del usuario.
     */
    public function getNameAttribute(): string
    {
        return trim($this->nombre . ' ' . $this->apellidos);
    }

    /**
     * Correo electrÃ³nico del usuario.
     */
    public function getEmailAttribute(): string
    {
        return $this->correo;
    }

    /**
     * Obtener las iniciales del usuario.
     */
    public function initials(): string
    {
        $initials = Str::initials($this->name, true);

        return Str::length($initials) > 1
            ? Str::substr($initials, 0, 1) . Str::substr($initials, -1)
            : $initials;
    }

    /**
     * Nombre de la columna que almacena la contraseÃ±a.
     */
    public function getAuthPasswordName(): string
    {
        return 'contrasena';
    }

    /**
     * Nombre del atributo utilizado para recuperar contraseÃ±as.
     */
    public function getEmailForPasswordReset(): string
    {
        return $this->correo;
    }

    /**
     * DirecciÃ³n de correo utilizada para enviar notificaciones.
     */
    public function routeNotificationForMail($notification = null): string
    {
        return $this->correo;
    }

    /**
     * Roles que tiene asignados el usuario.
     */
    public function roles(): BelongsToMany
    {
        return $this->belongsToMany(
            Rol::class,
            'usuario_roles',
            'id_usuario',
            'id_rol',
            'id_usuario',
            'id_rol'
        )->using(UsuarioRol::class);
    }

    /**
     * Perfil de vendedor asociado al usuario.
     */
    public function vendedor(): HasOne
    {
        return $this->hasOne(
            Vendedor::class,
            'id_usuario',
            'id_usuario'
        );
    }

    /**
     * Productos guardados en favoritos por el usuario.
     */
    public function productosFavoritos(): BelongsToMany
    {
        return $this->belongsToMany(
            Producto::class,
            'favoritos',
            'id_usuario',
            'id_producto',
            'id_usuario',
            'id_producto'
        )
            ->using(Favorito::class)
            ->withPivot('created_at');

    }


    /**
     * Carritos pertenecientes al usuario.
     */
    public function carritos(): HasMany
    {
        return $this->hasMany(
            Carrito::class,
            'id_usuario',
            'id_usuario'
        );
    }

    /**
     * Pedidos realizados por el usuario como comprador.
     */
    public function pedidos(): HasMany
    {
        return $this->hasMany(
            Pedido::class,
            'id_comprador',
            'id_usuario'
        );
    }

    /**
     * Registros de historial en los que el usuario fue responsable.
     */
    public function historialesEstadosResponsable(): HasMany
    {
        return $this->hasMany(
            HistorialEstadoPedido::class,
            'id_usuario_responsable',
            'id_usuario'
        );
    }

    /**
     * Notificaciones recibidas por el usuario.
     */
    public function notificaciones(): HasMany
    {
        return $this->hasMany(
            Notificacion::class,
            'id_usuario',
            'id_usuario'
        );
    }

}

=== FILE: .\app\Models\UsuarioRol.php ===
<?php


namespace App\Models;

use Illuminate\Database\Eloquent\Relations\Pivot;

class UsuarioRol extends Pivot
{
    protected $table = 'usuario_roles';

    protected $fillable = [
        'id_usuario',
        'id_rol',
    ];

    public $timestamps = false;
}

=== FILE: .\app\Models\Vendedor.php ===
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Vendedor extends Model
{
    protected $table = 'vendedores';

    protected $primaryKey = 'id_vendedor';

    protected $fillable = [
        'id_usuario',
        'nombre_comercial',
        'descripcion',
        'telefono_contacto',
        'estado',
        'suspendido_hasta',
        'inhabilitado_permanentemente',
    ];

    protected function casts(): array
    {
        return [
            'suspendido_hasta' => 'datetime',
            'inhabilitado_permanentemente' => 'boolean',
        ];
    }


    /**
     * Usuario propietario del perfil de vendedor.
     */
    public function usuario(): BelongsTo
    {
        return $this->belongsTo(
            Usuario::class,
            'id_usuario',
            'id_usuario'
        );
    }

    /**
     * Productos publicados por el vendedor.
     */
    public function productos(): HasMany
    {
        return $this->hasMany(
            Producto::class,
            'id_vendedor',
            'id_vendedor'
        );
    }

    /**
     * Solicitudes de compra recibidas por el vendedor.
     */
    public function pedidosVendedor(): HasMany
    {
        return $this->hasMany(
            PedidoVendedor::class,
            'id_vendedor',
            'id_vendedor'
        );
    }

}

=== FILE: .\app\Http\Controllers\Controller.php ===
<?php

namespace App\Http\Controllers;

abstract class Controller
{
    //
}

=== FILE: .\app\Http\Middleware\VerificarCuentaActiva.php ===
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

class VerificarCuentaActiva
{
    public function handle(Request $request, Closure $next): Response
    {
        $usuario = Auth::user();
        $cuentaActualizada = $usuario?->fresh();

        if (
            ! $cuentaActualizada
            || ! $cuentaActualizada->activo
            || $cuentaActualizada->eliminado_en !== null
        ) {
            Auth::guard('web')->logout();

            $request->session()->invalidate();
            $request->session()->regenerateToken();

            return redirect()
                ->route('login')
                ->withErrors([
                    'correo' => 'Tu cuenta no estÃ¡ disponible para iniciar sesiÃ³n.',
                ]);
        }

        return $next($request);
    }
}

=== FILE: .\app\Http\Middleware\VerificarRol.php ===
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class VerificarRol
{
    /**
     * Comprobar que el usuario tenga alguno de los roles requeridos.
     */
    public function handle(
        Request $request,
        Closure $next,
        string ...$roles
    ): Response {
        $usuario = $request->user();

        if (! $usuario || empty($roles)) {
            abort(403, 'No tienes autorizaciÃ³n para realizar esta acciÃ³n.');
        }

        $tieneRol = $usuario->roles()
            ->whereIn('roles.nombre', $roles)
            ->exists();

        if (! $tieneRol) {
            abort(403, 'No tienes el rol necesario para acceder a este recurso.');
        }

        return $next($request);
    }
}

=== FILE: .\app\Services\CarritoService.php ===
<?php

namespace App\Services;

use App\Models\Carrito;
use App\Models\Inventario;
use App\Models\ItemCarrito;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use LogicException;

class CarritoService
{
    public function __construct(
        private readonly UsuarioService $usuarioService
    ) {}

    /**
     * Consultar el carrito permanente del usuario.
     *
     * Incluye sus productos, categorÃ­as, vendedores e inventarios.
     */
    public function consultar(Usuario $usuario): Carrito
    {
        $this->validarCuentaActiva($usuario);

        $carrito = $this->obtenerCarrito($usuario);

        return $carrito->load([
            'items.producto.categoria',
            'items.producto.vendedor',
            'items.producto.inventario',
        ]);
    }

    /**
     * Agregar un producto al carrito.
     *
     * Si el producto ya existe, incrementa su cantidad.
     * No modifica ni reserva el inventario.
     */
    public function agregar(
        Usuario $usuario,
        int $idProducto,
        int $cantidad
    ): ItemCarrito {
        $this->validarCuentaActiva($usuario);
        $this->validarCantidadPositiva($cantidad);

        return DB::transaction(function () use (
            $usuario,
            $idProducto,
            $cantidad
        ) {
            $carrito = $this->obtenerCarritoBloqueado($usuario);

            $producto = $this->obtenerProductoDisponible(
                $idProducto
            );

            $inventario = $this->obtenerInventarioBloqueado(
                $producto
            );

            $stockDisponible = $inventario->stock_fisico
                - $inventario->stock_reservado;

            $item = $carrito->items()
                ->where('id_producto', $producto->id_producto)
                ->lockForUpdate()
                ->first();

            $cantidadActual = $item?->cantidad ?? 0;
            $nuevaCantidad = $cantidadActual + $cantidad;

            if ($nuevaCantidad > $stockDisponible) {
                throw ValidationException::withMessages([
                    'cantidad' => 'La cantidad solicitada supera el stock disponible del producto.',
                ]);
            }

            if ($item) {
                $item->cantidad = $nuevaCantidad;
                $item->save();
            } else {
                $item = $carrito->items()->create([
                    'id_producto' => $producto->id_producto,
                    'cantidad' => $cantidad,
                ]);
            }

            return $item->load('producto');
        });
    }

    /**
     * Actualizar la cantidad de un producto existente en el carrito.
     *
     * La cantidad debe ser positiva y no superar el stock disponible.
     */
    public function actualizarCantidad(
        Usuario $usuario,
        int $idProducto,
        int $cantidad
    ): ItemCarrito {
        $this->validarCuentaActiva($usuario);
        $this->validarCantidadPositiva($cantidad);

        return DB::transaction(function () use (
            $usuario,
            $idProducto,
            $cantidad
        ) {
            $carrito = $this->obtenerCarritoBloqueado($usuario);

            $item = $carrito->items()
                ->where('id_producto', $idProducto)
                ->lockForUpdate()
                ->firstOrFail();

            $producto = $this->obtenerProductoDisponible(
                $idProducto
            );

            $inventario = $this->obtenerInventarioBloqueado(
                $producto
            );

            $stockDisponible = $inventario->stock_fisico
                - $inventario->stock_reservado;

            if ($cantidad > $stockDisponible) {
                throw ValidationException::withMessages([
                    'cantidad' => 'La cantidad solicitada supera el stock disponible del producto.',
                ]);
            }

            $item->cantidad = $cantidad;
            $item->save();

            return $item->load('producto');
        });
    }

    /**
     * Quitar un producto del carrito.
     *
     * Devuelve true si se eliminÃ³ el artÃ­culo.
     * Devuelve false si no existÃ­a en el carrito.
     */
    public function quitar(
        Usuario $usuario,
        int $idProducto
    ): bool {
        $this->validarCuentaActiva($usuario);

        return DB::transaction(function () use (
            $usuario,
            $idProducto
        ) {
            $carrito = $this->obtenerCarritoBloqueado($usuario);

            $item = $carrito->items()
                ->where('id_producto', $idProducto)
                ->lockForUpdate()
                ->first();

            if (! $item) {
                return false;
            }

            $item->delete();

            return true;
        });
    }

    /**
     * Vaciar el carrito sin eliminar su registro permanente.
     *
     * Devuelve la cantidad de artÃ­culos eliminados.
     */
    public function vaciar(Usuario $usuario): int
    {
        $this->validarCuentaActiva($usuario);

        return DB::transaction(function () use ($usuario) {
            $carrito = $this->obtenerCarritoBloqueado($usuario);

            return $carrito->items()->delete();
        });
    }

    /**
     * Calcular el importe total de los artÃ­culos del carrito.
     *
     * Utiliza el precio actual de cada producto.
     * Devuelve una cadena decimal con dos posiciones.
     */
    public function calcularTotal(Usuario $usuario): string
    {
        $carrito = $this->consultar($usuario);

        $totalCentavos = 0;

        foreach ($carrito->items as $item) {
            $precio = number_format(
                (float) $item->producto->precio,
                2,
                '.',
                ''
            );

            $precioCentavos = (int) str_replace('.', '', $precio);

            $totalCentavos += $precioCentavos * $item->cantidad;
        }

        return intdiv($totalCentavos, 100)
            . '.'
            . str_pad(
                (string) ($totalCentavos % 100),
                2,
                '0',
                STR_PAD_LEFT
            );
    }

    /**
     * Comprobar que la cuenta del usuario estÃ© activa.
     */
    private function validarCuentaActiva(Usuario $usuario): void
    {
        if (! $this->usuarioService->estaActivo($usuario)) {
            throw new AuthorizationException(
                'La cuenta debe estar activa para administrar el carrito.'
            );
        }
    }

    /**
     * Validar que la cantidad sea un nÃºmero entero positivo.
     */
    private function validarCantidadPositiva(int $cantidad): void
    {
        Validator::make([
            'cantidad' => $cantidad,
        ], [
            'cantidad' => [
                'required',
                'integer',
                'min:1',
            ],
        ])->validate();
    }

    /**
     * Obtener el carrito permanente del usuario.
     *
     * No crea carritos automÃ¡ticamente.
     * Detecta registros duplicados para el mismo usuario.
     */
    private function obtenerCarrito(Usuario $usuario): Carrito
    {
        return $this->buscarCarrito($usuario, false);
    }

    /**
     * Obtener y bloquear el carrito durante una modificaciÃ³n.
     */
    private function obtenerCarritoBloqueado(
        Usuario $usuario
    ): Carrito {
        return $this->buscarCarrito($usuario, true);
    }

    /**
     * Buscar el Ãºnico carrito perteneciente al usuario.
     */
    private function buscarCarrito(
        Usuario $usuario,
        bool $bloquear
    ): Carrito {
        $consulta = $usuario->carritos();

        if ($bloquear) {
            $consulta->lockForUpdate();
        }

        $carritos = $consulta->get();

        if ($carritos->isEmpty()) {
            throw (new ModelNotFoundException())
                ->setModel(Carrito::class);
        }

        if ($carritos->count() > 1) {
            throw new LogicException(
                'El usuario tiene mÃ¡s de un carrito registrado. Debe corregirse esta inconsistencia.'
            );
        }

        $carrito = $carritos->first();

        if ($carrito->estado !== 'activo') {
            throw new AuthorizationException(
                'El carrito no se encuentra activo.'
            );
        }

        return $carrito;
    }

    /**
     * Obtener un producto que se encuentre activo.
     */
    private function obtenerProductoDisponible(
        int $idProducto
    ): Producto {
        return Producto::query()
            ->whereKey($idProducto)
            ->where('activo', true)
            ->firstOrFail();
    }

    /**
     * Obtener y bloquear el inventario del producto.
     */
    private function obtenerInventarioBloqueado(
        Producto $producto
    ): Inventario {
        return Inventario::query()
            ->where('id_producto', $producto->id_producto)
            ->lockForUpdate()
            ->firstOrFail();
    }
}

=== FILE: .\app\Services\CategoriaService.php ===
<?php

namespace App\Services;

use App\Models\Categoria;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class CategoriaService
{
    /**
     * Obtener todas las categorias.
     * Permite filtrar solamente las activas.
     */
    public function listar(bool $soloActivas = false)
    {
        $consulta = Categoria::query()
            ->orderBy('nombre');

        if ($soloActivas) {
            $consulta->where('activa', true);
        }

        return $consulta->get();
    }

    /**
     * Obtener una categoria por su identificador.
     */
    public function obtener(int $idCategoria): Categoria
    {
        return Categoria::findOrFail($idCategoria);
    }

    /**
     * Crear una nueva categoria.
     */
    public function crear(array $datos): Categoria
    {
        $datosValidados = Validator::make($datos, [
            'nombre' => [
                'required',
                'string',
                'max:100',
                'unique:categorias,nombre',
            ],
            'descripcion' => [
                'nullable',
                'string',
                'max:255',
            ],
        ])->validate();

        return DB::transaction(function () use ($datosValidados) {
            $categoria = Categoria::create($datosValidados);

            return $categoria->fresh();
        });
    }

    /**
     * Actualizar los datos de una categoria.
     */
    public function actualizar(
        int $idCategoria,
        array $datos
    ): Categoria {
        $categoria = $this->obtener($idCategoria);

        $datosValidados = Validator::make($datos, [
            'nombre' => [
                'required',
                'string',
                'max:100',
                'unique:categorias,nombre,' . $categoria->id_categoria . ',id_categoria',
            ],
            'descripcion' => [
                'nullable',
                'string',
                'max:255',
            ],
        ])->validate();

        return DB::transaction(function () use (
            $categoria,
            $datosValidados
        ) {
            $categoria->update($datosValidados);

            return $categoria->fresh();
        });
    }

    /**
     * Desactivar una categoria sin eliminarla.
     */
    public function desactivar(int $idCategoria): Categoria
    {
        return DB::transaction(function () use ($idCategoria) {
            $categoria = $this->obtener($idCategoria);

            $categoria->activa = false;
            $categoria->save();

            return $categoria;
        });
    }

    /**
     * Reactivar una categoria existente.
     */
    public function reactivar(int $idCategoria): Categoria
    {
        return DB::transaction(function () use ($idCategoria) {
            $categoria = $this->obtener($idCategoria);

            $categoria->activa = true;
            $categoria->save();

            return $categoria;
        });
    }
}

=== FILE: .\app\Services\FavoritoService.php ===
<?php

namespace App\Services;

use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;

class FavoritoService
{
    public function __construct(
        private readonly UsuarioService $usuarioService
    ) {}

    /**
     * Agregar un producto activo a los favoritos del usuario.
     *
     * Si el producto ya estÃ¡ registrado como favorito,
     * no se crea un registro duplicado.
     */
    public function agregar(Usuario $usuario, int $idProducto): Producto
    {
        $this->validarCuentaActiva($usuario);

        return DB::transaction(function () use ($usuario, $idProducto) {
            $producto = Producto::query()
                ->whereKey($idProducto)
                ->where('activo', true)
                ->firstOrFail();

            DB::table('favoritos')->insertOrIgnore([
                'id_usuario' => $usuario->id_usuario,
                'id_producto' => $producto->id_producto,
                'created_at' => now(),
            ]);

            return $usuario->productosFavoritos()
                ->where('productos.id_producto', $producto->id_producto)
                ->firstOrFail();
        });
    }

    /**
     * Quitar un producto de los favoritos del usuario.
     *
     * Devuelve true si se eliminÃ³ un registro.
     * Devuelve false si el producto no estaba en favoritos.
     */
    public function quitar(Usuario $usuario, int $idProducto): bool
    {
        $this->validarCuentaActiva($usuario);

        return DB::transaction(function () use ($usuario, $idProducto) {
            $eliminados = $usuario->productosFavoritos()
                ->detach($idProducto);

            return $eliminados > 0;
        });
    }

    /**
     * Obtener los productos favoritos del usuario.
     *
     * Solo devuelve productos que continÃºan activos.
     */
    public function listar(Usuario $usuario): Collection
    {
        $this->validarCuentaActiva($usuario);

        return $usuario->productosFavoritos()
            ->where('productos.activo', true)
            ->with([
                'categoria',
                'vendedor',
            ])
            ->orderByPivot('created_at', 'desc')
            ->get();
    }

    /**
     * Comprobar que la cuenta del usuario estÃ© activa.
     */
    private function validarCuentaActiva(Usuario $usuario): void
    {
        if (! $this->usuarioService->estaActivo($usuario)) {
            throw new AuthorizationException(
                'La cuenta debe estar activa para administrar favoritos.'
            );
        }
    }
}

=== FILE: .\app\Services\InventarioService.php ===
<?php

namespace App\Services;

use App\Models\Inventario;
use App\Models\Usuario;
use App\Models\Vendedor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class InventarioService
{
    public function __construct(
        private readonly UsuarioService $usuarioService,
        private readonly VendedorService $vendedorService
    ) {}

    /**
     * Consulta el inventario de un producto perteneciente al vendedor.
     */
    public function consultar(
        Usuario $usuario,
        int $idProducto
    ): Inventario {
        $vendedor = $this->obtenerVendedorActivo($usuario);

        $producto = $vendedor->productos()
            ->whereKey($idProducto)
            ->firstOrFail();

        $inventario = $producto->inventario()->firstOrFail();

        $inventario->setAttribute(
            'stock_disponible',
            $inventario->stock_fisico - $inventario->stock_reservado
        );

        return $inventario;
    }

    /**
     * Establece una nueva cantidad de stock fÃ­sico.
     * Nunca permite reducirlo por debajo del stock reservado.
     */
    public function actualizarStockFisico(
        Usuario $usuario,
        int $idProducto,
        int $nuevoStock
    ): Inventario {
        $datos = Validator::make([
            'stock_fisico' => $nuevoStock,
        ], [
            'stock_fisico' => [
                'required',
                'integer',
                'min:0',
            ],
        ])->validate();

        return DB::transaction(function () use (
            $usuario,
            $idProducto,
            $datos
        ) {
            $inventario = $this->obtenerInventarioBloqueado(
                $usuario,
                $idProducto
            );

            if ($datos['stock_fisico'] < $inventario->stock_reservado) {
                throw ValidationException::withMessages([
                    'stock_fisico' => 'El stock fÃ­sico no puede ser menor que el stock reservado.',
                ]);
            }

            $inventario->stock_fisico = $datos['stock_fisico'];
            $inventario->save();

            return $this->refrescarInventario($inventario);
        });
    }

    /**
     * Aumenta el stock fÃ­sico del producto.
     */
    public function aumentarStock(
        Usuario $usuario,
        int $idProducto,
        int $cantidad
    ): Inventario {
        $this->validarCantidadPositiva($cantidad);

        return DB::transaction(function () use (
            $usuario,
            $idProducto,
            $cantidad
        ) {
            $inventario = $this->obtenerInventarioBloqueado(
                $usuario,
                $idProducto
            );

            $inventario->stock_fisico += $cantidad;
            $inventario->save();

            return $this->refrescarInventario($inventario);
        });
    }

    /**
     * Reduce el stock fÃ­sico sin afectar las unidades reservadas.
     */
    public function reducirStock(
        Usuario $usuario,
        int $idProducto,
        int $cantidad
    ): Inventario {
        $this->validarCantidadPositiva($cantidad);

        return DB::transaction(function () use (
            $usuario,
            $idProducto,
            $cantidad
        ) {
            $inventario = $this->obtenerInventarioBloqueado(
                $usuario,
                $idProducto
            );

            $nuevoStock = $inventario->stock_fisico - $cantidad;

            if ($nuevoStock < $inventario->stock_reservado) {
                throw ValidationException::withMessages([
                    'cantidad' => 'No se puede reducir el stock porque existen unidades reservadas. El stock fÃ­sico debe ser igual o mayor al reservado.',
                ]);
            }

            $inventario->stock_fisico = $nuevoStock;
            $inventario->save();

            return $this->refrescarInventario($inventario);
        });
    }

    /**
     * Comprueba que el usuario y su perfil comercial estÃ©n activos.
     */
    private function obtenerVendedorActivo(Usuario $usuario): Vendedor
    {
        if (!$this->usuarioService->estaActivo($usuario)) {
            throw new AuthorizationException(
                'La cuenta debe estar activa para administrar inventarios.'
            );
        }

        $vendedor = $this->vendedorService->obtenerPerfil($usuario);

        if ($vendedor->estado !== 'activo') {
            throw new AuthorizationException(
                'El perfil de vendedor debe estar activo para modificar inventarios.'
            );
        }

        return $vendedor;
    }

    /**
     * Obtiene y bloquea el inventario durante una operaciÃ³n de escritura.
     */
    private function obtenerInventarioBloqueado(
        Usuario $usuario,
        int $idProducto
    ): Inventario {
        $vendedor = $this->obtenerVendedorActivo($usuario);

        $producto = $vendedor->productos()
            ->whereKey($idProducto)
            ->lockForUpdate()
            ->firstOrFail();

        return Inventario::query()
            ->where('id_producto', $producto->id_producto)
            ->lockForUpdate()
            ->firstOrFail();
    }

    /**
     * Comprueba que la cantidad que se desea modificar sea positiva.
     */
    private function validarCantidadPositiva(int $cantidad): void
    {
        Validator::make([
            'cantidad' => $cantidad,
        ], [
            'cantidad' => [
                'required',
                'integer',
                'min:1',
            ],
        ])->validate();
    }

    /**
     * Recarga el inventario y calcula el stock disponible.
     */
    private function refrescarInventario(
        Inventario $inventario
    ): Inventario {
        $inventario->refresh();

        $inventario->setAttribute(
            'stock_disponible',
            $inventario->stock_fisico - $inventario->stock_reservado
        );

        return $inventario;
    }
}

=== FILE: .\app\Services\NotificacionService.php ===
<?php

namespace App\Services;

use App\Jobs\EnviarCorreoNotificacion;
use App\Models\Notificacion;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Collection;

class NotificacionService
{
    /**
     * Registrar una notificaciÃ³n y programar su envÃ­o por correo.
     */
    public function registrar(
        Usuario $usuario,
        string $tipo,
        string $mensaje,
        ?int $idPedidoVendedor = null,
        ?int $idDetallePedido = null
    ): Notificacion {
        $notificacion = $usuario->notificaciones()->create([
            'id_pedido_vendedor' => $idPedidoVendedor,
            'id_detalle_pedido' => $idDetallePedido,
            'tipo' => $tipo,
            'mensaje' => $mensaje,
            'leida' => false,
        ]);

        EnviarCorreoNotificacion::dispatch(
            $notificacion->id_notificacion
        )->afterCommit();

        return $notificacion;
    }

    /**
     * Obtener las notificaciones recientes de un usuario.
     */
    public function obtenerNotificaciones(
        Usuario $usuario,
        int $limite = 20
    ): Collection {
        $limite = max(1, min($limite, 100));

        return $usuario->notificaciones()
            ->orderByDesc('created_at')
            ->orderByDesc('id_notificacion')
            ->limit($limite)
            ->get();
    }

    /**
     * Marcar una notificaciÃ³n propia como leÃ­da.
     */
    public function marcarComoLeida(
        Usuario $usuario,
        int $idNotificacion
    ): Notificacion {
        $notificacion = $usuario->notificaciones()
            ->whereKey($idNotificacion)
            ->firstOrFail();

        if (! $notificacion->leida) {
            $notificacion->leida = true;
            $notificacion->fecha_lectura = now();
            $notificacion->save();
        }

        return $notificacion->refresh();
    }

    /**
     * Marcar todas las notificaciones propias como leÃ­das.
     */
    public function marcarTodasComoLeidas(Usuario $usuario): int
    {
        return $usuario->notificaciones()
            ->where('leida', false)
            ->update([
                'leida' => true,
                'fecha_lectura' => now(),
            ]);
    }

    /**
     * Contar las notificaciones pendientes de lectura.
     */
    public function contarNoLeidas(Usuario $usuario): int
    {
        return $usuario->notificaciones()
            ->where('leida', false)
            ->count();
    }
}
=== FILE: .\app\Services\PedidoService.php ===
<?php

namespace App\Services;

use App\Models\Carrito;
use App\Models\Inventario;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Usuario;
use App\Models\Vendedor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;
use LogicException;
use Illuminate\Support\Facades\Gate;

class PedidoService
{
    private const ESTADO_INICIAL = 'pendiente';

    private const TOTAL_MAXIMO_CENTAVOS = 999999999999;

    public function __construct(
        private readonly UsuarioService $usuarioService,
        private readonly NotificacionService $notificacionService
    ) {}

    /**
     * Generar un pedido general a partir del carrito permanente.
     *
     * Crea una solicitud independiente por vendedor,
     * genera los detalles, reserva el inventario
     * y vacÃ­a los artÃ­culos del carrito.
     */
    public function generarDesdeCarrito(Usuario $comprador): Pedido
    {
        Gate::forUser($comprador)->authorize('create', Pedido::class);

        return DB::transaction(function () use ($comprador) {
            $comprador = $this->obtenerCompradorBloqueado($comprador);


            $carrito = $this->obtenerCarritoBloqueado($comprador);

            $items = $carrito->items()
                ->orderBy('id_producto')
                ->lockForUpdate()
                ->get();

            if ($items->isEmpty()) {
                throw ValidationException::withMessages([
                    'carrito' => 'No puedes generar un pedido porque tu carrito estÃ¡ vacÃ­o.',
                ]);
            }

            $idsProductos = $items
                ->pluck('id_producto')
                ->unique()
                ->sort()
                ->values();

            $productos = Producto::query()
                ->whereIn('id_producto', $idsProductos)
                ->orderBy('id_producto')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_producto');

            if ($productos->count() !== $idsProductos->count()) {
                throw (new ModelNotFoundException())
                    ->setModel(Producto::class);
            }

            $inventarios = Inventario::query()
                ->whereIn('id_producto', $idsProductos)
                ->orderBy('id_producto')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_producto');

            if ($inventarios->count() !== $idsProductos->count()) {
                throw (new ModelNotFoundException())
                    ->setModel(Inventario::class);
            }

            $this->validarProductosActivos($productos);

            $idsVendedores = $productos
                ->pluck('id_vendedor')
                ->unique()
                ->sort()
                ->values();

            $vendedores = Vendedor::query()
                ->whereIn('id_vendedor', $idsVendedores)
                ->orderBy('id_vendedor')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_vendedor');

            if ($vendedores->count() !== $idsVendedores->count()) {
                throw (new ModelNotFoundException())
                    ->setModel(Vendedor::class);
            }

            $idsUsuariosVendedores = $vendedores
                ->pluck('id_usuario')
                ->unique()
                ->sort()
                ->values();

            $usuariosVendedores = Usuario::query()
                ->whereIn('id_usuario', $idsUsuariosVendedores)
                ->orderBy('id_usuario')
                ->lockForUpdate()
                ->get()
                ->keyBy('id_usuario');

            $this->validarVendedoresActivos(
                $vendedores,
                $usuariosVendedores
            );

            $grupos = $this->agruparProductosPorVendedor(
                $items,
                $productos,
                $inventarios
            );

            $totalGeneralCentavos = array_sum(
                array_column($grupos, 'subtotal_centavos')
            );

            $this->validarImporteMaximo($totalGeneralCentavos);

            $pedido = $comprador->pedidos()->create([
                'fecha_solicitud' => now(),
                'total_referencia' => $this->formatearCentavos(
                    $totalGeneralCentavos
                ),
                'estado_general' => self::ESTADO_INICIAL,
            ]);

            foreach ($grupos as $idVendedor => $grupo) {
                $solicitud = $pedido->pedidosVendedor()->create([
                    'id_vendedor' => $idVendedor,
                    'subtotal_referencia' => $this->formatearCentavos(
                        $grupo['subtotal_centavos']
                    ),
                    'estado' => self::ESTADO_INICIAL,
                    'fecha_limite_respuesta' => now()->addHours(24),
                ]);

                foreach ($grupo['items'] as $detalle) {
                    $solicitud->detalles()->create([
                        'id_producto' => $detalle['producto']->id_producto,
                        'nombre_producto' => $detalle['producto']->nombre,
                        'cantidad' => $detalle['cantidad'],
                        'precio_unitario_referencia' => $this->formatearCentavos(
                            $detalle['precio_centavos']
                        ),
                    ]);
                }

                $usuarioVendedor = $solicitud
                    ->load('vendedor.usuario')
                    ->vendedor
                    ->usuario;

                $this->notificacionService->registrar(
                    $usuarioVendedor,
                    'nueva_solicitud_pedido',
                    'Tienes una nueva solicitud de pedido pendiente de respuesta.',
                    $solicitud->id_pedido_vendedor
                );
            }

            foreach ($grupos as $grupo) {
                foreach ($grupo['items'] as $detalle) {
                    $inventario = $inventarios->get(
                        $detalle['producto']->id_producto
                    );

                    $inventario->stock_reservado += $detalle['cantidad'];
                    $inventario->save();
                }
            }

            $carrito->items()->delete();

            $this->notificacionService->registrar(
                $comprador,
                'pedido_generado',
                'Tu pedido se generÃ³ correctamente y se enviaron las solicitudes a los vendedores.'
            );

            return $pedido->load([
                'comprador',
                'pedidosVendedor.vendedor',
                'pedidosVendedor.detalles.producto',
            ]);
        }, 3);
    }

    /**
     * Obtener y bloquear al comprador.
     */
    private function obtenerCompradorBloqueado(
        Usuario $comprador
    ): Usuario {
        $compradorActual = Usuario::query()
            ->whereKey($comprador->getKey())
            ->lockForUpdate()
            ->firstOrFail();

        if (! $this->usuarioService->estaActivo($compradorActual)) {
            throw new AuthorizationException(
                'La cuenta debe estar activa para generar pedidos.'
            );
        }

        if (! $this->usuarioService->tieneRol(
            $compradorActual,
            'comprador'
        )) {
            throw new AuthorizationException(
                'La cuenta no tiene autorizaciÃ³n para realizar compras.'
            );
        }

        return $compradorActual;
    }

    /**
     * Obtener y bloquear el carrito permanente.
     */
    private function obtenerCarritoBloqueado(
        Usuario $comprador
    ): Carrito {
        $carritos = $comprador->carritos()
            ->lockForUpdate()
            ->get();

        if ($carritos->isEmpty()) {
            throw (new ModelNotFoundException())
                ->setModel(Carrito::class);
        }

        if ($carritos->count() > 1) {
            throw new LogicException(
                'El comprador tiene mÃ¡s de un carrito registrado. '
                . 'Debe corregirse esta inconsistencia.'
            );
        }

        $carrito = $carritos->first();

        if ($carrito->estado !== 'activo') {
            throw new AuthorizationException(
                'El carrito no se encuentra activo.'
            );
        }

        return $carrito;
    }

    /**
     * Comprobar que todos los productos estÃ©n activos.
     */
    private function validarProductosActivos($productos): void
    {
        foreach ($productos as $producto) {
            if (! $producto->activo) {
                throw ValidationException::withMessages([
                    'carrito' => "El producto {$producto->nombre} ya no estÃ¡ disponible.",
                ]);
            }
        }
    }

    /**
     * Comprobar que los perfiles y cuentas de vendedores estÃ©n activos.
     */
    private function validarVendedoresActivos(
        $vendedores,
        $usuariosVendedores
    ): void {
        foreach ($vendedores as $vendedor) {
            $usuarioVendedor = $usuariosVendedores->get(
                $vendedor->id_usuario
            );

            if (
                ! $usuarioVendedor
                || ! $usuarioVendedor->activo
                || $vendedor->estado !== 'activo'
            ) {
                throw ValidationException::withMessages([
                    'carrito' => 'Uno de los vendedores tiene su cuenta o perfil comercial inactivo. No se puede generar el pedido.',
                ]);
            }
        }
    }

    /**
     * Agrupar productos por vendedor y comprobar existencias.
     *
     * Los importes se calculan en centavos enteros.
     */
    private function agruparProductosPorVendedor(
        $items,
        $productos,
        $inventarios
    ): array {
        $grupos = [];

        foreach ($items as $item) {
            $producto = $productos->get($item->id_producto);

            $inventario = $inventarios->get($item->id_producto);

            $cantidad = (int) $item->cantidad;

            if ($cantidad < 1) {
                throw ValidationException::withMessages([
                    'carrito' => 'El carrito contiene una cantidad invÃ¡lida.',
                ]);
            }

            $stockFisico = (int) $inventario->stock_fisico;
            $stockReservado = (int) $inventario->stock_reservado;

            if (
                $stockFisico < 0
                || $stockReservado < 0
                || $stockReservado > $stockFisico
            ) {
                throw ValidationException::withMessages([
                    'carrito' => "El inventario de {$producto->nombre} presenta inconsistencias.",
                ]);
            }

            $stockDisponible = $stockFisico - $stockReservado;

            if ($cantidad > $stockDisponible) {
                throw ValidationException::withMessages([
                    'carrito' => "No existe suficiente stock disponible de {$producto->nombre}.",
                ]);
            }

            $precioCentavos = $this->convertirPrecioACentavos(
                (string) $producto->precio
            );

            if ($precioCentavos > intdiv(PHP_INT_MAX, $cantidad)) {
                throw ValidationException::withMessages([
                    'carrito' => 'El importe de uno de los productos supera el lÃ­mite permitido.',
                ]);
            }

            $subtotalCentavos = $precioCentavos * $cantidad;

            $idVendedor = (int) $producto->id_vendedor;

            if (! isset($grupos[$idVendedor])) {
                $grupos[$idVendedor] = [
                    'subtotal_centavos' => 0,
                    'items' => [],
                ];
            }

            $grupos[$idVendedor]['subtotal_centavos']
                += $subtotalCentavos;

            $this->validarImporteMaximo(
                $grupos[$idVendedor]['subtotal_centavos']
            );

            $grupos[$idVendedor]['items'][] = [
                'producto' => $producto,
                'cantidad' => $cantidad,
                'precio_centavos' => $precioCentavos,
            ];
        }

        return $grupos;
    }

    /**
     * Convertir un precio decimal a centavos sin utilizar float.
     */
    private function convertirPrecioACentavos(string $precio): int
    {
        if (! preg_match('/^\d{1,8}(?:\.\d{1,2})?$/', $precio)) {
            throw ValidationException::withMessages([
                'carrito' => 'Uno de los productos tiene un precio invÃ¡lido.',
            ]);
        }

        [$pesos, $centavos] = array_pad(
            explode('.', $precio, 2),
            2,
            '0'
        );

        $centavos = str_pad($centavos, 2, '0');

        $resultado = ((int) $pesos * 100) + (int) $centavos;

        if ($resultado <= 0) {
            throw ValidationException::withMessages([
                'carrito' => 'Uno de los productos tiene un precio invÃ¡lido.',
            ]);
        }

        return $resultado;
    }

    /**
     * Comprobar que el importe no exceda DECIMAL(12,2).
     */
    private function validarImporteMaximo(int $centavos): void
    {
        if (
            $centavos < 0
            || $centavos > self::TOTAL_MAXIMO_CENTAVOS
        ) {
            throw ValidationException::withMessages([
                'carrito' => 'El importe total supera el lÃ­mite permitido para generar el pedido.',
            ]);
        }
    }

    /**
     * Convertir centavos enteros a una cadena decimal.
     */
    private function formatearCentavos(int $centavos): string
    {
        return intdiv($centavos, 100)
            . '.'
            . str_pad(
                (string) ($centavos % 100),
                2,
                '0',
                STR_PAD_LEFT
            );
    }
}

=== FILE: .\app\Services\ProductoService.php ===
<?php

namespace App\Services;

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Usuario;
use App\Models\Vendedor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;

class ProductoService
{
    public function __construct(
        private readonly UsuarioService $usuarioService,
        private readonly VendedorService $vendedorService
    ) {}

    /**
     * Lista los productos pertenecientes al vendedor.
     */
    public function listarDeVendedor(Usuario $usuario): Collection
    {
        $vendedor = $this->obtenerVendedorActivo($usuario);

        return $vendedor->productos()
            ->with(['categoria', 'inventario'])
            ->orderByDesc('created_at')
            ->get();
    }

    /**
     * Obtiene un producto y comprueba que pertenezca al usuario.
     */
    public function obtener(Usuario $usuario, int $idProducto): Producto
    {
        $vendedor = $this->obtenerVendedor($usuario);

        return $vendedor->productos()
            ->with(['categoria', 'inventario'])
            ->findOrFail($idProducto);
    }

    /**
     * Crea un producto y su inventario inicial en una transacciÃ³n.
     */
    public function crear(Usuario $usuario, array $datos): Producto
    {
        Gate::forUser($usuario)->authorize('create', Producto::class);
        $vendedor = $this->obtenerVendedorActivo($usuario);

        $datosValidados = $this->validarDatosProducto($datos, true);

        $this->validarCategoriaActiva(
            $datosValidados['id_categoria']
        );

        return DB::transaction(function () use (
            $vendedor,
            $datosValidados
        ) {
            $producto = $vendedor->productos()->create([
                'id_categoria' => $datosValidados['id_categoria'],
                'nombre' => $datosValidados['nombre'],
                'descripcion' => $datosValidados['descripcion'],
                'precio' => $datosValidados['precio'],
                'imagen_principal' => $datosValidados['imagen_principal'] ?? null,
                'imagen_2' => $datosValidados['imagen_2'] ?? null,
                'imagen_3' => $datosValidados['imagen_3'] ?? null,
                'imagen_4' => $datosValidados['imagen_4'] ?? null,
                'imagen_5' => $datosValidados['imagen_5'] ?? null,
                'imagen_6' => $datosValidados['imagen_6'] ?? null,
                'imagen_7' => $datosValidados['imagen_7'] ?? null,
                'video' => $datosValidados['video'] ?? null,
            ]);

            $producto->inventario()->create([
                'stock_fisico' => $datosValidados['stock_fisico'],
                'stock_reservado' => 0,
            ]);

            return $producto->fresh([
                'categoria',
                'inventario',
                'vendedor',
            ]);
        });
    }

    /**
     * Actualiza Ãºnicamente la informaciÃ³n del producto.
     * No modifica propietario, estado ni inventario.
     */
    public function actualizar(
        Usuario $usuario,
        int $idProducto,
        array $datos
    ): Producto {
        $producto = $this->obtener($usuario, $idProducto);

        Gate::forUser($usuario)->authorize('update', $producto);

        $this->validarProductoActivo($producto);

        $datosValidados = $this->validarDatosProducto($datos, false);

        $this->validarCategoriaActiva(
            $datosValidados['id_categoria']
        );

        return DB::transaction(function () use (
            $producto,
            $datosValidados
        ) {
            $producto->update([
                'id_categoria' => $datosValidados['id_categoria'],
                'nombre' => $datosValidados['nombre'],
                'descripcion' => $datosValidados['descripcion'],
                'precio' => $datosValidados['precio'],
                'imagen_principal' => $datosValidados['imagen_principal'] ?? null,
                'imagen_2' => $datosValidados['imagen_2'] ?? null,
                'imagen_3' => $datosValidados['imagen_3'] ?? null,
                'imagen_4' => $datosValidados['imagen_4'] ?? null,
                'imagen_5' => $datosValidados['imagen_5'] ?? null,
                'imagen_6' => $datosValidados['imagen_6'] ?? null,
                'imagen_7' => $datosValidados['imagen_7'] ?? null,
                'video' => $datosValidados['video'] ?? null,
            ]);

            return $producto->fresh([
                'categoria',
                'inventario',
                'vendedor',
            ]);
        });
    }

    /**
     * Desactiva un producto sin eliminar su informaciÃ³n relacionada.
     */
    public function desactivar(
        Usuario $usuario,
        int $idProducto
    ): Producto {
        $producto = $this->obtener($usuario, $idProducto);

        Gate::forUser($usuario)->authorize('update', $producto);

        $producto->update(['activo' => false]);

        return $producto->fresh([
            'categoria',
            'inventario',
        ]);
    }

    /**
     * Reactiva un producto Ãºnicamente si su categorÃ­a sigue activa.
     */
    public function reactivar(
        Usuario $usuario,
        int $idProducto
    ): Producto {
        $this->obtenerVendedorActivo($usuario);

        $producto = $this->obtener($usuario, $idProducto);

        Gate::forUser($usuario)->authorize('update', $producto);

        $this->validarCategoriaActiva($producto->id_categoria);

        $producto->update(['activo' => true]);

        return $producto->fresh([
            'categoria',
            'inventario',
        ]);
    }

    /**
     * Elimina un producto solamente si no tiene referencias
     * en carritos ni historial de solicitudes de compra.
     */
    public function eliminar(
        Usuario $usuario,
        int $idProducto
    ): void {
        $producto = $this->obtener($usuario, $idProducto);

        Gate::forUser($usuario)->authorize('delete', $producto);

        DB::transaction(function () use ($producto) {
            $producto = Producto::query()
                ->whereKey($producto->getKey())
                ->lockForUpdate()
                ->firstOrFail();

            if ($producto->detallesPedido()->exists()) {
                throw ValidationException::withMessages([
                    'producto' => 'No se puede eliminar un producto que tiene solicitudes de compra asociadas.',
                ]);
            }

            if ($producto->itemsCarrito()->exists()) {
                throw ValidationException::withMessages([
                    'producto' => 'No se puede eliminar un producto que todavÃ­a estÃ¡ en un carrito. Primero debe retirarse del carrito.',
                ]);
            }

            $producto->delete();
        });
    }

    /**
     * Valida los campos permitidos para crear o editar un producto.
     */
    private function validarDatosProducto(
        array $datos,
        bool $requiereStock
    ): array {
        $reglas = [
            'id_categoria' => [
                'required',
                'integer',
                'exists:categorias,id_categoria',
            ],
            'nombre' => [
                'required',
                'string',
                'max:150',
            ],
            'descripcion' => [
                'required',
                'string',
            ],
            'precio' => [
                'required',
                'numeric',
                'min:0.01',
            ],
            'imagen_principal' => [
                'nullable',
                'string',
                'max:255',
            ],
            'imagen_2' => ['nullable', 'string', 'max:255'],
            'imagen_3' => ['nullable', 'string', 'max:255'],
            'imagen_4' => ['nullable', 'string', 'max:255'],
            'imagen_5' => ['nullable', 'string', 'max:255'],
            'imagen_6' => ['nullable', 'string', 'max:255'],
            'imagen_7' => ['nullable', 'string', 'max:255'],
            'video' => [
                'nullable',
                'string',
                'max:255',
            ],
        ];

        if ($requiereStock) {
            $reglas['stock_fisico'] = [
                'required',
                'integer',
                'min:0',
            ];
        }

        return Validator::make($datos, $reglas)->validate();
    }

    /**
     * Obtiene el perfil de vendedor del usuario.
     */
    private function obtenerVendedor(Usuario $usuario): Vendedor
    {
        if (!$this->usuarioService->estaActivo($usuario)) {
            throw new AuthorizationException(
                'La cuenta debe estar activa para administrar productos.'
            );
        }

        return $this->vendedorService->obtenerPerfil($usuario);
    }

    /**
     * Obtiene un perfil de vendedor activo.
     */
    private function obtenerVendedorActivo(Usuario $usuario): Vendedor
    {
        $vendedor = $this->obtenerVendedor($usuario);

        if ($vendedor->estado !== 'activo') {
            throw new AuthorizationException(
                'El perfil de vendedor debe estar activo para realizar esta operaciÃ³n.'
            );
        }

        return $vendedor;
    }

    /**
     * Comprueba que la categorÃ­a exista y estÃ© activa.
     */
    private function validarCategoriaActiva(int $idCategoria): void
    {
        $categoria = Categoria::findOrFail($idCategoria);

        if (!$categoria->activa) {
            throw ValidationException::withMessages([
                'id_categoria' => 'No se pueden publicar productos en una categorÃ­a inactiva.',
            ]);
        }
    }

    /**
     * Comprueba que el producto estÃ© activo.
     */
    private function validarProductoActivo(Producto $producto): void
    {
        if (!$producto->activo) {
            throw new AuthorizationException(
                'No se puede editar un producto desactivado.'
            );
        }
    }
}

=== FILE: .\app\Services\ReactivacionPublicacionService.php ===
<?php

namespace App\Services;

use App\Models\Producto;
use Illuminate\Support\Facades\DB;

class ReactivacionPublicacionService
{
    public function __construct(
        private readonly NotificacionService $notificacionService
    ) {}

    public function reactivarPublicacionesVencidas(): int
    {
        $idsProductos = Producto::query()
            ->where('activo', false)
            ->whereNotNull('pausada_hasta')
            ->where('pausada_hasta', '<=', now())
            ->pluck('id_producto');

        $reactivadas = 0;

        foreach ($idsProductos as $idProducto) {
            $reactivada = DB::transaction(function () use ($idProducto) {
                $producto = Producto::query()
                    ->whereKey($idProducto)
                    ->lockForUpdate()
                    ->first();

                if (
                    ! $producto
                    || $producto->activo
                    || ! $producto->pausada_hasta
                    || $producto->pausada_hasta->isFuture()
                ) {
                    return false;
                }

                $producto->load('vendedor.usuario');

                $producto->activo = true;
                $producto->pausada_hasta = null;
                $producto->save();

                $usuarioVendedor = $producto->vendedor?->usuario;

                if ($usuarioVendedor) {
                    $this->notificacionService->registrar(
                        $usuarioVendedor,
                        'publicacion_reactivada',
                        "Tu publicaciÃ³n Â«{$producto->nombre}Â» se reactivÃ³ automÃ¡ticamente despuÃ©s del periodo de pausa."
                    );
                }

                return true;
            }, 3);

            if ($reactivada) {
                $reactivadas++;
            }
        }

        return $reactivadas;
    }
}
=== FILE: .\app\Services\RespuestaVendedorService.php ===
<?php

namespace App\Services;

use App\Models\DetallePedido;
use App\Models\HistorialEstadoPedido;
use App\Models\HistorialRespuestaProducto;
use App\Models\Inventario;
use App\Models\PedidoVendedor;
use App\Models\Producto;
use App\Models\Usuario;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use LogicException;

class RespuestaVendedorService
{
    public function __construct(
        private readonly NotificacionService $notificacionService
    ) {
    }
    /**
     * Registrar la respuesta del vendedor para un producto solicitado.
     */

    /**
     * Registrar la respuesta del vendedor para un producto solicitado.
     */
    public function responderProducto(
        Usuario $usuario,
        int $idDetallePedido,
        array $respuesta
    ): DetallePedido {
        $datos = Validator::make($respuesta, [
            'estado_respuesta' => [
                'required',
                'in:aceptado,rechazado',
            ],
            'disponibilidad_producto' => [
                'required',
                'boolean',
            ],
            'motivo_respuesta' => [
                'nullable',
                'string',
            ],
            'accion_publicacion' => [
                'nullable',
                'string',
                'in:mantener,pausar,retirar',
            ],
            'justificacion_publicacion' => [
                'nullable',
                'string',
            ],
        ])->validate();

        $disponible = (bool) $datos['disponibilidad_producto'];
        $aceptado = $datos['estado_respuesta'] === 'aceptado';
        $accionPublicacion = $datos['accion_publicacion'] ?? null;

        if (! $disponible && $aceptado) {
            throw ValidationException::withMessages([
                'estado_respuesta' => 'No se puede aceptar un producto que no estÃ¡ disponible.',
            ]);
        }

        if (! $aceptado && empty($datos['motivo_respuesta'])) {
            throw ValidationException::withMessages([
                'motivo_respuesta' => 'Debes indicar el motivo del rechazo.',
            ]);
        }

        if (! $disponible) {
            if ($accionPublicacion === null) {
                throw ValidationException::withMessages([
                    'accion_publicacion' => 'Debes indicar quÃ© deseas hacer con la publicaciÃ³n.',
                ]);
            }

            if (
                $accionPublicacion === 'mantener'
                && empty($datos['justificacion_publicacion'])
            ) {
                throw ValidationException::withMessages([
                    'justificacion_publicacion' => 'Debes justificar por quÃ© mantienes publicada esta publicaciÃ³n.',
                ]);
            }
        } elseif ($accionPublicacion !== null) {
            throw ValidationException::withMessages([
                'accion_publicacion' => 'La decisiÃ³n sobre la publicaciÃ³n solamente corresponde cuando el producto no estÃ¡ disponible.',
            ]);
        }

        return DB::transaction(function () use (
            $usuario,
            $idDetallePedido,
            $datos,
            $disponible,
            $aceptado,
            $accionPublicacion
        ) {
            $detalleInicial = DetallePedido::query()
                ->findOrFail($idDetallePedido);

            $solicitud = PedidoVendedor::query()
                ->whereKey($detalleInicial->id_pedido_vendedor)
                ->lockForUpdate()
                ->firstOrFail();

            $detalle = DetallePedido::query()
                ->whereKey($idDetallePedido)
                ->lockForUpdate()
                ->firstOrFail();

            $vendedor = $solicitud->vendedor()
                ->lockForUpdate()
                ->firstOrFail();

            $usuarioVendedor = Usuario::query()
                ->whereKey($vendedor->id_usuario)
                ->lockForUpdate()
                ->firstOrFail();

            if (
                (int) $usuarioVendedor->id_usuario
                !== (int) $usuario->id_usuario
            ) {
                throw new AuthorizationException(
                    'No tienes autorizaciÃ³n para responder esta solicitud.'
                );
            }

            // Aplicar la Policy utilizando los registros bloqueados.
            $solicitud->setRelation('vendedor', $vendedor);

            Gate::forUser($usuarioVendedor)->authorize(
                'update',
                $solicitud
            );
            if (! $usuarioVendedor->activo || ! $usuario->activo) {
                throw new AuthorizationException(
                    'La cuenta del vendedor debe estar activa.'
                );
            }

            if ($vendedor->estado !== 'activo') {
                throw new AuthorizationException(
                    'El perfil de vendedor debe estar activo.'
                );
            }

            if ($detalle->estado_respuesta !== 'pendiente') {
                throw new LogicException(
                    'Este producto ya tiene una respuesta registrada.'
                );
            }

            $producto = Producto::query()
                ->whereKey($detalle->id_producto)
                ->lockForUpdate()
                ->firstOrFail();

            $inventario = Inventario::query()
                ->where('id_producto', $producto->id_producto)
                ->lockForUpdate()
                ->firstOrFail();

            $cantidad = (int) $detalle->cantidad;

            if (
                $cantidad < 1
                || $inventario->stock_fisico < 0
                || $inventario->stock_reservado < $cantidad
                || $inventario->stock_reservado > $inventario->stock_fisico
            ) {
                throw ValidationException::withMessages([
                    'inventario' => 'El inventario presenta inconsistencias. No se puede procesar la respuesta.',
                ]);
            }

            if ($aceptado && $inventario->stock_fisico < $cantidad) {
                throw ValidationException::withMessages([
                    'inventario' => 'No existe suficiente stock fÃ­sico para aceptar este producto.',
                ]);
            }

            $estadoAnterior = $detalle->estado_respuesta;

            // Aceptar: descontar stock fÃ­sico y liberar la reserva.
            // Rechazar: liberar Ãºnicamente la reserva.
            if ($aceptado) {
                $inventario->stock_fisico -= $cantidad;
            }

            $inventario->stock_reservado -= $cantidad;
            $inventario->save();

            // Aplicar la decisiÃ³n sobre la publicaciÃ³n.
            if ($disponible) {
                $producto->activo = true;
                $producto->pausada_hasta = null;
            } else {
                switch ($accionPublicacion) {
                    case 'mantener':
                        $producto->activo = true;
                        $producto->pausada_hasta = null;
                        break;

                    case 'pausar':
                        $producto->activo = false;
                        $producto->pausada_hasta = now()->addDays(7);
                        break;

                    case 'retirar':
                        $producto->activo = false;
                        $producto->pausada_hasta = null;
                        break;
                }
            }

            $producto->save();

            $fechaRespuesta = now();

            $darDeBaja = $disponible
                ? null
                : in_array(
                    $accionPublicacion,
                    ['pausar', 'retirar'],
                    true
                );

            $detalle->estado_respuesta = $datos['estado_respuesta'];
            $detalle->disponibilidad_producto = $disponible;
            $detalle->motivo_respuesta = $datos['motivo_respuesta'] ?? null;
            $detalle->accion_publicacion = $accionPublicacion;
            $detalle->dar_de_baja_publicacion = $darDeBaja;
            $detalle->justificacion_publicacion =
                $datos['justificacion_publicacion'] ?? null;
            $detalle->fecha_respuesta = $fechaRespuesta;
            $detalle->save();

            // Conservar la decisiÃ³n en el historial.
            HistorialRespuestaProducto::query()->create([
                'id_detalle_pedido' => $detalle->id_detalle_pedido,
                'id_usuario_responsable' => $usuarioVendedor->id_usuario,
                'estado_anterior' => $estadoAnterior,
                'estado_nuevo' => $detalle->estado_respuesta,
                'disponibilidad_producto' => $disponible,
                'motivo_respuesta' => $detalle->motivo_respuesta,
                'dar_de_baja_publicacion' => $darDeBaja,
                'accion_publicacion' => $accionPublicacion,
                'justificacion_publicacion' => $detalle->justificacion_publicacion,
                'fecha_respuesta' => $fechaRespuesta,
            ]);

            $pedido = $solicitud->pedido()->firstOrFail();

            $resultado = $aceptado ? 'aceptÃ³' : 'rechazÃ³';

            $mensaje = "El vendedor {$resultado} el producto "
                . "{$detalle->nombre_producto}.";

            if (! $aceptado) {
                $mensaje .= " Motivo: {$detalle->motivo_respuesta}";
            }

            if ($accionPublicacion !== null) {
                $mensaje .= match ($accionPublicacion) {
                    'mantener' => ' El vendedor decidiÃ³ mantener la publicaciÃ³n.',
                    'pausar' => ' La publicaciÃ³n se pausÃ³ durante siete dÃ­as.',
                    'retirar' => ' La publicaciÃ³n fue retirada de la tienda.',
                };
            }

            $this->notificacionService->registrar(
                Usuario::query()->findOrFail($pedido->id_comprador),
                $aceptado
                    ? 'producto_aceptado'
                    : 'producto_rechazado',
                $mensaje,
                $solicitud->id_pedido_vendedor,
                $detalle->id_detalle_pedido
            );

            $this->actualizarEstadoSolicitud(
                $solicitud,
                $usuarioVendedor
            );

            return $detalle->fresh([
                'producto',
                'pedidoVendedor',
                'historialRespuestas',
            ]);
        }, 3);
    }


    /**
     * Actualizar el estado agregado de la solicitud del vendedor.
     */
    private function actualizarEstadoSolicitud(
        PedidoVendedor $solicitud,
        Usuario $responsable
    ): void {
        $detalles = $solicitud->detalles()->get();

        $total = $detalles->count();

        $pendientes = $detalles
            ->where('estado_respuesta', 'pendiente')
            ->count();

        $aceptados = $detalles
            ->where('estado_respuesta', 'aceptado')
            ->count();

        $rechazados = $detalles
            ->where('estado_respuesta', 'rechazado')
            ->count();

        if ($pendientes === $total) {
            $nuevoEstado = 'pendiente';
        } elseif ($pendientes > 0) {
            $nuevoEstado = 'en_proceso';
        } elseif ($aceptados === $total) {
            $nuevoEstado = 'aceptado';
        } elseif ($rechazados === $total) {
            $nuevoEstado = 'rechazado';
        } else {
            $nuevoEstado = 'parcial';
        }

        $estadoAnterior = $solicitud->estado;

        if ($estadoAnterior === $nuevoEstado) {
            return;
        }

        $solicitud->estado = $nuevoEstado;
        $solicitud->fecha_respuesta = $pendientes === 0
            ? now()
            : null;

        $solicitud->save();

        HistorialEstadoPedido::query()->create([
            'id_pedido_vendedor' => $solicitud->id_pedido_vendedor,
            'estado' => $nuevoEstado,
            'comentario' => "El estado cambiÃ³ de {$estadoAnterior} a {$nuevoEstado}.",
            'fecha_cambio' => now(),
            'id_usuario_responsable' => $responsable->id_usuario,
        ]);
    }
}

=== FILE: .\app\Services\UsuarioService.php ===
<?php

namespace App\Services;

use App\Models\Rol;
use App\Models\Usuario;
use App\Models\Vendedor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UsuarioService
{
    /**
     * Asignar un rol permitido sin eliminar los existentes.
     * El rol vendedor solamente se asigna mediante convertirEnVendedor().
     */
    public function asignarRol(Usuario $usuario, string $nombreRol): void
    {
        if ($nombreRol === 'administrador' || $nombreRol === 'vendedor') {
            throw new AuthorizationException(
                'Este rol requiere una operaciÃ³n de autorizaciÃ³n especÃ­fica.'
            );
        }

        if ($nombreRol !== 'comprador') {
            throw new \InvalidArgumentException('El rol indicado no es vÃ¡lido.');
        }

        $rol = $this->obtenerRol($nombreRol);

        $usuario->roles()->syncWithoutDetaching([$rol->id_rol]);
    }

    /**
     * Convertir una cuenta activa en vendedor.
     * Conserva el rol comprador y crea un perfil comercial activo.
     */
    public function convertirEnVendedor(
        Usuario $usuario,
        string $nombreComercial,
        ?string $descripcion = null,
        ?string $telefonoContacto = null
    ): Vendedor {
        if (! $this->estaActivo($usuario)) {
            throw new AuthorizationException(
                'No puedes convertir una cuenta inactiva en vendedor.'
            );
        }

        if (trim($nombreComercial) === '') {
            throw new \InvalidArgumentException(
                'El nombre comercial es obligatorio.'
            );
        }

        return DB::transaction(function () use (
            $usuario,
            $nombreComercial,
            $descripcion,
            $telefonoContacto
        ) {
            $vendedorExistente = $usuario->vendedor()
                ->lockForUpdate()
                ->first();

            if ($vendedorExistente) {
                if ($vendedorExistente->inhabilitado_permanentemente) {
                    throw new AuthorizationException(
                        'Esta cuenta tiene una inhabilitaciÃ³n comercial permanente.'
                    );
                }

                throw new AuthorizationException(
                    'Ya existe un perfil comercial para esta cuenta. '
                    . 'Utiliza la opciÃ³n de reactivaciÃ³n si estÃ¡ inactivo.'
                );
            }

            $vendedor = $usuario->vendedor()->create([
                'nombre_comercial' => $nombreComercial,
                'descripcion' => $descripcion,
                'telefono_contacto' => $telefonoContacto,
                'estado' => 'activo',
            ]);

            $rolComprador = $this->obtenerRol('comprador');
            $rolVendedor = $this->obtenerRol('vendedor');

            $usuario->roles()->syncWithoutDetaching([
                $rolComprador->id_rol,
                $rolVendedor->id_rol,
            ]);
            return $vendedor;
        });
    }

    /**
     * Desactivar el perfil comercial sin eliminar informaciÃ³n.
     * El usuario conserva sus roles y puede seguir comprando.
     */
    public function desactivarPerfilVendedor(Usuario $usuario): Vendedor
    {
        return DB::transaction(function () use ($usuario) {
            $vendedor = $usuario->vendedor()->first();

            if (! $vendedor) {
                throw (new ModelNotFoundException())
                    ->setModel(Vendedor::class);
            }

            $vendedor->estado = 'inactivo';
            $vendedor->save();

            return $vendedor;
        });
    }

    /**
     * Reactivar un perfil comercial existente.
     */
    public function reactivarPerfilVendedor(Usuario $usuario): Vendedor
    {
        if (! $this->estaActivo($usuario)) {
            throw new AuthorizationException(
                'No puedes reactivar el perfil de una cuenta inactiva.'
            );
        }

        return DB::transaction(function () use ($usuario) {
            $vendedor = $usuario->vendedor()->first();

            if (! $vendedor) {
                throw (new ModelNotFoundException())
                    ->setModel(Vendedor::class);
            }

            if ($vendedor->inhabilitado_permanentemente) {
                throw new AuthorizationException(
                    'Tu perfil comercial estÃ¡ inhabilitado permanentemente.'
                );
            }

            if (
                $vendedor->suspendido_hasta !== null
                && $vendedor->suspendido_hasta->isFuture()
            ) {
                throw new AuthorizationException(
                    'No puedes reactivar tu perfil comercial mientras estÃ© vigente la suspensiÃ³n.'
                );
            }

            $rolComprador = $this->obtenerRol('comprador');
            $rolVendedor = $this->obtenerRol('vendedor');

            $usuario->roles()->syncWithoutDetaching([
                $rolComprador->id_rol,
                $rolVendedor->id_rol,
            ]);

            $vendedor->estado = 'activo';
            $vendedor->save();

            return $vendedor;
        });
    }

    /**
     * Comprobar si el usuario tiene un rol determinado.
     */
    public function tieneRol(Usuario $usuario, string $nombreRol): bool
    {
        return $usuario->roles()
            ->where('roles.nombre', $nombreRol)
            ->exists();
    }

    /**
     * Comprobar si la cuenta estÃ¡ activa.
     */
    public function estaActivo(Usuario $usuario): bool
    {
        return (bool) $usuario->activo
            && $usuario->eliminado_en === null;
    }


    /**
     * Obtener un rol existente por su nombre.
     */
    private function obtenerRol(string $nombreRol): Rol
    {
        $rol = Rol::query()
            ->where('nombre', $nombreRol)
            ->first();

        if (! $rol) {
            throw (new ModelNotFoundException())
                ->setModel(Rol::class, [$nombreRol]);
        }

        return $rol;
    }

    /**
     * Suspender temporalmente una cuenta.
     */
    public function suspenderCuenta(Usuario $usuario): void
    {
        DB::transaction(function () use ($usuario) {
            $cuenta = Usuario::query()
                ->lockForUpdate()
                ->findOrFail($usuario->getKey());

            if ($cuenta->eliminado_en !== null) {
                throw new AuthorizationException(
                    'Una cuenta eliminada no puede suspenderse.'
                );
            }

            $cuenta->activo = false;
            $cuenta->remember_token = null;
            $cuenta->save();
        });
    }

    /**
     * Reactivar una cuenta suspendida.
     */
    public function reactivarCuenta(Usuario $usuario): void
    {
        DB::transaction(function () use ($usuario) {
            $cuenta = Usuario::query()
                ->lockForUpdate()
                ->findOrFail($usuario->getKey());

            if ($cuenta->eliminado_en !== null) {
                throw new AuthorizationException(
                    'Una cuenta eliminada no puede reactivarse.'
                );
            }

            $cuenta->activo = true;
            $cuenta->save();
        });
    }

    /**
     * Eliminar una cuenta respetando su historial comercial.
     *
     * Devuelve true si se eliminÃ³ fÃ­sicamente y false si se anonimizaron
     * sus datos para conservar las relaciones histÃ³ricas.
     */
    public function eliminarCuenta(Usuario $usuario): bool
    {
        return DB::transaction(function () use ($usuario) {
            $cuenta = Usuario::query()
                ->lockForUpdate()
                ->findOrFail($usuario->getKey());

            if ($cuenta->eliminado_en !== null) {
                throw new AuthorizationException(
                    'Esta cuenta ya fue eliminada.'
                );
            }

            $idUsuario = $cuenta->id_usuario;

            $vendedor = $cuenta->vendedor()
                ->lockForUpdate()
                ->first();

            $tienePedidosComoComprador = DB::table('pedidos')
                ->where('id_comprador', $idUsuario)
                ->exists();

            $tieneHistorialDeEstados = DB::table('historial_estados_pedido')
                ->where('id_usuario_responsable', $idUsuario)
                ->exists();

            $tieneHistorialDeRespuestas = DB::table('historial_respuestas_producto')
                ->where('id_usuario_responsable', $idUsuario)
                ->exists();

            $tieneNotificaciones = DB::table('notificaciones')
                ->where('id_usuario', $idUsuario)
                ->exists();

            $tieneHistorialComercialVendedor = false;

            if ($vendedor) {
                $tieneProductos = DB::table('productos')
                    ->where('id_vendedor', $vendedor->id_vendedor)
                    ->exists();

                $tienePedidosVendedor = DB::table('pedidos_vendedor')
                    ->where('id_vendedor', $vendedor->id_vendedor)
                    ->exists();

                $tieneHistorialComercialVendedor =
                    $tieneProductos || $tienePedidosVendedor;
            }

            $conservarHistorial =
                $tienePedidosComoComprador
                || $tieneHistorialDeEstados
                || $tieneHistorialDeRespuestas
                || $tieneNotificaciones
                || $tieneHistorialComercialVendedor;

            if (! $conservarHistorial) {
                $cuenta->delete();

                return true;
            }

            $cuenta->forceFill([
                'nombre' => 'Usuario eliminado',
                'apellidos' => 'Cuenta #' . $idUsuario,
                'correo' => 'eliminado+' . $idUsuario . '@tecnomercado.invalid',
                'contrasena' => Str::random(64),
                'correo_verificado_en' => null,
                'activo' => false,
                'eliminado_en' => now(),
                'remember_token' => null,
            ])->save();

            if ($vendedor) {
                $vendedor->forceFill([
                    'nombre_comercial' => 'Tienda eliminada #' . $vendedor->id_vendedor,
                    'descripcion' => null,
                    'telefono_contacto' => null,
                    'estado' => 'inactivo',
                ])->save();

                $vendedor->productos()->update([
                    'activo' => false,
                ]);
            }

            return false;
        });
    }

}

=== FILE: .\app\Services\VencimientoPedidoService.php ===
<?php

namespace App\Services;

use App\Models\DetallePedido;
use App\Models\HistorialEstadoPedido;
use App\Models\HistorialRespuestaProducto;
use App\Models\Inventario;
use App\Models\Notificacion;
use App\Models\Pedido;
use App\Models\PedidoVendedor;
use App\Models\Vendedor;
use App\Models\Usuario;
use App\Models\Rol;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Validation\ValidationException;

class VencimientoPedidoService
{
    public function __construct(
        private readonly NotificacionService $notificacionService
    ) {
    }
    /**
     * Procesar todas las solicitudes de vendedor cuyo plazo terminÃ³.
     */
    public function procesarSolicitudesVencidas(): int
    {
        $idsSolicitudes = PedidoVendedor::query()
            ->whereIn('estado', ['pendiente', 'en_proceso'])
            ->whereNotNull('fecha_limite_respuesta')
            ->where('fecha_limite_respuesta', '<=', now())
            ->orderBy('fecha_limite_respuesta')
            ->pluck('id_pedido_vendedor');

        $procesadas = 0;

        foreach ($idsSolicitudes as $idSolicitud) {
            $procesada = DB::transaction(function () use ($idSolicitud) {
                $solicitud = PedidoVendedor::query()
                    ->whereKey($idSolicitud)
                    ->lockForUpdate()
                    ->first();

                if (
                    ! $solicitud
                    || ! in_array(
                        $solicitud->estado,
                        ['pendiente', 'en_proceso'],
                        true
                    )
                    || ! $solicitud->fecha_limite_respuesta
                    || $solicitud->fecha_limite_respuesta->isFuture()
                ) {
                    return false;
                }

                $detalles = $solicitud->detalles()
                    ->orderBy('id_detalle_pedido')
                    ->lockForUpdate()
                    ->get();

                $detallesPendientes = $detalles
                    ->where('estado_respuesta', 'pendiente');

                if ($detallesPendientes->isEmpty()) {
                    return false;
                }

                foreach ($detallesPendientes as $detalle) {
                    $this->rechazarDetallePorVencimiento($detalle);
                }

                $this->actualizarEstadoSolicitud($solicitud);

                $this->registrarIncidencia($solicitud);

                $this->notificarComprador($solicitud);

                $this->actualizarEstadoPedidoGeneral(
                    $solicitud->id_pedido
                );

                return true;
            }, 3);

            if ($procesada) {
                $procesadas++;
            }
        }

        return $procesadas;
    }

    /**
     * Rechazar un detalle pendiente y liberar su reserva.
     */
    private function rechazarDetallePorVencimiento(
        DetallePedido $detalle
    ): void {
        $inventario = Inventario::query()
            ->where('id_producto', $detalle->id_producto)
            ->lockForUpdate()
            ->firstOrFail();

        $cantidad = (int) $detalle->cantidad;

        if (
            $cantidad < 1
            || $inventario->stock_reservado < $cantidad
            || $inventario->stock_fisico < $inventario->stock_reservado
        ) {
            throw ValidationException::withMessages([
                'inventario' => 'No se puede liberar la reserva porque el inventario presenta inconsistencias.',
            ]);
        }

        $inventario->stock_reservado -= $cantidad;
        $inventario->save();

        $estadoAnterior = $detalle->estado_respuesta;

        $detalle->estado_respuesta = 'rechazado';
        $detalle->disponibilidad_producto = false;
        $detalle->motivo_respuesta =
            'El vendedor no respondiÃ³ dentro del plazo de 24 horas.';
        $detalle->fecha_respuesta = now();
        $detalle->save();

        HistorialRespuestaProducto::query()->create([
            'id_detalle_pedido' => $detalle->id_detalle_pedido,
            'id_usuario_responsable' => null,
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo' => 'rechazado',
            'disponibilidad_producto' => false,
            'motivo_respuesta' => $detalle->motivo_respuesta,
            'dar_de_baja_publicacion' => null,
            'justificacion_publicacion' => null,
            'fecha_respuesta' => now(),
        ]);
    }

    /**
     * Actualizar el estado de la solicitud del vendedor.
     */
    private function actualizarEstadoSolicitud(
        PedidoVendedor $solicitud
    ): void {
        $detalles = $solicitud->detalles()->get();

        $total = $detalles->count();

        $aceptados = $detalles
            ->where('estado_respuesta', 'aceptado')
            ->count();

        $rechazados = $detalles
            ->where('estado_respuesta', 'rechazado')
            ->count();

        if ($total > 0 && $aceptados === $total) {
            $nuevoEstado = 'aceptado';
        } elseif ($total > 0 && $rechazados === $total) {
            $nuevoEstado = 'rechazado';
        } elseif ($aceptados > 0 && $rechazados > 0) {
            $nuevoEstado = 'parcial';
        } else {
            $nuevoEstado = 'rechazado';
        }

        $estadoAnterior = $solicitud->estado;

        $solicitud->estado = $nuevoEstado;
        $solicitud->fecha_respuesta = now();
        $solicitud->save();

        if ($estadoAnterior !== $nuevoEstado) {
            HistorialEstadoPedido::query()->create([
                'id_pedido_vendedor' => $solicitud->id_pedido_vendedor,
                'estado' => $nuevoEstado,
                'comentario' => 'La solicitud fue rechazada automÃ¡ticamente porque venciÃ³ el plazo de respuesta de 24 horas.',
                'fecha_cambio' => now(),
                'id_usuario_responsable' => null,
            ]);
        }
    }

    /**
     * Registrar una Ãºnica incidencia por solicitud vencida.
     */
    private function registrarIncidencia(
        PedidoVendedor $solicitud
    ): void {
        $vendedor = Vendedor::query()
            ->whereKey($solicitud->id_vendedor)
            ->lockForUpdate()
            ->firstOrFail();

        $incidenciaExistente = DB::table('incidencias_vendedor')
            ->where('id_pedido_vendedor', $solicitud->id_pedido_vendedor)
            ->exists();

        if ($incidenciaExistente) {
            return;
        }

        $ultimoNumero = DB::table('incidencias_vendedor')
            ->where('id_vendedor', $vendedor->id_vendedor)
            ->max('numero_incidente_total');

        $numeroTotal = ((int) $ultimoNumero) + 1;

        // El sistema contempla un mÃ¡ximo de tres ciclos de nueve incidentes.
        if ($numeroTotal > 27) {
            return;
        }

        $ciclo = intdiv($numeroTotal - 1, 9) + 1;
        $numeroCiclo = (($numeroTotal - 1) % 9) + 1;

        DB::table('incidencias_vendedor')->insert([
            'id_vendedor' => $vendedor->id_vendedor,
            'id_pedido_vendedor' => $solicitud->id_pedido_vendedor,
            'numero_incidente_total' => $numeroTotal,
            'ciclo' => $ciclo,
            'numero_incidente_ciclo' => $numeroCiclo,
            'fecha_incidente' => now(),
            'created_at' => now(),

        ]);
        $this->aplicarSancionPorIncidencia(
            $vendedor,
            $solicitud,
            $ciclo,
            $numeroCiclo
        );
    }

    /**
     * Notificar al comprador sobre el vencimiento.
     */
    private function notificarComprador(
        PedidoVendedor $solicitud
    ): void {
        $pedido = Pedido::query()
            ->whereKey($solicitud->id_pedido)
            ->firstOrFail();

        $yaNotificado = Notificacion::query()
            ->where('id_pedido_vendedor', $solicitud->id_pedido_vendedor)
            ->where('tipo', 'solicitud_vendedor_vencida')
            ->exists();

        if ($yaNotificado) {
            return;
        }

        $this->notificacionService->registrar(
            Usuario::query()->findOrFail($pedido->id_comprador),
            'solicitud_vendedor_vencida',
            'El vendedor no respondiÃ³ tu solicitud dentro de las 24 horas. Los productos pendientes fueron rechazados y sus reservas de inventario liberadas.',
            $solicitud->id_pedido_vendedor
        );
    }

    /**
     * Actualizar el estado agregado del pedido general.
     */
    private function actualizarEstadoPedidoGeneral(
        int $idPedido
    ): void {
        $pedido = Pedido::query()
            ->whereKey($idPedido)
            ->lockForUpdate()
            ->firstOrFail();

        $estados = $pedido->pedidosVendedor()
            ->pluck('estado');

        $total = $estados->count();

        $pendientes = $estados->filter(
            fn ($estado) => $estado === 'pendiente'
        )->count();

        $enProceso = $estados->filter(
            fn ($estado) => $estado === 'en_proceso'
        )->count();

        $aceptados = $estados->filter(
            fn ($estado) => $estado === 'aceptado'
        )->count();

        $rechazados = $estados->filter(
            fn ($estado) => $estado === 'rechazado'
        )->count();

        if ($total > 0 && $aceptados === $total) {
            $nuevoEstado = 'aceptado';
        } elseif ($total > 0 && $rechazados === $total) {
            $nuevoEstado = 'rechazado';
        } elseif ($pendientes > 0 || $enProceso > 0) {
            $nuevoEstado = 'en_proceso';
        } elseif ($aceptados > 0 && $rechazados > 0) {
            $nuevoEstado = 'parcial';
        } else {
            $nuevoEstado = 'parcial';
        }

        $pedido->estado_general = $nuevoEstado;
        $pedido->save();
    }

    /**
     * Aplicar las amonestaciones y sanciones segÃºn el ciclo.
     */
    private function aplicarSancionPorIncidencia(
        Vendedor $vendedor,
        PedidoVendedor $solicitud,
        int $ciclo,
        int $numeroCiclo
    ): void {
        $tipoAmonestacion = match ($numeroCiclo) {
            3 => 'amonestacion_primera',
            6 => 'amonestacion_segunda',
            9 => 'amonestacion_tercera',
            default => null,
        };

        if ($tipoAmonestacion !== null) {
            DB::table('sanciones_vendedor')->insertOrIgnore([
                'id_vendedor' => $vendedor->id_vendedor,
                'ciclo' => $ciclo,
                'incidente_umbral' => $numeroCiclo,
                'tipo' => $tipoAmonestacion,
                'aplicada_en' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $mensajesAmonestacion = [
                'amonestacion_primera' => 'Has recibido tu primera amonestaciÃ³n del ciclo '.$ciclo.' por incumplir el plazo de respuesta de una solicitud.',
                'amonestacion_segunda' => 'Has recibido tu segunda amonestaciÃ³n del ciclo '.$ciclo.'. Si continÃºan los incumplimientos, se aplicarÃ¡n sanciones adicionales.',
                'amonestacion_tercera' => 'Has recibido tu tercera amonestaciÃ³n del ciclo '.$ciclo.'. Has alcanzado el umbral de amonestaciones correspondiente.',
            ];

            $this->notificarVendedor(
                $vendedor,
                $solicitud,
                $tipoAmonestacion,
                $mensajesAmonestacion[$tipoAmonestacion]
            );
        }

        if ($numeroCiclo !== 9) {
            return;
        }

        if (in_array($ciclo, [1, 2], true)) {
            $fechaInicio = now();
            $fechaFin = $fechaInicio->copy()->addDays(15);

            $vendedor->suspendido_hasta = $fechaFin;
            $vendedor->save();

            DB::table('sanciones_vendedor')->insertOrIgnore([
                'id_vendedor' => $vendedor->id_vendedor,
                'ciclo' => $ciclo,
                'incidente_umbral' => 9,
                'tipo' => 'suspension_15_dias',
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'aplicada_en' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->notificarVendedor(
                $vendedor,
                $solicitud,
                'suspension_vendedor_15_dias',
                'Tu capacidad de vender ha sido suspendida durante 15 dÃ­as al completar el ciclo '.$ciclo.' de incumplimientos. Tu cuenta de comprador permanece activa.'
            );

            return;
        }

        if ($ciclo === 3) {
            $usuario = Usuario::query()
                ->whereKey($vendedor->id_usuario)
                ->lockForUpdate()
                ->firstOrFail();

            $rolVendedor = Rol::query()
                ->where('nombre', 'vendedor')
                ->firstOrFail();

            // Retirar Ãºnicamente la capacidad de vender.
            $usuario->roles()->detach($rolVendedor->id_rol);

            $vendedor->inhabilitado_permanentemente = true;
            $vendedor->save();

            DB::table('sanciones_vendedor')->insertOrIgnore([
                'id_vendedor' => $vendedor->id_vendedor,
                'ciclo' => 3,
                'incidente_umbral' => 9,
                'tipo' => 'inhabilitacion_permanente',
                'aplicada_en' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->notificarVendedor(
                $vendedor,
                $solicitud,
                'inhabilitacion_permanente_vendedor',
                'Tu perfil de vendedor ha sido inhabilitado permanentemente al completar el tercer ciclo de incumplimientos. Se ha retirado tu capacidad de vender, pero puedes continuar utilizando tu cuenta como comprador.'
            );
        }
    }

    /**
     * Registrar una notificaciÃ³n al vendedor sin duplicarla por solicitud.
     */
    private function notificarVendedor(
        Vendedor $vendedor,
        PedidoVendedor $solicitud,
        string $tipo,
        string $mensaje
    ): void {
        $yaNotificado = Notificacion::query()
            ->where('id_pedido_vendedor', $solicitud->id_pedido_vendedor)
            ->where('tipo', $tipo)
            ->exists();

        if ($yaNotificado) {
            return;
        }

        $usuario = Usuario::query()
            ->whereKey($vendedor->id_usuario)
            ->firstOrFail();

        $this->notificacionService->registrar(
            $usuario,
            $tipo,
            $mensaje,
            $solicitud->id_pedido_vendedor
        );
    }

}

=== FILE: .\app\Services\VendedorService.php ===
<?php

namespace App\Services;

use App\Models\Usuario;
use App\Models\Vendedor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class VendedorService
{
    /**
     * Obtener el perfil comercial de un usuario.
     */
    public function obtenerPerfil(Usuario $usuario): Vendedor
    {
        $vendedor = $usuario->vendedor()->first();

        if (! $vendedor) {
            throw (new ModelNotFoundException())
                ->setModel(Vendedor::class);
        }

        return $vendedor;
    }

    /**
     * Actualizar los datos comerciales de un vendedor.
     */
    public function actualizarPerfil(
        Usuario $usuario,
        array $datos
    ): Vendedor {
        $this->validarCuentaActiva($usuario);

        $datosValidados = Validator::make($datos, [
            'nombre_comercial' => [
                'required',
                'string',
                'max:150',
            ],
            'descripcion' => [
                'nullable',
                'string',
            ],
            'telefono_contacto' => [
                'nullable',
                'string',
                'max:25',
            ],
        ])->validate();

        return DB::transaction(function () use (
            $usuario,
            $datosValidados
        ) {
            $vendedor = $this->obtenerPerfil($usuario);

            $this->validarPuedeOperarComercialmente($vendedor);

            $vendedor->update($datosValidados);

            return $vendedor->fresh();
        });
    }

    /**
     * Desactivar un perfil comercial sin eliminar informaciÃ³n.
     */
    public function desactivarPerfil(Usuario $usuario): Vendedor
    {
        return DB::transaction(function () use ($usuario) {
            $vendedor = $this->obtenerPerfil($usuario);

            $vendedor->estado = 'inactivo';
            $vendedor->save();

            return $vendedor;
        });
    }

    /**
     * Reactivar un perfil comercial existente.
     */
    public function reactivarPerfil(Usuario $usuario): Vendedor
    {
        $this->validarCuentaActiva($usuario);

        return DB::transaction(function () use ($usuario) {
            $vendedor = $this->obtenerPerfil($usuario);

            if ($vendedor->inhabilitado_permanentemente) {
                throw new AuthorizationException(
                    'Tu perfil comercial estÃ¡ inhabilitado permanentemente.'
                );
            }

            if (
                $vendedor->suspendido_hasta !== null
                && $vendedor->suspendido_hasta->isFuture()
            ) {
                throw new AuthorizationException(
                    'No puedes reactivar tu perfil comercial mientras estÃ© vigente la suspensiÃ³n.'
                );
            }

            $vendedor->estado = 'activo';
            $vendedor->save();

            return $vendedor;
        });
    }

    /**
     * Comprobar si un perfil pertenece a un usuario.
     */
    public function esPropietario(
        Usuario $usuario,
        Vendedor $vendedor
    ): bool {
        return (int) $vendedor->id_usuario ===
            (int) $usuario->id_usuario;
    }

    /**
     * Impedir operaciones comerciales con cuentas inactivas.
     */
    private function validarCuentaActiva(Usuario $usuario): void
    {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            throw new AuthorizationException(
                'La cuenta debe estar activa para realizar esta operaciÃ³n.'
            );
        }
    }

    /**
     * Validar que el vendedor no tenga restricciones comerciales.
     */
    private function validarPuedeOperarComercialmente(
        Vendedor $vendedor
    ): void {
        if ($vendedor->inhabilitado_permanentemente) {
            throw new AuthorizationException(
                'Tu perfil comercial estÃ¡ inhabilitado permanentemente.'
            );
        }

        if (
            $vendedor->suspendido_hasta !== null
            && $vendedor->suspendido_hasta->isFuture()
        ) {
            throw new AuthorizationException(
                'Tu perfil comercial estÃ¡ suspendido temporalmente.'
            );
        }

        if ($vendedor->estado !== 'activo') {
            throw new AuthorizationException(
                'No puedes realizar operaciones con un perfil comercial inactivo.'
            );
        }
    }
}

=== FILE: .\app\Policies\PedidoPolicy.php ===
<?php

namespace App\Policies;

use App\Models\Pedido;
use App\Models\Usuario;

class PedidoPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->activo && $usuario->eliminado_en === null;
    }

    public function view(Usuario $usuario, Pedido $pedido): bool
    {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        return $this->esAdministrador($usuario)
            || $pedido->id_comprador === $usuario->id_usuario;
    }

    public function create(Usuario $usuario): bool
    {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        return $usuario->roles()
            ->where('roles.nombre', 'comprador')
            ->exists();
    }

    private function esAdministrador(Usuario $usuario): bool
    {
        return $usuario->roles()
            ->where('roles.nombre', 'administrador')
            ->exists();
    }
}

=== FILE: .\app\Policies\PedidoVendedorPolicy.php ===
<?php

namespace App\Policies;

use App\Models\PedidoVendedor;
use App\Models\Usuario;
use App\Models\Vendedor;

class PedidoVendedorPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        return $this->esAdministrador($usuario)
            || $usuario->vendedor()->exists();
    }

    public function view(
        Usuario $usuario,
        PedidoVendedor $pedidoVendedor
    ): bool {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        return $this->esAdministrador($usuario)
            || $pedidoVendedor->vendedor?->id_usuario === $usuario->id_usuario;
    }

    public function update(
        Usuario $usuario,
        PedidoVendedor $pedidoVendedor
    ): bool {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        $vendedor = $pedidoVendedor->vendedor;

        return $vendedor !== null
            && (int) $vendedor->id_usuario === (int) $usuario->id_usuario
            && $this->puedeOperarComercialmente($vendedor);
    }

    /**
     * Comprobar si el vendedor puede responder solicitudes.
     */
    private function puedeOperarComercialmente(Vendedor $vendedor): bool
    {
        return $vendedor->estado === 'activo'
            && ! $vendedor->inhabilitado_permanentemente
            && (
                $vendedor->suspendido_hasta === null
                || ! $vendedor->suspendido_hasta->isFuture()
            );
    }

    private function esAdministrador(Usuario $usuario): bool
    {
        return $usuario->roles()
            ->where('roles.nombre', 'administrador')
            ->exists();
    }
}

=== FILE: .\app\Policies\ProductoPolicy.php ===
<?php

namespace App\Policies;

use App\Models\Producto;
use App\Models\Usuario;
use App\Models\Vendedor;

class ProductoPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->activo && $usuario->eliminado_en === null;
    }

    public function view(Usuario $usuario, Producto $producto): bool
    {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        return (bool) $producto->activo
            || $this->esAdministrador($usuario)
            || $producto->vendedor?->id_usuario === $usuario->id_usuario;
    }

    public function create(Usuario $usuario): bool
    {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        $vendedor = $usuario->vendedor()->first();

        return $vendedor !== null
            && $this->puedeOperarComercialmente($vendedor);
    }

    public function update(Usuario $usuario, Producto $producto): bool
    {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        $vendedor = $producto->vendedor;

        return $vendedor !== null
            && (int) $vendedor->id_usuario === (int) $usuario->id_usuario
            && $this->puedeOperarComercialmente($vendedor);
    }

    public function delete(Usuario $usuario, Producto $producto): bool
    {
        return $this->update($usuario, $producto);
    }

    /**
     * Comprobar si el vendedor puede realizar operaciones comerciales.
     */
    private function puedeOperarComercialmente(Vendedor $vendedor): bool
    {
        return $vendedor->estado === 'activo'
            && ! $vendedor->inhabilitado_permanentemente
            && (
                $vendedor->suspendido_hasta === null
                || ! $vendedor->suspendido_hasta->isFuture()
            );
    }

    private function esAdministrador(Usuario $usuario): bool
    {
        return $usuario->roles()
            ->where('roles.nombre', 'administrador')
            ->exists();
    }
}

=== FILE: .\tests\Feature\Auth\AuthenticationTest.php ===
<?php

use Illuminate\Foundation\Testing\DatabaseTransactions;
use Laravel\Fortify\Features;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register', function () {
    $correo = fake()->unique()->safeEmail();

    $response = $this->post(route('register.store'), [
        'nombre' => 'John',
        'apellidos' => 'Doe',
        'correo' => $correo,
        'contrasena' => 'password',
        'contrasena_confirmation' => 'password',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();
});

=== FILE: .\tests\Feature\Auth\EmailVerificationTest.php ===
<?php

use App\Models\User;
use Illuminate\Auth\Events\Verified;
use Illuminate\Support\Facades\Event;
use Illuminate\Support\Facades\URL;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::emailVerification());
});

test('email verification screen can be rendered', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get(route('verification.notice'));

    $response->assertOk();
});

test('unverified users are redirected to the email verification prompt', function () {
    $user = User::factory()->unverified()->create();

    $response = $this->actingAs($user)->get(route('appearance.edit'));

    $response->assertRedirect(route('verification.notice'));
});

test('email can be verified', function () {
    $user = User::factory()->unverified()->create();

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)],
    );

    $response = $this->actingAs($user)->get($verificationUrl);

    Event::assertDispatched(Verified::class);

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    $response->assertRedirect(route('dashboard', absolute: false).'?verified=1');
});

test('email is not verified with invalid hash', function () {
    $user = User::factory()->unverified()->create();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1('wrong-email')],
    );

    $this->actingAs($user)->get($verificationUrl);

    expect($user->fresh()->hasVerifiedEmail())->toBeFalse();
});

test('already verified user visiting verification link is redirected without firing event again', function () {
    $user = User::factory()->create([
        'email_verified_at' => now(),
    ]);

    Event::fake();

    $verificationUrl = URL::temporarySignedRoute(
        'verification.verify',
        now()->addMinutes(60),
        ['id' => $user->id, 'hash' => sha1($user->email)],
    );

    $this->actingAs($user)->get($verificationUrl)
        ->assertRedirect(route('dashboard', absolute: false).'?verified=1');

    expect($user->fresh()->hasVerifiedEmail())->toBeTrue();
    Event::assertNotDispatched(Verified::class);
});

=== FILE: .\tests\Feature\Auth\InicioSesionTest.php ===
<?php

use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

test('un usuario puede iniciar sesion con su correo y contrasena', function () {
    $usuario = Usuario::factory()->create([
        'correo' => 'login-correcto@example.com',
        'contrasena' => 'password',
        'activo' => true,
    ]);

    $respuesta = $this->post(route('login.store'), [
        'correo' => 'login-correcto@example.com',
        'password' => 'password',
    ]);

    $respuesta->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($usuario);
});

test('no permite iniciar sesion con un correo inexistente', function () {
    $respuesta = $this->post(route('login.store'), [
        'correo' => 'inexistente@example.com',
        'password' => 'password',
    ]);

    $respuesta->assertSessionHasErrors();
    $this->assertGuest();
});

test('no permite iniciar sesion con una contrasena incorrecta', function () {
    Usuario::factory()->create([
        'correo' => 'password-incorrecto@example.com',
        'contrasena' => 'password',
        'activo' => true,
    ]);

    $respuesta = $this->post(route('login.store'), [
        'correo' => 'password-incorrecto@example.com',
        'password' => 'incorrecta',
    ]);

    $respuesta->assertSessionHasErrors();
    $this->assertGuest();
});

test('no permite iniciar sesion a una cuenta inactiva', function () {
    Usuario::factory()->create([
        'correo' => 'cuenta-inactiva@example.com',
        'contrasena' => 'password',
        'activo' => false,
    ]);

    $respuesta = $this->post(route('login.store'), [
        'correo' => 'cuenta-inactiva@example.com',
        'password' => 'password',
    ]);

    $respuesta->assertSessionHasErrors();
    $this->assertGuest();
});

test('no permite iniciar sesion a una cuenta eliminada', function () {
    $usuario = Usuario::factory()->create([
        'correo' => 'cuenta-eliminada@example.com',
        'contrasena' => 'password',
        'activo' => true,
    ]);

    $usuario->forceFill([
        'eliminado_en' => now(),
    ])->save();

    $respuesta = $this->post(route('login.store'), [
        'correo' => 'cuenta-eliminada@example.com',
        'password' => 'password',
    ]);

    $respuesta->assertSessionHasErrors();
    $this->assertGuest();
});

test('un usuario autenticado puede cerrar sesion', function () {
    $usuario = Usuario::factory()->create([
        'activo' => true,
    ]);

    $this->actingAs($usuario);

    $respuesta = $this->post(route('logout'));

    $respuesta->assertRedirect();
    $this->assertGuest();
});

test('recordar sesion genera un remember token', function () {
    $usuario = Usuario::factory()->create([
        'correo' => 'recordar-sesion@example.com',
        'contrasena' => 'password',
        'activo' => true,
    ]);

    $respuesta = $this->post(route('login.store'), [
        'correo' => 'recordar-sesion@example.com',
        'password' => 'password',
        'remember' => 'on',
    ]);

    $respuesta->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($usuario);

    expect($usuario->fresh()->getRememberToken())
        ->not->toBeNull()
        ->not->toBe('');
});

test('un visitante no puede acceder al dashboard', function () {
    $respuesta = $this->get(route('dashboard'));

    $respuesta->assertRedirect(route('login'));
    $this->assertGuest();
});

test('un usuario activo autenticado puede acceder al dashboard', function () {
    $usuario = Usuario::factory()->create([
        'activo' => true,
    ]);

    $respuesta = $this->actingAs($usuario)
        ->get(route('dashboard'));

    $respuesta->assertOk();
});
=== FILE: .\tests\Feature\Auth\PasswordConfirmationTest.php ===
<?php

use App\Models\User;

test('confirm password screen can be rendered', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)->get(route('password.confirm'));

    $response->assertOk();
});

=== FILE: .\tests\Feature\Auth\PasswordResetTest.php ===
<?php

use App\Models\Usuario;
use Illuminate\Auth\Notifications\ResetPassword;
use Illuminate\Support\Facades\Notification;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::resetPasswords());
});

test('reset password link screen can be rendered', function () {
    $response = $this->get(route('password.request'));

    $response->assertOk();
});

test('reset password link can be requested', function () {
    Notification::fake();

    $usuario = Usuario::factory()->create();

    $this->post(route('password.request'), [
        'correo' => $usuario->correo,
    ]);

    Notification::assertSentTo($usuario, ResetPassword::class);
});

test('reset password screen can be rendered', function () {
    Notification::fake();

    $usuario = Usuario::factory()->create();

    $this->post(route('password.request'), [
        'correo' => $usuario->correo,
    ]);

    Notification::assertSentTo(
        $usuario,
        ResetPassword::class,
        function ($notification) use ($usuario) {
            $response = $this->get(route('password.reset', [
                'token' => $notification->token,
                'email' => $usuario->correo,
            ]));

            $response->assertOk();

            return true;
        }
    );
});

test('password can be reset with valid token', function () {
    Notification::fake();

    $usuario = Usuario::factory()->create();

    $this->post(route('password.request'), [
        'correo' => $usuario->correo,
    ]);

    Notification::assertSentTo(
        $usuario,
        ResetPassword::class,
        function ($notification) use ($usuario) {
            $response = $this->post(route('password.update'), [
                'token' => $notification->token,
                'correo' => $usuario->correo,
                'password' => 'NuevaPassword123!',
                'password_confirmation' => 'NuevaPassword123!',
            ]);

            $response
                ->assertSessionHasNoErrors()
                ->assertRedirect(route('login', absolute: false));

            return true;
        }
    );

    expect(password_verify(
        'NuevaPassword123!',
        $usuario->fresh()->contrasena
    ))->toBeTrue();
});
=== FILE: .\tests\Feature\Auth\RegistrationTest.php ===
<?php

use App\Models\Usuario;
use Laravel\Fortify\Features;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::registration());
});

test('registration screen can be rendered', function () {
    $response = $this->get(route('register'));

    $response->assertOk();
});

test('new users can register with the buyer role and an active cart', function () {
    $correo = fake()->unique()->safeEmail();

    $response = $this->post(route('register.store'), [
        'nombre' => 'John',
        'apellidos' => 'Doe',
        'correo' => $correo,
        'contrasena' => 'password',
        'contrasena_confirmation' => 'password',
    ]);

    $response->assertSessionHasNoErrors()
        ->assertRedirect(route('dashboard', absolute: false));

    $this->assertAuthenticated();

    $usuario = Usuario::where('correo', $correo)->firstOrFail();

    expect($usuario->activo)->toBeTrue()
        ->and($usuario->roles()->pluck('nombre')->all())
        ->toBe(['comprador']);

    $this->assertDatabaseHas('carritos', [
        'id_usuario' => $usuario->id_usuario,
        'estado' => 'activo',
    ]);
});



test('public registration cannot assign the administrator role', function () {
    $response = $this->post(route('register.store'), [
        'nombre' => 'John',
        'apellidos' => 'Doe',
        'correo' => 'admin-attempt@example.com',
        'contrasena' => 'password',
        'contrasena_confirmation' => 'password',
        'rol' => 'administrador',
    ]);

    $response->assertSessionHasNoErrors();

    $usuario = Usuario::where('correo', 'admin-attempt@example.com')->firstOrFail();

    expect($usuario->roles()->pluck('nombre')->all())
        ->toBe(['comprador']);

    expect($usuario->roles()->where('roles.nombre', 'administrador')->exists())
        ->toBeFalse();
});

=== FILE: .\tests\Feature\Auth\TwoFactorChallengeTest.php ===
<?php

use App\Models\User;
use Laravel\Fortify\Features;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());
});

test('two factor challenge redirects to login when not authenticated', function () {
    $response = $this->get(route('two-factor.login'));

    $response->assertRedirect(route('login'));
});

test('two factor challenge can be rendered', function () {
    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);

    $user = User::factory()->withTwoFactor()->create();

    $this->post(route('login.store'), [
        'email' => $user->email,
        'password' => 'password',
    ])->assertRedirect(route('two-factor.login'));
});

=== FILE: .\tests\Feature\DashboardTest.php ===
<?php

use App\Models\Usuario;

test('guests are redirected to the login page', function () {
    $response = $this->get(route('dashboard'));
    $response->assertRedirect(route('login'));
});

test('authenticated users can visit the dashboard', function () {
    $user = Usuario::factory()->create();
    $this->actingAs($user);

    $response = $this->get(route('dashboard'));
    $response->assertOk();
});

=== FILE: .\tests\Feature\ExampleTest.php ===
<?php

test('returns a successful response', function () {
    $response = $this->get(route('home'));

    $response->assertOk();
});

=== FILE: .\tests\Feature\Jobs\EnviarCorreoNotificacionTest.php ===
<?php

use App\Jobs\EnviarCorreoNotificacion;
use App\Mail\CorreoNotificacion;
use App\Models\Usuario;
use App\Services\NotificacionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

uses(DatabaseTransactions::class);

test('el trabajo envÃ­a el correo con el contenido de la notificaciÃ³n', function () {
    Mail::fake();

    $usuario = Usuario::factory()->create();

    $notificacion = app(NotificacionService::class)->registrar(
        $usuario,
        'pedido_actualizado',
        'Tu pedido fue actualizado correctamente.'
    );

    $trabajo = new EnviarCorreoNotificacion(
        $notificacion->id_notificacion
    );

    $trabajo->handle();

    Mail::assertSent(
        CorreoNotificacion::class,
        function (CorreoNotificacion $correo) use ($usuario, $notificacion) {
            return $correo->hasTo($usuario->correo)
                && $correo->notificacion->id_notificacion === $notificacion->id_notificacion
                && str_contains(
                    $correo->render(),
                    'Tu pedido fue actualizado correctamente.'
                );
        }
    );
});

test('el trabajo no envÃ­a correo cuando la notificaciÃ³n no existe', function () {
    Mail::fake();
    Log::spy();

    $trabajo = new EnviarCorreoNotificacion(999999999);

    $trabajo->handle();

    Mail::assertNothingOutgoing();

    Log::shouldHaveReceived('warning')->once();
});

test('el trabajo registra el error cuando se agotan los intentos', function () {
    Log::spy();

    $trabajo = new EnviarCorreoNotificacion(123);

    $trabajo->failed(
        new RuntimeException('Error de conexiÃ³n con el servidor de correo.')
    );

    Log::shouldHaveReceived('error')->once();
});
=== FILE: .\tests\Feature\Policies\AutorizacionPoliciesTest.php ===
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
=== FILE: .\tests\Feature\Services\CarritoServiceTest.php ===
<?php

use App\Models\Carrito;
use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Usuario;
use App\Services\CarritoService;
use App\Services\ProductoService;
use App\Services\UsuarioService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;


uses(DatabaseTransactions::class);

/*
|--------------------------------------------------------------------------
| Funciones auxiliares para las pruebas del carrito
|--------------------------------------------------------------------------
*/

function crearUsuarioParaCarritoTest(): Usuario
{
    $usuario = Usuario::factory()->create();

    Carrito::create([
        'id_usuario' => $usuario->id_usuario,
        'estado' => 'activo',
    ]);

    return $usuario;
}

function crearVendedorParaCarritoTest(): Usuario
{
    $usuario = crearUsuarioParaCarritoTest();

    app(UsuarioService::class)->convertirEnVendedor(
        $usuario,
        'Tienda para pruebas de carrito'
    );

    return $usuario;
}

function crearProductoParaCarritoTest(
    Usuario $usuario,
    float $precio = 150.00,
    int $stockInicial = 10
): Producto {
    $categoria = Categoria::create([
        'nombre' => fake()->unique()->word(),
        'descripcion' => 'CategorÃ­a para pruebas de carrito',
        'activa' => true,
    ]);

    return app(ProductoService::class)->crear($usuario, [
        'id_categoria' => $categoria->id_categoria,
        'nombre' => 'Producto para pruebas de carrito',
        'descripcion' => 'Producto utilizado en pruebas automatizadas',
        'precio' => $precio,
        'stock_fisico' => $stockInicial,
    ]);
}

/*
|--------------------------------------------------------------------------
| Consultar carrito
|--------------------------------------------------------------------------
*/

test('un usuario puede consultar su carrito permanente', function () {
    $usuario = crearUsuarioParaCarritoTest();

    $carrito = app(CarritoService::class)->consultar($usuario);

    expect($carrito)
        ->toBeInstanceOf(Carrito::class)
        ->and($carrito->id_usuario)->toBe($usuario->id_usuario)
        ->and($carrito->estado)->toBe('activo')
        ->and($carrito->items)->toHaveCount(0);
});

test('consultar el carrito carga las relaciones de sus productos', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor);

    app(CarritoService::class)->agregar(
        $usuario,
        $producto->id_producto,
        2
    );

    $carrito = app(CarritoService::class)->consultar($usuario);

    $item = $carrito->items->first();

    expect($item->relationLoaded('producto'))->toBeTrue()
        ->and($item->producto->relationLoaded('categoria'))->toBeTrue()
        ->and($item->producto->relationLoaded('vendedor'))->toBeTrue()
        ->and($item->producto->relationLoaded('inventario'))->toBeTrue();
});

/*
|--------------------------------------------------------------------------
| Agregar productos
|--------------------------------------------------------------------------
*/

test('un usuario puede agregar un producto al carrito', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor, 150.00, 10);

    $item = app(CarritoService::class)->agregar(
        $usuario,
        $producto->id_producto,
        3
    );

    expect($item->cantidad)->toBe(3)
        ->and($item->id_producto)->toBe($producto->id_producto)
        ->and($usuario->carritos()->first()->items)->toHaveCount(1);
});

test('agregar un producto existente incrementa su cantidad', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor, 150.00, 10);

    $servicio = app(CarritoService::class);

    $servicio->agregar($usuario, $producto->id_producto, 2);
    $item = $servicio->agregar($usuario, $producto->id_producto, 3);

    expect($item->cantidad)->toBe(5)
        ->and($usuario->carritos()->first()->items)->toHaveCount(1);
});

test('agregar productos no modifica ni reserva el inventario', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor, 150.00, 10);

    app(CarritoService::class)->agregar(
        $usuario,
        $producto->id_producto,
        4
    );

    $inventario = $producto->inventario()->firstOrFail();

    expect($inventario->stock_fisico)->toBe(10)
        ->and($inventario->stock_reservado)->toBe(0);
});

test('no se puede agregar un producto inactivo', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor);

    $producto->update([
        'activo' => false,
    ]);

    expect(fn () => app(CarritoService::class)->agregar(
        $usuario,
        $producto->id_producto,
        1
    ))->toThrow(ModelNotFoundException::class);
});

test('no se puede agregar una cantidad superior al stock disponible', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor, 150.00, 10);

    expect(fn () => app(CarritoService::class)->agregar(
        $usuario,
        $producto->id_producto,
        11
    ))->toThrow(ValidationException::class);
});

test('al agregar se considera el stock reservado', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor, 150.00, 10);

    $producto->inventario->update([
        'stock_reservado' => 5,
    ]);

    expect(fn () => app(CarritoService::class)->agregar(
        $usuario,
        $producto->id_producto,
        6
    ))->toThrow(ValidationException::class);
});

test('no se puede agregar una cantidad igual a cero', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor);

    expect(fn () => app(CarritoService::class)->agregar(
        $usuario,
        $producto->id_producto,
        0
    ))->toThrow(ValidationException::class);
});

/*
|--------------------------------------------------------------------------
| Actualizar cantidades
|--------------------------------------------------------------------------
*/

test('un usuario puede actualizar la cantidad de un producto', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor, 150.00, 10);

    $servicio = app(CarritoService::class);

    $servicio->agregar($usuario, $producto->id_producto, 2);

    $item = $servicio->actualizarCantidad(
        $usuario,
        $producto->id_producto,
        5
    );

    expect($item->cantidad)->toBe(5);
});

test('no se puede actualizar una cantidad superior al stock disponible', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor, 150.00, 10);

    $servicio = app(CarritoService::class);

    $servicio->agregar($usuario, $producto->id_producto, 2);

    expect(fn () => $servicio->actualizarCantidad(
        $usuario,
        $producto->id_producto,
        11
    ))->toThrow(ValidationException::class);

    $item = $usuario->carritos()->first()->items()->first();

    expect($item->cantidad)->toBe(2);
});

test('no se puede actualizar una cantidad igual a cero', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor);

    app(CarritoService::class)->agregar(
        $usuario,
        $producto->id_producto,
        2
    );

    expect(fn () => app(CarritoService::class)->actualizarCantidad(
        $usuario,
        $producto->id_producto,
        0
    ))->toThrow(ValidationException::class);
});

/*
|--------------------------------------------------------------------------
| Quitar productos
|--------------------------------------------------------------------------
*/

test('un usuario puede quitar un producto de su carrito', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor);

    $servicio = app(CarritoService::class);

    $servicio->agregar($usuario, $producto->id_producto, 2);

    $resultado = $servicio->quitar(
        $usuario,
        $producto->id_producto
    );

    expect($resultado)->toBeTrue()
        ->and($usuario->carritos()->first()->items)->toHaveCount(0);
});

test('quitar devuelve false cuando el producto no existe en el carrito', function () {
    $usuario = crearUsuarioParaCarritoTest();

    $resultado = app(CarritoService::class)->quitar(
        $usuario,
        999999
    );

    expect($resultado)->toBeFalse();
});

/*
|--------------------------------------------------------------------------
| Vaciar carrito
|--------------------------------------------------------------------------
*/

test('un usuario puede vaciar su carrito sin eliminarlo', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $productoUno = crearProductoParaCarritoTest($vendedor);
    $productoDos = crearProductoParaCarritoTest($vendedor);

    $servicio = app(CarritoService::class);

    $servicio->agregar($usuario, $productoUno->id_producto, 2);
    $servicio->agregar($usuario, $productoDos->id_producto, 3);

    $carritoOriginal = $usuario->carritos()->firstOrFail();

    $cantidadEliminada = $servicio->vaciar($usuario);

    $carrito = $usuario->carritos()->firstOrFail();

    expect($cantidadEliminada)->toBe(2)
        ->and($carrito->id_carrito)->toBe($carritoOriginal->id_carrito)
        ->and($carrito->items()->count())->toBe(0);
});

/*
|--------------------------------------------------------------------------
| Calcular total
|--------------------------------------------------------------------------
*/

test('el total del carrito se calcula correctamente', function () {
    $usuario = crearUsuarioParaCarritoTest();

    $vendedorUno = crearVendedorParaCarritoTest();
    $vendedorDos = crearVendedorParaCarritoTest();

    $productoUno = crearProductoParaCarritoTest(
        $vendedorUno,
        150.00,
        10
    );

    $productoDos = crearProductoParaCarritoTest(
        $vendedorDos,
        25.50,
        10
    );

    $servicio = app(CarritoService::class);

    $servicio->agregar($usuario, $productoUno->id_producto, 2);
    $servicio->agregar($usuario, $productoDos->id_producto, 3);

    $total = $servicio->calcularTotal($usuario);

    expect($total)->toBe('376.50');
});

/*
|--------------------------------------------------------------------------
| Cuenta y consistencia del carrito
|--------------------------------------------------------------------------
*/

test('una cuenta inactiva no puede consultar su carrito', function () {
    $usuario = crearUsuarioParaCarritoTest();

    $usuario->activo = false;
    $usuario->save();

    expect(fn () => app(CarritoService::class)->consultar(
        $usuario
    ))->toThrow(AuthorizationException::class);
});

test('una cuenta inactiva no puede agregar productos al carrito', function () {
    $usuario = crearUsuarioParaCarritoTest();
    $vendedor = crearVendedorParaCarritoTest();

    $producto = crearProductoParaCarritoTest($vendedor);

    $usuario->activo = false;
    $usuario->save();

    expect(fn () => app(CarritoService::class)->agregar(
        $usuario,
        $producto->id_producto,
        1
    ))->toThrow(AuthorizationException::class);
});

test('se genera una excepciÃ³n cuando el usuario no tiene carrito', function () {
    $usuario = Usuario::factory()->create();

    expect(fn () => app(CarritoService::class)->consultar(
        $usuario
    ))->toThrow(ModelNotFoundException::class);
});

test('se detecta cuando un usuario tiene carritos duplicados', function () {
    $usuario = crearUsuarioParaCarritoTest();

    Carrito::create([
        'id_usuario' => $usuario->id_usuario,
        'estado' => 'activo',
    ]);

    expect(fn () => app(CarritoService::class)->consultar(
        $usuario
    ))->toThrow(LogicException::class);
});

test('no se puede administrar un carrito que no estÃ¡ activo', function () {
    $usuario = crearUsuarioParaCarritoTest();

    $carrito = $usuario->carritos()->firstOrFail();

    $carrito->update([
        'estado' => 'inactivo',
    ]);

    expect(fn () => app(CarritoService::class)->consultar(
        $usuario
    ))->toThrow(AuthorizationException::class);
});

=== FILE: .\tests\Feature\Services\CategoriaServiceTest.php ===
<?php

use App\Models\Categoria;
use App\Services\CategoriaService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;

uses(DatabaseTransactions::class);

test('se pueden listar todas las categorias', function () {
    Categoria::create(['nombre' => 'Electronica']);
    Categoria::create(['nombre' => 'Ropa']);

    $categorias = app(CategoriaService::class)->listar();

    expect($categorias)->toHaveCount(2);
});

test('se pueden listar solamente las categorias activas', function () {
    Categoria::create([
        'nombre' => 'Electronica',
        'activa' => true,
    ]);

    Categoria::create([
        'nombre' => 'Ropa',
        'activa' => false,
    ]);

    $categorias = app(CategoriaService::class)->listar(true);

    expect($categorias)->toHaveCount(1)
        ->and($categorias->first()->nombre)->toBe('Electronica');
});

test('se puede consultar una categoria existente', function () {
    $categoria = Categoria::create([
        'nombre' => 'Electronica',
    ]);

    $resultado = app(CategoriaService::class)
        ->obtener($categoria->id_categoria);

    expect($resultado->nombre)->toBe('Electronica');
});

test('no se puede consultar una categoria inexistente', function () {
    expect(fn () => app(CategoriaService::class)->obtener(999999))
        ->toThrow(ModelNotFoundException::class);
});

test('se puede crear una categoria', function () {
    $categoria = app(CategoriaService::class)->crear([
        'nombre' => 'Electronica',
        'descripcion' => 'Productos electronicos',
    ]);

    expect($categoria->nombre)->toBe('Electronica')
        ->and($categoria->descripcion)->toBe('Productos electronicos')
        ->and($categoria->activa)->toBeTrue();
});

test('no se permite crear categorias con nombres duplicados', function () {
    Categoria::create([
        'nombre' => 'Electronica',
    ]);

    expect(fn () => app(CategoriaService::class)->crear([
        'nombre' => 'Electronica',
    ]))->toThrow(ValidationException::class);
});

test('se puede actualizar una categoria conservando su nombre', function () {
    $categoria = Categoria::create([
        'nombre' => 'Electronica',
        'descripcion' => 'Descripcion original',
    ]);

    $actualizada = app(CategoriaService::class)->actualizar(
        $categoria->id_categoria,
        [
            'nombre' => 'Electronica',
            'descripcion' => 'Descripcion actualizada',
        ]
    );

    expect($actualizada->nombre)->toBe('Electronica')
        ->and($actualizada->descripcion)->toBe('Descripcion actualizada');
});

test('la actualizacion no permite modificar campos protegidos', function () {
    $categoria = Categoria::create([
        'nombre' => 'Electronica',
        'activa' => true,
    ]);

    $actualizada = app(CategoriaService::class)->actualizar(
        $categoria->id_categoria,
        [
            'nombre' => 'Electronica',
            'descripcion' => 'Actualizada',
            'id_categoria' => 999999,
            'activa' => false,
        ]
    );

    expect($actualizada->id_categoria)->toBe($categoria->id_categoria)
        ->and($actualizada->activa)->toBeTrue();
});

test('se puede desactivar una categoria sin eliminarla', function () {
    $categoria = Categoria::create([
        'nombre' => 'Electronica',
    ]);

    $desactivada = app(CategoriaService::class)
        ->desactivar($categoria->id_categoria);

    expect($desactivada->activa)->toBeFalse()
        ->and(Categoria::whereKey($categoria->id_categoria)->exists())
        ->toBeTrue();
});

test('se puede reactivar una categoria', function () {
    $categoria = Categoria::create([
        'nombre' => 'Electronica',
        'activa' => false,
    ]);

    $reactivada = app(CategoriaService::class)
        ->reactivar($categoria->id_categoria);

    expect($reactivada->activa)->toBeTrue();
});

=== FILE: .\tests\Feature\Services\FavoritoServiceTest.php ===
<?php

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Usuario;
use App\Services\FavoritoService;
use App\Services\ProductoService;
use App\Services\UsuarioService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

/*
|--------------------------------------------------------------------------
| Funciones auxiliares
|--------------------------------------------------------------------------
*/

function crearUsuarioParaFavoritosTest(): Usuario
{
    return Usuario::factory()->create();
}

function crearVendedorParaFavoritosTest(): Usuario
{
    $usuario = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $usuario,
        'Tienda para favoritos'
    );

    return $usuario;
}

function crearProductoParaFavoritosTest(
    Usuario $vendedor,
    bool $activo = true
): Producto {
    $categoria = Categoria::create([
        'nombre' => fake()->unique()->word(),
        'descripcion' => 'Categoria para pruebas de favoritos',
        'activa' => true,
    ]);

    $producto = app(ProductoService::class)->crear($vendedor, [
        'id_categoria' => $categoria->id_categoria,
        'nombre' => 'Producto para favoritos',
        'descripcion' => 'Producto utilizado en pruebas',
        'precio' => 150.00,
        'stock_fisico' => 10,
    ]);

    if (! $activo) {
        $producto->update(['activo' => false]);
    }

    return $producto;
}

/*
|--------------------------------------------------------------------------
| Agregar favoritos
|--------------------------------------------------------------------------
*/

test('un usuario puede agregar un producto activo a favoritos', function () {
    $usuario = crearUsuarioParaFavoritosTest();
    $vendedor = crearVendedorParaFavoritosTest();

    $producto = crearProductoParaFavoritosTest($vendedor);

    $resultado = app(FavoritoService::class)->agregar(
        $usuario,
        $producto->id_producto
    );

    expect($resultado)->toBeInstanceOf(Producto::class)
        ->and($resultado->id_producto)->toBe($producto->id_producto)
        ->and($usuario->productosFavoritos()->count())->toBe(1);
});

test('agregar dos veces el mismo producto no genera duplicados', function () {
    $usuario = crearUsuarioParaFavoritosTest();
    $vendedor = crearVendedorParaFavoritosTest();

    $producto = crearProductoParaFavoritosTest($vendedor);

    $servicio = app(FavoritoService::class);

    $servicio->agregar($usuario, $producto->id_producto);
    $servicio->agregar($usuario, $producto->id_producto);

    expect($usuario->productosFavoritos()->count())->toBe(1);
});

test('no se puede agregar un producto inactivo a favoritos', function () {
    $usuario = crearUsuarioParaFavoritosTest();
    $vendedor = crearVendedorParaFavoritosTest();

    $producto = crearProductoParaFavoritosTest($vendedor, false);

    expect(fn () => app(FavoritoService::class)->agregar(
        $usuario,
        $producto->id_producto
    ))->toThrow(ModelNotFoundException::class);

    expect($usuario->productosFavoritos()->count())->toBe(0);
});

test('no se puede agregar un producto inexistente a favoritos', function () {
    $usuario = crearUsuarioParaFavoritosTest();

    expect(fn () => app(FavoritoService::class)->agregar(
        $usuario,
        999999
    ))->toThrow(ModelNotFoundException::class);
});

/*
|--------------------------------------------------------------------------
| Quitar favoritos
|--------------------------------------------------------------------------
*/

test('un usuario puede quitar un producto de favoritos', function () {
    $usuario = crearUsuarioParaFavoritosTest();
    $vendedor = crearVendedorParaFavoritosTest();

    $producto = crearProductoParaFavoritosTest($vendedor);

    $servicio = app(FavoritoService::class);

    $servicio->agregar($usuario, $producto->id_producto);

    $resultado = $servicio->quitar(
        $usuario,
        $producto->id_producto
    );

    expect($resultado)->toBeTrue()
        ->and($usuario->productosFavoritos()->count())->toBe(0);
});

test('quitar un producto que no estaba en favoritos devuelve false', function () {
    $usuario = crearUsuarioParaFavoritosTest();
    $vendedor = crearVendedorParaFavoritosTest();

    $producto = crearProductoParaFavoritosTest($vendedor);

    $resultado = app(FavoritoService::class)->quitar(
        $usuario,
        $producto->id_producto
    );

    expect($resultado)->toBeFalse()
        ->and($usuario->productosFavoritos()->count())->toBe(0);
});

/*
|--------------------------------------------------------------------------
| Consultar favoritos
|--------------------------------------------------------------------------
*/

test('un usuario puede consultar sus productos favoritos', function () {
    $usuario = crearUsuarioParaFavoritosTest();
    $vendedor = crearVendedorParaFavoritosTest();

    $producto1 = crearProductoParaFavoritosTest($vendedor);
    $producto2 = crearProductoParaFavoritosTest($vendedor);

    $servicio = app(FavoritoService::class);

    $servicio->agregar($usuario, $producto1->id_producto);
    $servicio->agregar($usuario, $producto2->id_producto);

    $favoritos = $servicio->listar($usuario);

    expect($favoritos)->toHaveCount(2)
        ->and($favoritos->pluck('id_producto')->all())
        ->toContain($producto1->id_producto, $producto2->id_producto);
});

test('la lista de favoritos no incluye productos desactivados', function () {
    $usuario = crearUsuarioParaFavoritosTest();
    $vendedor = crearVendedorParaFavoritosTest();

    $productoActivo = crearProductoParaFavoritosTest($vendedor);
    $productoDesactivado = crearProductoParaFavoritosTest($vendedor);

    $servicio = app(FavoritoService::class);

    $servicio->agregar($usuario, $productoActivo->id_producto);
    $servicio->agregar($usuario, $productoDesactivado->id_producto);

    $productoDesactivado->update(['activo' => false]);

    $favoritos = $servicio->listar($usuario);

    expect($favoritos)->toHaveCount(1)
        ->and($favoritos->first()->id_producto)
        ->toBe($productoActivo->id_producto);
});

test('los favoritos de un usuario no aparecen en la lista de otro', function () {
    $usuario1 = crearUsuarioParaFavoritosTest();
    $usuario2 = crearUsuarioParaFavoritosTest();
    $vendedor = crearVendedorParaFavoritosTest();

    $producto = crearProductoParaFavoritosTest($vendedor);

    $servicio = app(FavoritoService::class);

    $servicio->agregar($usuario1, $producto->id_producto);

    expect($servicio->listar($usuario1))->toHaveCount(1)
        ->and($servicio->listar($usuario2))->toHaveCount(0);
});

/*
|--------------------------------------------------------------------------
| Permisos de cuenta
|--------------------------------------------------------------------------
*/

test('una cuenta inactiva no puede agregar favoritos', function () {
    $usuario = crearUsuarioParaFavoritosTest();
    $vendedor = crearVendedorParaFavoritosTest();

    $producto = crearProductoParaFavoritosTest($vendedor);

    $usuario->activo = false;
    $usuario->save();

    expect(fn () => app(FavoritoService::class)->agregar(
        $usuario,
        $producto->id_producto
    ))->toThrow(AuthorizationException::class);
});

test('una cuenta inactiva no puede quitar favoritos', function () {
    $usuario = crearUsuarioParaFavoritosTest();
    $vendedor = crearVendedorParaFavoritosTest();

    $producto = crearProductoParaFavoritosTest($vendedor);

    $servicio = app(FavoritoService::class);

    $servicio->agregar($usuario, $producto->id_producto);

    $usuario->activo = false;
    $usuario->save();

    expect(fn () => $servicio->quitar(
        $usuario,
        $producto->id_producto
    ))->toThrow(AuthorizationException::class);
});

test('una cuenta inactiva no puede consultar favoritos', function () {
    $usuario = crearUsuarioParaFavoritosTest();

    $usuario->activo = false;
    $usuario->save();

    expect(fn () => app(FavoritoService::class)->listar(
        $usuario
    ))->toThrow(AuthorizationException::class);
});

=== FILE: .\tests\Feature\Services\InventarioServiceTest.php ===
<?php

use App\Models\Categoria;
use App\Models\Inventario;
use App\Models\Producto;
use App\Models\Usuario;
use App\Services\InventarioService;
use App\Services\ProductoService;
use App\Services\UsuarioService;
use App\Services\VendedorService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;

uses(DatabaseTransactions::class);

/*
|--------------------------------------------------------------------------
| Funciones auxiliares para las pruebas de inventario
|--------------------------------------------------------------------------
*/

function crearVendedorParaInventarioTest(): Usuario
{
    $usuario = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $usuario,
        'Tienda de inventario'
    );

    return $usuario;
}

function crearCategoriaParaInventarioTest(): Categoria
{
    return Categoria::create([
        'nombre' => fake()->unique()->word(),
        'descripcion' => 'Categoria para pruebas de inventario',
        'activa' => true,
    ]);
}

function crearProductoParaInventarioTest(
    Usuario $usuario,
    int $stockInicial = 10
): Producto {
    $categoria = crearCategoriaParaInventarioTest();

    return app(ProductoService::class)->crear($usuario, [
        'id_categoria' => $categoria->id_categoria,
        'nombre' => 'Producto para inventario',
        'descripcion' => 'Producto utilizado en pruebas',
        'precio' => 150.00,
        'stock_fisico' => $stockInicial,
    ]);
}

/*
|--------------------------------------------------------------------------
| Consultar inventario
|--------------------------------------------------------------------------
*/

test('un vendedor puede consultar el inventario de su producto', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario, 10);

    $inventario = app(InventarioService::class)->consultar(
        $usuario,
        $producto->id_producto
    );

    expect($inventario)->toBeInstanceOf(Inventario::class)
        ->and($inventario->stock_fisico)->toBe(10)
        ->and($inventario->stock_reservado)->toBe(0)
        ->and($inventario->stock_disponible)->toBe(10);
});

test('el stock disponible se calcula restando las unidades reservadas', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario, 20);

    $producto->inventario->update([
        'stock_reservado' => 5,
    ]);

    $inventario = app(InventarioService::class)->consultar(
        $usuario,
        $producto->id_producto
    );

    expect($inventario->stock_fisico)->toBe(20)
        ->and($inventario->stock_reservado)->toBe(5)
        ->and($inventario->stock_disponible)->toBe(15);
});

/*
|--------------------------------------------------------------------------
| Aumentar stock fÃ­sico
|--------------------------------------------------------------------------
*/

test('un vendedor puede aumentar el stock fÃ­sico de su producto', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario, 10);

    $inventario = app(InventarioService::class)->aumentarStock(
        $usuario,
        $producto->id_producto,
        5
    );

    expect($inventario->stock_fisico)->toBe(15)
        ->and($inventario->stock_reservado)->toBe(0)
        ->and($inventario->stock_disponible)->toBe(15);
});

test('aumentar el stock no modifica las unidades reservadas', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario, 20);

    $producto->inventario->update([
        'stock_reservado' => 5,
    ]);

    $inventario = app(InventarioService::class)->aumentarStock(
        $usuario,
        $producto->id_producto,
        10
    );

    expect($inventario->stock_fisico)->toBe(30)
        ->and($inventario->stock_reservado)->toBe(5)
        ->and($inventario->stock_disponible)->toBe(25);
});

/*
|--------------------------------------------------------------------------
| Reducir stock fÃ­sico
|--------------------------------------------------------------------------
*/

test('un vendedor puede reducir el stock disponible de su producto', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario, 20);

    $producto->inventario->update([
        'stock_reservado' => 5,
    ]);

    $inventario = app(InventarioService::class)->reducirStock(
        $usuario,
        $producto->id_producto,
        10
    );

    expect($inventario->stock_fisico)->toBe(10)
        ->and($inventario->stock_reservado)->toBe(5)
        ->and($inventario->stock_disponible)->toBe(5);
});

test('no se puede reducir el stock fÃ­sico por debajo del reservado', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario, 10);

    $producto->inventario->update([
        'stock_reservado' => 5,
    ]);

    expect(fn () => app(InventarioService::class)->reducirStock(
        $usuario,
        $producto->id_producto,
        6
    ))->toThrow(ValidationException::class);

    $inventario = $producto->inventario()->firstOrFail();

    expect($inventario->stock_fisico)->toBe(10)
        ->and($inventario->stock_reservado)->toBe(5);
});

/*
|--------------------------------------------------------------------------
| Actualizar stock fÃ­sico
|--------------------------------------------------------------------------
*/

test('un vendedor puede establecer una nueva cantidad de stock fÃ­sico', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario, 10);

    $inventario = app(InventarioService::class)->actualizarStockFisico(
        $usuario,
        $producto->id_producto,
        25
    );

    expect($inventario->stock_fisico)->toBe(25)
        ->and($inventario->stock_reservado)->toBe(0)
        ->and($inventario->stock_disponible)->toBe(25);
});

test('se puede actualizar el stock fÃ­sico hasta la cantidad reservada', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario, 20);

    $producto->inventario->update([
        'stock_reservado' => 5,
    ]);

    $inventario = app(InventarioService::class)->actualizarStockFisico(
        $usuario,
        $producto->id_producto,
        5
    );

    expect($inventario->stock_fisico)->toBe(5)
        ->and($inventario->stock_reservado)->toBe(5)
        ->and($inventario->stock_disponible)->toBe(0);
});

test('no se puede establecer un stock fÃ­sico menor al reservado', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario, 20);

    $producto->inventario->update([
        'stock_reservado' => 5,
    ]);

    expect(fn () => app(InventarioService::class)->actualizarStockFisico(
        $usuario,
        $producto->id_producto,
        4
    ))->toThrow(ValidationException::class);
});

/*
|--------------------------------------------------------------------------
| Validaciones de cantidades
|--------------------------------------------------------------------------
*/

test('no se puede aumentar el stock con una cantidad igual a cero', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario);

    expect(fn () => app(InventarioService::class)->aumentarStock(
        $usuario,
        $producto->id_producto,
        0
    ))->toThrow(ValidationException::class);
});

test('no se puede reducir el stock con una cantidad negativa', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario);

    expect(fn () => app(InventarioService::class)->reducirStock(
        $usuario,
        $producto->id_producto,
        -1
    ))->toThrow(ValidationException::class);
});

test('no se puede establecer un stock fÃ­sico negativo', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario);

    expect(fn () => app(InventarioService::class)->actualizarStockFisico(
        $usuario,
        $producto->id_producto,
        -1
    ))->toThrow(ValidationException::class);
});

/*
|--------------------------------------------------------------------------
| Propiedad y permisos
|--------------------------------------------------------------------------
*/

test('un vendedor no puede consultar el inventario de otro vendedor', function () {
    $propietario = crearVendedorParaInventarioTest();
    $otroVendedor = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($propietario);

    expect(fn () => app(InventarioService::class)->consultar(
        $otroVendedor,
        $producto->id_producto
    ))->toThrow(ModelNotFoundException::class);
});

test('un vendedor no puede modificar el inventario de otro vendedor', function () {
    $propietario = crearVendedorParaInventarioTest();
    $otroVendedor = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($propietario);

    expect(fn () => app(InventarioService::class)->aumentarStock(
        $otroVendedor,
        $producto->id_producto,
        5
    ))->toThrow(ModelNotFoundException::class);
});

test('una cuenta inactiva no puede administrar inventarios', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario);

    $usuario->activo = false;
    $usuario->save();

    expect(fn () => app(InventarioService::class)->consultar(
        $usuario,
        $producto->id_producto
    ))->toThrow(AuthorizationException::class);
});

test('un perfil de vendedor inactivo no puede modificar inventarios', function () {
    $usuario = crearVendedorParaInventarioTest();

    $producto = crearProductoParaInventarioTest($usuario);

    app(VendedorService::class)->desactivarPerfil($usuario);

    expect(fn () => app(InventarioService::class)->aumentarStock(
        $usuario,
        $producto->id_producto,
        5
    ))->toThrow(AuthorizationException::class);
});

=== FILE: .\tests\Feature\Services\NotificacionServiceTest.php ===
<?php

use App\Models\Notificacion;
use App\Models\Usuario;
use App\Services\NotificacionService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

test('registra y consulta notificaciones Ãºnicamente del usuario correspondiente', function () {
    $servicio = app(NotificacionService::class);

    $usuario = Usuario::factory()->create();
    $otroUsuario = Usuario::factory()->create();

    $primera = $servicio->registrar(
        $usuario,
        'pedido_actualizado',
        'Tu pedido fue actualizado.'
    );

    $segunda = $servicio->registrar(
        $usuario,
        'producto_rechazado',
        'Un producto fue rechazado.'
    );

    $servicio->registrar(
        $otroUsuario,
        'pedido_actualizado',
        'NotificaciÃ³n de otro usuario.'
    );

    $notificaciones = $servicio->obtenerNotificaciones($usuario);

    expect($primera->id_usuario)->toBe($usuario->id_usuario)
        ->and($primera->leida)->toBeFalse()
        ->and($notificaciones)->toHaveCount(2)
        ->and($notificaciones->pluck('id_notificacion')->all())
        ->toContain($primera->id_notificacion, $segunda->id_notificacion)
        ->and($servicio->contarNoLeidas($usuario))->toBe(2)
        ->and($servicio->obtenerNotificaciones($otroUsuario))->toHaveCount(1);
});

test('limita la cantidad de notificaciones consultadas', function () {
    $servicio = app(NotificacionService::class);
    $usuario = Usuario::factory()->create();

    for ($i = 1; $i <= 5; $i++) {
        $servicio->registrar(
            $usuario,
            'prueba',
            'NotificaciÃ³n '.$i
        );
    }

    expect($servicio->obtenerNotificaciones($usuario, 2))->toHaveCount(2)
        ->and($servicio->obtenerNotificaciones($usuario, 0))->toHaveCount(1)
        ->and($servicio->obtenerNotificaciones($usuario, 150))->toHaveCount(5);
});

test('marca una notificaciÃ³n propia como leÃ­da sin modificar las demÃ¡s', function () {
    $servicio = app(NotificacionService::class);

    $usuario = Usuario::factory()->create();
    $otroUsuario = Usuario::factory()->create();

    $notificacion = $servicio->registrar(
        $usuario,
        'pedido_actualizado',
        'Tu pedido fue actualizado.'
    );

    $notificacionAjena = $servicio->registrar(
        $otroUsuario,
        'pedido_actualizado',
        'NotificaciÃ³n privada.'
    );

    $resultado = $servicio->marcarComoLeida(
        $usuario,
        $notificacion->id_notificacion
    );

    expect($resultado->leida)->toBeTrue()
        ->and($resultado->fecha_lectura)->not->toBeNull()
        ->and($servicio->contarNoLeidas($usuario))->toBe(0)
        ->and($notificacionAjena->fresh()->leida)->toBeFalse();

    expect(fn () => $servicio->marcarComoLeida(
        $usuario,
        $notificacionAjena->id_notificacion
    ))->toThrow(ModelNotFoundException::class);
});

test('marca todas las notificaciones propias como leÃ­das', function () {
    $servicio = app(NotificacionService::class);

    $usuario = Usuario::factory()->create();
    $otroUsuario = Usuario::factory()->create();

    for ($i = 1; $i <= 3; $i++) {
        $servicio->registrar(
            $usuario,
            'prueba',
            'NotificaciÃ³n '.$i
        );
    }

    $notificacionAjena = $servicio->registrar(
        $otroUsuario,
        'prueba',
        'NotificaciÃ³n ajena.'
    );

    expect($servicio->marcarTodasComoLeidas($usuario))->toBe(3)
        ->and($servicio->contarNoLeidas($usuario))->toBe(0)
        ->and($notificacionAjena->fresh()->leida)->toBeFalse()
        ->and($servicio->marcarTodasComoLeidas($usuario))->toBe(0);
});
=== FILE: .\tests\Feature\Services\PedidoServiceTest.php ===
<?php

use App\Models\Carrito;
use App\Models\Categoria;
use App\Models\ItemCarrito;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Usuario;
use App\Services\PedidoService;
use App\Services\ProductoService;
use App\Services\UsuarioService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;

uses(DatabaseTransactions::class);

/*
|--------------------------------------------------------------------------
| Funciones auxiliares para las pruebas de pedidos
|--------------------------------------------------------------------------
*/

function crearCompradorParaPedidoTest(): Usuario
{
    $usuario = Usuario::factory()->create();

    app(UsuarioService::class)->asignarRol(
        $usuario,
        'comprador'
    );

    Carrito::create([
        'id_usuario' => $usuario->id_usuario,
        'estado' => 'activo',
    ]);

    return $usuario;
}

function crearVendedorParaPedidoTest(): Usuario
{
    $usuario = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $usuario,
        'Tienda para pruebas de pedidos'
    );

    return $usuario;
}

function crearProductoParaPedidoTest(
    Usuario $vendedor,
    float $precio = 150.00,
    int $stockInicial = 10
): Producto {
    $categoria = Categoria::create([
        'nombre' => fake()->unique()->word(),
        'descripcion' => 'CategorÃ­a para pruebas de pedidos',
        'activa' => true,
    ]);

    return app(ProductoService::class)->crear($vendedor, [
        'id_categoria' => $categoria->id_categoria,
        'nombre' => 'Producto para pruebas de pedidos',
        'descripcion' => 'Producto utilizado en pruebas automatizadas',
        'precio' => $precio,
        'stock_fisico' => $stockInicial,
    ]);
}

function agregarProductoParaPedidoTest(
    Usuario $comprador,
    Producto $producto,
    int $cantidad
): ItemCarrito {
    $carrito = $comprador->carritos()->firstOrFail();

    return ItemCarrito::create([
        'id_carrito' => $carrito->id_carrito,
        'id_producto' => $producto->id_producto,
        'cantidad' => $cantidad,
    ]);
}

/*
|--------------------------------------------------------------------------
| GeneraciÃ³n de pedidos
|--------------------------------------------------------------------------
*/

test('un comprador puede generar un pedido con un vendedor', function () {
    $comprador = crearCompradorParaPedidoTest();
    $vendedor = crearVendedorParaPedidoTest();

    $producto = crearProductoParaPedidoTest(
        $vendedor,
        150.00,
        10
    );

    agregarProductoParaPedidoTest(
        $comprador,
        $producto,
        2
    );

    $pedido = app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    );

    expect($pedido)
        ->toBeInstanceOf(Pedido::class)
        ->and($pedido->estado_general)->toBe('pendiente')
        ->and($pedido->total_referencia)->toBe('300.00')
        ->and($pedido->pedidosVendedor)->toHaveCount(1);

    $solicitud = $pedido->pedidosVendedor->first();

    expect($solicitud->estado)->toBe('pendiente')
        ->and($solicitud->subtotal_referencia)->toBe('300.00')
        ->and($solicitud->detalles)->toHaveCount(1)
        ->and($solicitud->detalles->first()->cantidad)->toBe(2);
});

test('un comprador puede generar un pedido con varios productos del mismo vendedor', function () {
    $comprador = crearCompradorParaPedidoTest();
    $vendedor = crearVendedorParaPedidoTest();

    $productoUno = crearProductoParaPedidoTest(
        $vendedor,
        100.00,
        10
    );

    $productoDos = crearProductoParaPedidoTest(
        $vendedor,
        50.00,
        10
    );

    agregarProductoParaPedidoTest(
        $comprador,
        $productoUno,
        2
    );

    agregarProductoParaPedidoTest(
        $comprador,
        $productoDos,
        1
    );

    $pedido = app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    );

    expect($pedido->total_referencia)->toBe('250.00')
        ->and($pedido->pedidosVendedor)->toHaveCount(1)
        ->and($pedido->pedidosVendedor->first()->detalles)->toHaveCount(2);
});

test('un comprador puede generar un pedido general con varios vendedores', function () {
    $comprador = crearCompradorParaPedidoTest();

    $vendedorUno = crearVendedorParaPedidoTest();
    $vendedorDos = crearVendedorParaPedidoTest();

    $productoUno = crearProductoParaPedidoTest(
        $vendedorUno,
        100.00,
        10
    );

    $productoDos = crearProductoParaPedidoTest(
        $vendedorUno,
        50.00,
        10
    );

    $productoTres = crearProductoParaPedidoTest(
        $vendedorDos,
        25.50,
        10
    );

    agregarProductoParaPedidoTest(
        $comprador,
        $productoUno,
        2
    );

    agregarProductoParaPedidoTest(
        $comprador,
        $productoDos,
        1
    );

    agregarProductoParaPedidoTest(
        $comprador,
        $productoTres,
        2
    );

    $pedido = app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    );

    $solicitudes = $pedido->pedidosVendedor;

    expect($pedido->total_referencia)->toBe('301.00')
        ->and($pedido->estado_general)->toBe('pendiente')
        ->and($solicitudes)->toHaveCount(2);

    $subtotales = $solicitudes
        ->pluck('subtotal_referencia')
        ->sort()
        ->values()
        ->all();

    expect($subtotales)->toBe([
        '51.00',
        '250.00',
    ]);

    foreach ($solicitudes as $solicitud) {
        expect($solicitud->estado)->toBe('pendiente');
    }
});

/*
|--------------------------------------------------------------------------
| Reserva de inventario
|--------------------------------------------------------------------------
*/

test('generar un pedido aumenta el stock reservado sin reducir el fÃ­sico', function () {
    $comprador = crearCompradorParaPedidoTest();
    $vendedor = crearVendedorParaPedidoTest();

    $producto = crearProductoParaPedidoTest(
        $vendedor,
        150.00,
        10
    );

    agregarProductoParaPedidoTest(
        $comprador,
        $producto,
        4
    );

    app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    );

    $inventario = $producto->inventario()->firstOrFail();

    expect($inventario->stock_fisico)->toBe(10)
        ->and($inventario->stock_reservado)->toBe(4)
        ->and($inventario->stock_disponible)->toBe(6);
});

test('la generaciÃ³n de pedidos considera las reservas anteriores', function () {
    $comprador = crearCompradorParaPedidoTest();
    $vendedor = crearVendedorParaPedidoTest();

    $producto = crearProductoParaPedidoTest(
        $vendedor,
        100.00,
        10
    );

    $producto->inventario->update([
        'stock_reservado' => 8,
    ]);

    agregarProductoParaPedidoTest(
        $comprador,
        $producto,
        3
    );

    expect(fn () => app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    ))->toThrow(ValidationException::class);

    $inventario = $producto->inventario()->firstOrFail();

    expect($inventario->stock_fisico)->toBe(10)
        ->and($inventario->stock_reservado)->toBe(8)
        ->and(Pedido::count())->toBe(0);
});

/*
|--------------------------------------------------------------------------
| Datos histÃ³ricos del pedido
|--------------------------------------------------------------------------
*/

test('el pedido conserva el nombre y precio originales del producto', function () {
    $comprador = crearCompradorParaPedidoTest();
    $vendedor = crearVendedorParaPedidoTest();

    $producto = crearProductoParaPedidoTest(
        $vendedor,
        19.90,
        10
    );

    $nombreOriginal = $producto->nombre;

    agregarProductoParaPedidoTest(
        $comprador,
        $producto,
        2
    );

    $pedido = app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    );

    $detalle = $pedido->pedidosVendedor
        ->first()
        ->detalles
        ->first();

    $producto->update([
        'nombre' => 'Producto modificado posteriormente',
        'precio' => 99.90,
    ]);

    $detalle->refresh();

    expect($detalle->nombre_producto)->toBe($nombreOriginal)
        ->and($detalle->precio_unitario_referencia)->toBe('19.90')
        ->and($detalle->cantidad)->toBe(2)
        ->and($pedido->total_referencia)->toBe('39.80');
});

/*
|--------------------------------------------------------------------------
| ConservaciÃ³n y vaciado del carrito
|--------------------------------------------------------------------------
*/

test('generar un pedido vacÃ­a los artÃ­culos pero conserva el carrito', function () {
    $comprador = crearCompradorParaPedidoTest();
    $vendedor = crearVendedorParaPedidoTest();

    $producto = crearProductoParaPedidoTest(
        $vendedor,
        100.00,
        10
    );

    agregarProductoParaPedidoTest(
        $comprador,
        $producto,
        2
    );

    $carritoOriginal = $comprador->carritos()->firstOrFail();

    app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    );

    $carrito = $comprador->carritos()->firstOrFail();

    expect($carrito->id_carrito)->toBe($carritoOriginal->id_carrito)
        ->and($carrito->estado)->toBe('activo')
        ->and($carrito->items()->count())->toBe(0)
        ->and($comprador->carritos()->count())->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Validaciones del carrito y productos
|--------------------------------------------------------------------------
*/

test('no se puede generar un pedido con el carrito vacÃ­o', function () {
    $comprador = crearCompradorParaPedidoTest();

    expect(fn () => app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    ))->toThrow(ValidationException::class);

    expect(Pedido::count())->toBe(0);
});

test('no se puede generar un pedido con un producto inactivo', function () {
    $comprador = crearCompradorParaPedidoTest();
    $vendedor = crearVendedorParaPedidoTest();

    $producto = crearProductoParaPedidoTest($vendedor);

    agregarProductoParaPedidoTest(
        $comprador,
        $producto,
        1
    );

    $producto->update([
        'activo' => false,
    ]);

    expect(fn () => app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    ))->toThrow(ValidationException::class);

    expect(Pedido::count())->toBe(0)
        ->and($producto->inventario()->firstOrFail()->stock_reservado)->toBe(0)
        ->and($comprador->carritos()->first()->items()->count())->toBe(1);
});

test('no se puede generar un pedido con stock fÃ­sico insuficiente', function () {
    $comprador = crearCompradorParaPedidoTest();
    $vendedor = crearVendedorParaPedidoTest();

    $producto = crearProductoParaPedidoTest(
        $vendedor,
        100.00,
        5
    );

    agregarProductoParaPedidoTest(
        $comprador,
        $producto,
        6
    );

    expect(fn () => app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    ))->toThrow(ValidationException::class);

    expect(Pedido::count())->toBe(0)
        ->and($producto->inventario()->firstOrFail()->stock_reservado)->toBe(0);
});

/*
|--------------------------------------------------------------------------
| Validaciones de comprador
|--------------------------------------------------------------------------
*/

test('una cuenta inactiva no puede generar pedidos', function () {
    $comprador = crearCompradorParaPedidoTest();

    $comprador->activo = false;
    $comprador->save();

    expect(fn () => app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    ))->toThrow(AuthorizationException::class);

    expect(Pedido::count())->toBe(0);
});

test('un usuario sin rol comprador no puede generar pedidos', function () {
    $usuario = Usuario::factory()->create();

    Carrito::create([
        'id_usuario' => $usuario->id_usuario,
        'estado' => 'activo',
    ]);

    expect(fn () => app(PedidoService::class)->generarDesdeCarrito(
        $usuario
    ))->toThrow(AuthorizationException::class);

    expect(Pedido::count())->toBe(0);
});

test('un usuario sin carrito no puede generar pedidos', function () {
    $comprador = Usuario::factory()->create();

    app(UsuarioService::class)->asignarRol(
        $comprador,
        'comprador'
    );

    expect(fn () => app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    ))->toThrow(ModelNotFoundException::class);

    expect(Pedido::count())->toBe(0);
});

/*
|--------------------------------------------------------------------------
| Validaciones de vendedores
|--------------------------------------------------------------------------
*/

test('no se puede generar un pedido si la cuenta del vendedor estÃ¡ inactiva', function () {
    $comprador = crearCompradorParaPedidoTest();
    $vendedor = crearVendedorParaPedidoTest();

    $producto = crearProductoParaPedidoTest($vendedor);

    agregarProductoParaPedidoTest(
        $comprador,
        $producto,
        1
    );

    $vendedor->activo = false;
    $vendedor->save();

    expect(fn () => app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    ))->toThrow(ValidationException::class);

    expect(Pedido::count())->toBe(0);
});

test('no se puede generar un pedido si el perfil del vendedor estÃ¡ inactivo', function () {
    $comprador = crearCompradorParaPedidoTest();
    $vendedor = crearVendedorParaPedidoTest();

    $producto = crearProductoParaPedidoTest($vendedor);

    agregarProductoParaPedidoTest(
        $comprador,
        $producto,
        1
    );

    app(UsuarioService::class)->desactivarPerfilVendedor(
        $vendedor
    );

    expect(fn () => app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    ))->toThrow(ValidationException::class);

    expect(Pedido::count())->toBe(0);
});

test('al generar un pedido se notifica al comprador y a cada vendedor', function () {
    $comprador = crearCompradorParaPedidoTest();

    $vendedorUno = crearVendedorParaPedidoTest();
    $vendedorDos = crearVendedorParaPedidoTest();

    $productoUno = crearProductoParaPedidoTest($vendedorUno);
    $productoDos = crearProductoParaPedidoTest($vendedorDos);

    agregarProductoParaPedidoTest($comprador, $productoUno, 1);
    agregarProductoParaPedidoTest($comprador, $productoDos, 2);

    $pedido = app(PedidoService::class)->generarDesdeCarrito($comprador);

    expect(
        $comprador->notificaciones()
            ->where('tipo', 'pedido_generado')
            ->count()
    )->toBe(1);

    $solicitudes = $pedido->pedidosVendedor;

    expect($solicitudes)->toHaveCount(2);

    foreach ($solicitudes as $solicitud) {
        $usuarioVendedor = $solicitud->vendedor->usuario;

        $notificacion = $usuarioVendedor->notificaciones()
            ->where('tipo', 'nueva_solicitud_pedido')
            ->first();

        expect($notificacion)->not->toBeNull()
            ->and($notificacion->id_pedido_vendedor)
            ->toBe($solicitud->id_pedido_vendedor);
    }
});
=== FILE: .\tests\Feature\Services\ProductoServiceTest.php ===
<?php

use App\Models\Categoria;
use App\Models\Carrito;
use App\Models\DetallePedido;
use App\Models\ItemCarrito;
use App\Models\Producto;
use App\Models\Usuario;
use App\Services\ProductoService;
use App\Services\UsuarioService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;

uses(DatabaseTransactions::class);

function crearVendedorParaPrueba(): Usuario
{
    $usuario = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $usuario,
        'Tienda de prueba'
    );

    return $usuario;
}

function crearCategoriaParaPrueba(bool $activa = true): Categoria
{
    return Categoria::create([
        'nombre' => fake()->unique()->word(),
        'descripcion' => 'Categoria de prueba',
        'activa' => $activa,
    ]);
}

function datosProductoParaPrueba(Categoria $categoria): array
{
    return [
        'id_categoria' => $categoria->id_categoria,
        'nombre' => 'Producto de prueba',
        'descripcion' => 'Descripcion del producto de prueba',
        'precio' => 150.00,
        'stock_fisico' => 10,
    ];
}

test('un vendedor puede crear un producto con su inventario inicial', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $producto = app(ProductoService::class)->crear(
        $usuario,
        datosProductoParaPrueba($categoria)
    );

    expect($producto)->toBeInstanceOf(Producto::class)
        ->and($producto->id_categoria)->toBe($categoria->id_categoria)
        ->and($producto->vendedor->id_usuario)->toBe($usuario->id_usuario)
        ->and($producto->activo)->toBeTrue()
        ->and($producto->inventario->stock_fisico)->toBe(10)
        ->and($producto->inventario->stock_reservado)->toBe(0);
});

test('un producto puede crearse sin imagenes ni video', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $producto = app(ProductoService::class)->crear(
        $usuario,
        datosProductoParaPrueba($categoria)
    );

    expect($producto->imagen_principal)->toBeNull()
        ->and($producto->imagen_2)->toBeNull()
        ->and($producto->video)->toBeNull();
});

test('no se puede publicar en una categoria inactiva', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba(false);

    expect(fn () => app(ProductoService::class)->crear(
        $usuario,
        datosProductoParaPrueba($categoria)
    ))->toThrow(ValidationException::class);
});

test('no se puede crear un producto con precio igual a cero', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $datos = datosProductoParaPrueba($categoria);
    $datos['precio'] = 0;

    expect(fn () => app(ProductoService::class)->crear(
        $usuario,
        $datos
    ))->toThrow(ValidationException::class);
});

test('no se puede crear un producto con stock negativo', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $datos = datosProductoParaPrueba($categoria);
    $datos['stock_fisico'] = -1;

    expect(fn () => app(ProductoService::class)->crear(
        $usuario,
        $datos
    ))->toThrow(ValidationException::class);
});

test('un vendedor puede consultar sus productos', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    app(ProductoService::class)->crear(
        $usuario,
        datosProductoParaPrueba($categoria)
    );

    $productos = app(ProductoService::class)
        ->listarDeVendedor($usuario);

    expect($productos)->toHaveCount(1);
});

test('un vendedor no puede consultar el producto de otro vendedor', function () {
    $propietario = crearVendedorParaPrueba();
    $otroVendedor = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $producto = app(ProductoService::class)->crear(
        $propietario,
        datosProductoParaPrueba($categoria)
    );

    expect(fn () => app(ProductoService::class)->obtener(
        $otroVendedor,
        $producto->id_producto
    ))->toThrow(ModelNotFoundException::class);
});

test('un vendedor puede actualizar su producto sin modificar el inventario', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $producto = app(ProductoService::class)->crear(
        $usuario,
        datosProductoParaPrueba($categoria)
    );

    $producto->inventario->update([
        'stock_fisico' => 20,
        'stock_reservado' => 5,
    ]);

    $datos = datosProductoParaPrueba($categoria);
    unset($datos['stock_fisico']);
    $datos['nombre'] = 'Producto actualizado';
    $datos['precio'] = 200;

    $actualizado = app(ProductoService::class)->actualizar(
        $usuario,
        $producto->id_producto,
        $datos
    );

    expect($actualizado->nombre)->toBe('Producto actualizado')
        ->and($actualizado->precio)->toBe('200.00')
        ->and($actualizado->inventario->stock_fisico)->toBe(20)
        ->and($actualizado->inventario->stock_reservado)->toBe(5);
});

test('la actualizacion ignora campos protegidos', function () {
    $usuario = crearVendedorParaPrueba();
    $otroUsuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $producto = app(ProductoService::class)->crear(
        $usuario,
        datosProductoParaPrueba($categoria)
    );

    $datos = datosProductoParaPrueba($categoria);
    unset($datos['stock_fisico']);

    $datos['id_vendedor'] = $otroUsuario->vendedor->id_vendedor;
    $datos['activo'] = false;
    $datos['stock_reservado'] = 999;

    $actualizado = app(ProductoService::class)->actualizar(
        $usuario,
        $producto->id_producto,
        $datos
    );

    expect($actualizado->id_vendedor)->toBe($producto->id_vendedor)
        ->and($actualizado->activo)->toBeTrue()
        ->and($actualizado->inventario->stock_reservado)->toBe(0);
});

test('un vendedor puede desactivar su producto', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $producto = app(ProductoService::class)->crear(
        $usuario,
        datosProductoParaPrueba($categoria)
    );

    $desactivado = app(ProductoService::class)->desactivar(
        $usuario,
        $producto->id_producto
    );

    expect($desactivado->activo)->toBeFalse()
        ->and(Producto::whereKey($producto->id_producto)->exists())
        ->toBeTrue();
});

test('un vendedor puede reactivar su producto', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $producto = app(ProductoService::class)->crear(
        $usuario,
        datosProductoParaPrueba($categoria)
    );

    app(ProductoService::class)->desactivar(
        $usuario,
        $producto->id_producto
    );

    $reactivado = app(ProductoService::class)->reactivar(
        $usuario,
        $producto->id_producto
    );

    expect($reactivado->activo)->toBeTrue();
});

test('no se puede reactivar un producto cuya categoria esta inactiva', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $producto = app(ProductoService::class)->crear(
        $usuario,
        datosProductoParaPrueba($categoria)
    );

    app(ProductoService::class)->desactivar(
        $usuario,
        $producto->id_producto
    );

    $categoria->update(['activa' => false]);

    expect(fn () => app(ProductoService::class)->reactivar(
        $usuario,
        $producto->id_producto
    ))->toThrow(ValidationException::class);
});

test('no se puede eliminar un producto que tiene solicitudes asociadas', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $producto = app(ProductoService::class)->crear(
        $usuario,
        datosProductoParaPrueba($categoria)
    );

    $producto->detallesPedido()->create([
        'id_pedido_vendedor' => 999999,
        'nombre_producto' => $producto->nombre,
        'cantidad' => 1,
        'precio_unitario_referencia' => $producto->precio,
    ]);
})->throws(\Illuminate\Database\QueryException::class);

test('un vendedor puede eliminar un producto sin referencias', function () {
    $usuario = crearVendedorParaPrueba();
    $categoria = crearCategoriaParaPrueba();

    $producto = app(ProductoService::class)->crear(
        $usuario,
        datosProductoParaPrueba($categoria)
    );

    app(ProductoService::class)->eliminar(
        $usuario,
        $producto->id_producto
    );

    expect(Producto::whereKey($producto->id_producto)->exists())
        ->toBeFalse();
});

=== FILE: .\tests\Feature\Services\ReactivacionPublicacionServiceTest.php ===
<?php

use App\Models\Categoria;
use App\Models\Usuario;
use App\Services\NotificacionService;
use App\Services\ProductoService;
use App\Services\ReactivacionPublicacionService;
use App\Services\UsuarioService;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

test('reactiva una publicaciÃ³n vencida y notifica al vendedor una sola vez', function () {
    $vendedor = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $vendedor,
        'Tienda de reactivaciÃ³n'
    );

    $categoria = Categoria::create([
        'nombre' => fake()->unique()->word(),
        'descripcion' => 'CategorÃ­a para pruebas de reactivaciÃ³n',
        'activa' => true,
    ]);

    $producto = app(ProductoService::class)->crear($vendedor, [
        'id_categoria' => $categoria->id_categoria,
        'nombre' => 'Producto pausado de prueba',
        'descripcion' => 'Producto para probar la reactivaciÃ³n automÃ¡tica',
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
=== FILE: .\tests\Feature\Services\RespuestaVendedorServiceTest.php ===
<?php

use App\Models\Carrito;
use App\Models\Categoria;
use App\Models\HistorialRespuestaProducto;
use App\Models\Inventario;
use App\Models\ItemCarrito;
use App\Models\Notificacion;
use App\Models\Pedido;
use App\Models\Producto;
use App\Models\Usuario;
use App\Services\PedidoService;
use App\Services\ProductoService;
use App\Services\RespuestaVendedorService;
use App\Services\UsuarioService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Validation\ValidationException;

uses(DatabaseTransactions::class);

function crearCompradorRespuestaTest(): Usuario
{
    $usuario = Usuario::factory()->create();

    app(UsuarioService::class)->asignarRol($usuario, 'comprador');

    Carrito::create([
        'id_usuario' => $usuario->id_usuario,
        'estado' => 'activo',
    ]);

    return $usuario;
}

function crearVendedorRespuestaTest(): Usuario
{
    $usuario = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $usuario,
        'Tienda de respuestas de prueba'
    );

    return $usuario;
}

function crearPedidoRespuestaTest(
    ?Usuario $comprador = null,
    ?Usuario $vendedor = null,
    int $cantidad = 2
): array {
    $comprador ??= crearCompradorRespuestaTest();
    $vendedor ??= crearVendedorRespuestaTest();

    $categoria = Categoria::create([
        'nombre' => fake()->unique()->word(),
        'descripcion' => 'CategorÃ­a de prueba',
        'activa' => true,
    ]);

    $producto = app(ProductoService::class)->crear($vendedor, [
        'id_categoria' => $categoria->id_categoria,
        'nombre' => 'Producto de prueba',
        'descripcion' => 'Producto para probar respuestas',
        'precio' => 100,
        'stock_fisico' => 10,
    ]);

    $carrito = $comprador->carritos()->firstOrFail();

    ItemCarrito::create([
        'id_carrito' => $carrito->id_carrito,
        'id_producto' => $producto->id_producto,
        'cantidad' => $cantidad,
    ]);

    $pedido = app(PedidoService::class)->generarDesdeCarrito(
        $comprador
    );

    $solicitud = $pedido->pedidosVendedor->first();
    $detalle = $solicitud->detalles->first();

    return compact(
        'comprador',
        'vendedor',
        'producto',
        'pedido',
        'solicitud',
        'detalle'
    );
}

test('el vendedor puede aceptar un producto y se descuenta el inventario', function () {
    $datos = crearPedidoRespuestaTest();

    $resultado = app(RespuestaVendedorService::class)
        ->responderProducto($datos['vendedor'], $datos['detalle']->id_detalle_pedido, [
            'estado_respuesta' => 'aceptado',
            'disponibilidad_producto' => true,
        ]);

    $inventario = Inventario::where(
        'id_producto',
        $datos['producto']->id_producto
    )->firstOrFail();

    expect($resultado->estado_respuesta)->toBe('aceptado')
        ->and($inventario->stock_fisico)->toBe(8)
        ->and($inventario->stock_reservado)->toBe(0)
        ->and($datos['solicitud']->fresh()->estado)->toBe('aceptado')
        ->and(Notificacion::where('id_usuario', $datos['comprador']->id_usuario)->where('tipo', 'producto_aceptado')->count())->toBe(1)
        ->and(HistorialRespuestaProducto::count())->toBe(1);
});

test('el vendedor puede rechazar un producto y liberar solamente la reserva', function () {
    $datos = crearPedidoRespuestaTest();

    app(RespuestaVendedorService::class)
        ->responderProducto($datos['vendedor'], $datos['detalle']->id_detalle_pedido, [
            'estado_respuesta' => 'rechazado',
            'disponibilidad_producto' => true,
            'motivo_respuesta' => 'El vendedor decidiÃ³ no realizar la venta.',
        ]);

    $inventario = Inventario::where(
        'id_producto',
        $datos['producto']->id_producto
    )->firstOrFail();

    expect($inventario->stock_fisico)->toBe(10)
        ->and($inventario->stock_reservado)->toBe(0)
        ->and($datos['solicitud']->fresh()->estado)->toBe('rechazado')
        ->and(Notificacion::where('id_usuario', $datos['comprador']->id_usuario)->exists())->toBeTrue();
});

test('un producto no disponible puede dar de baja su publicaciÃ³n', function () {
    $datos = crearPedidoRespuestaTest();

    app(RespuestaVendedorService::class)
        ->responderProducto($datos['vendedor'], $datos['detalle']->id_detalle_pedido, [
            'estado_respuesta' => 'rechazado',
            'disponibilidad_producto' => false,
            'motivo_respuesta' => 'El producto ya fue vendido por fuera.',
            'accion_publicacion' => 'retirar',
        ]);

    expect($datos['producto']->fresh()->activo)->toBeFalse()
        ->and($datos['detalle']->fresh()->estado_respuesta)->toBe('rechazado');
});

test('un producto no disponible exige una decisiÃ³n sobre su publicaciÃ³n', function () {
    $datos = crearPedidoRespuestaTest();

    expect(fn () => app(RespuestaVendedorService::class)
        ->responderProducto($datos['vendedor'], $datos['detalle']->id_detalle_pedido, [
            'estado_respuesta' => 'rechazado',
            'disponibilidad_producto' => false,
            'motivo_respuesta' => 'No tengo existencias.',
        ]))->toThrow(ValidationException::class);

    expect($datos['detalle']->fresh()->estado_respuesta)->toBe('pendiente')
        ->and(HistorialRespuestaProducto::count())->toBe(0);
});

test('mantener publicada una oferta no disponible exige justificaciÃ³n', function () {
    $datos = crearPedidoRespuestaTest();

    expect(fn () => app(RespuestaVendedorService::class)
        ->responderProducto($datos['vendedor'], $datos['detalle']->id_detalle_pedido, [
            'estado_respuesta' => 'rechazado',
            'disponibilidad_producto' => false,
            'motivo_respuesta' => 'No tengo existencias.',
            'accion_publicacion' => 'mantener',
        ]))->toThrow(ValidationException::class);

    expect($datos['detalle']->fresh()->estado_respuesta)->toBe('pendiente');
});

test('un vendedor diferente no puede responder la solicitud', function () {
    $datos = crearPedidoRespuestaTest();
    $otroVendedor = crearVendedorRespuestaTest();

    expect(fn () => app(RespuestaVendedorService::class)
        ->responderProducto($otroVendedor, $datos['detalle']->id_detalle_pedido, [
            'estado_respuesta' => 'aceptado',
            'disponibilidad_producto' => true,
        ]))->toThrow(AuthorizationException::class);

    expect($datos['detalle']->fresh()->estado_respuesta)->toBe('pendiente');
});

test('un producto no puede recibir dos respuestas', function () {
    $datos = crearPedidoRespuestaTest();

    $servicio = app(RespuestaVendedorService::class);

    $servicio->responderProducto(
        $datos['vendedor'],
        $datos['detalle']->id_detalle_pedido,
        [
            'estado_respuesta' => 'aceptado',
            'disponibilidad_producto' => true,
        ]
    );

    expect(fn () => $servicio->responderProducto(
        $datos['vendedor'],
        $datos['detalle']->id_detalle_pedido,
        [
            'estado_respuesta' => 'rechazado',
            'disponibilidad_producto' => true,
            'motivo_respuesta' => 'Otra respuesta.',
        ]
    ))->toThrow(LogicException::class);

    expect(HistorialRespuestaProducto::count())->toBe(1)
        ->and(Notificacion::where('id_usuario', $datos['comprador']->id_usuario)->where('tipo', 'producto_aceptado')->count())->toBe(1);
});

=== FILE: .\tests\Feature\Services\UsuarioServiceTest.php ===

<?php

use App\Models\Rol;
use App\Models\Usuario;
use App\Services\UsuarioService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

beforeEach(function () {
    Rol::firstOrCreate(
        ['nombre' => 'comprador'],
        ['descripcion' => 'Usuario que puede realizar compras.']
    );

    Rol::firstOrCreate(
        ['nombre' => 'vendedor'],
        ['descripcion' => 'Usuario que puede vender productos.']
    );
});

test('un comprador puede convertirse en vendedor conservando ambos roles', function () {
    $usuario = Usuario::factory()->create();

    $vendedor = app(UsuarioService::class)->convertirEnVendedor(
        $usuario,
        'Tienda de prueba'
    );

    expect($vendedor->estado)->toBe('activo')
        ->and($usuario->fresh()->roles->pluck('nombre')->all())
        ->toContain('comprador', 'vendedor');
});

test('un vendedor puede desactivar su perfil sin perder sus roles', function () {
    $usuario = Usuario::factory()->create();

    $servicio = app(UsuarioService::class);

    $servicio->convertirEnVendedor($usuario, 'Tienda de prueba');
    $vendedor = $servicio->desactivarPerfilVendedor($usuario);

    expect($vendedor->estado)->toBe('inactivo')
        ->and($usuario->fresh()->roles->pluck('nombre')->all())
        ->toContain('comprador', 'vendedor');
});

test('un vendedor puede reactivar su perfil comercial', function () {
    $usuario = Usuario::factory()->create();

    $servicio = app(UsuarioService::class);

    $servicio->convertirEnVendedor($usuario, 'Tienda de prueba');
    $servicio->desactivarPerfilVendedor($usuario);

    $vendedor = $servicio->reactivarPerfilVendedor($usuario);

    expect($vendedor->estado)->toBe('activo')
        ->and($usuario->fresh()->roles->pluck('nombre')->all())
        ->toContain('comprador', 'vendedor');
});

test('una cuenta inactiva no puede convertirse en vendedor', function () {
    $usuario = Usuario::factory()->create([
        'activo' => false,
    ]);

    expect(fn () => app(UsuarioService::class)
        ->convertirEnVendedor($usuario, 'Tienda de prueba'))
        ->toThrow(AuthorizationException::class);
});

test('una cuenta inactiva no puede reactivar su perfil comercial', function () {
    $usuario = Usuario::factory()->create();

    $servicio = app(UsuarioService::class);

    $servicio->convertirEnVendedor($usuario, 'Tienda de prueba');
    $servicio->desactivarPerfilVendedor($usuario);

    $usuario->activo = false;
    $usuario->save();

    expect(fn () => $servicio->reactivarPerfilVendedor($usuario))
        ->toThrow(AuthorizationException::class);
});

test('una cuenta puede suspenderse temporalmente', function () {
    $usuario = Usuario::factory()->create();

    $servicio = app(UsuarioService::class);

    $servicio->suspenderCuenta($usuario);

    expect($usuario->fresh()->activo)->toBeFalse();
});

test('una cuenta suspendida puede reactivarse', function () {
    $usuario = Usuario::factory()->create();

    $servicio = app(UsuarioService::class);

    $servicio->suspenderCuenta($usuario);
    $servicio->reactivarCuenta($usuario);

    expect($usuario->fresh()->activo)->toBeTrue();
});

test('una cuenta eliminada no puede reactivarse', function () {
    $usuario = Usuario::factory()->create([
        'activo' => false,
    ]);

    $usuario->forceFill([
        'eliminado_en' => now(),
    ])->save();

    expect(fn () => app(UsuarioService::class)
        ->reactivarCuenta($usuario))
        ->toThrow(AuthorizationException::class);
});

test('una cuenta sin historial puede eliminarse fÃ­sicamente', function () {
    $usuario = Usuario::factory()->create();

    $resultado = app(UsuarioService::class)
        ->eliminarCuenta($usuario);

    expect($resultado)->toBeTrue()
        ->and(Usuario::find($usuario->id_usuario))->toBeNull();
});

=== FILE: .\tests\Feature\Services\VencimientoPedidoServiceTest.php ===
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
        'descripcion' => 'CategorÃ­a para pruebas de vencimiento',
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
=== FILE: .\tests\Feature\Services\VendedorServiceTest.php ===
<?php

use App\Models\Usuario;
use App\Services\UsuarioService;
use App\Services\VendedorService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

test('un vendedor puede consultar su perfil comercial', function () {
    $usuario = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $usuario,
        'Tienda de prueba'
    );

    $perfil = app(VendedorService::class)->obtenerPerfil($usuario);

    expect($perfil->nombre_comercial)->toBe('Tienda de prueba')
        ->and($perfil->id_usuario)->toBe($usuario->id_usuario);
});

test('un vendedor puede actualizar sus datos comerciales', function () {
    $usuario = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $usuario,
        'Tienda original'
    );

    $perfil = app(VendedorService::class)->actualizarPerfil(
        $usuario,
        [
            'nombre_comercial' => 'Nueva tienda',
            'descripcion' => 'DescripciÃ³n de prueba',
            'telefono_contacto' => '9991234567',
        ]
    );

    expect($perfil->nombre_comercial)->toBe('Nueva tienda')
        ->and($perfil->descripcion)->toBe('DescripciÃ³n de prueba')
        ->and($perfil->telefono_contacto)->toBe('9991234567');
});

test('no se permite actualizar un perfil comercial inactivo', function () {
    $usuario = Usuario::factory()->create();

    $usuarioService = app(UsuarioService::class);
    $vendedorService = app(VendedorService::class);

    $usuarioService->convertirEnVendedor($usuario, 'Tienda de prueba');
    $vendedorService->desactivarPerfil($usuario);

    expect(fn () => $vendedorService->actualizarPerfil(
        $usuario,
        ['nombre_comercial' => 'Cambio no permitido']
    ))->toThrow(AuthorizationException::class);
});

test('un vendedor puede desactivar su perfil comercial', function () {
    $usuario = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $usuario,
        'Tienda de prueba'
    );

    $perfil = app(VendedorService::class)->desactivarPerfil($usuario);

    expect($perfil->estado)->toBe('inactivo')
        ->and($usuario->fresh()->roles->pluck('nombre')->all())
        ->toContain('comprador', 'vendedor');
});

test('una cuenta activa puede reactivar su perfil comercial', function () {
    $usuario = Usuario::factory()->create();

    $usuarioService = app(UsuarioService::class);
    $vendedorService = app(VendedorService::class);

    $usuarioService->convertirEnVendedor($usuario, 'Tienda de prueba');
    $vendedorService->desactivarPerfil($usuario);

    $perfil = $vendedorService->reactivarPerfil($usuario);

    expect($perfil->estado)->toBe('activo');
});

test('una cuenta inactiva no puede reactivar su perfil comercial', function () {
    $usuario = Usuario::factory()->create();

    $usuarioService = app(UsuarioService::class);
    $vendedorService = app(VendedorService::class);

    $usuarioService->convertirEnVendedor($usuario, 'Tienda de prueba');
    $vendedorService->desactivarPerfil($usuario);

    $usuario->activo = false;
    $usuario->save();

    expect(fn () => $vendedorService->reactivarPerfil($usuario))
        ->toThrow(AuthorizationException::class);
});

test('un usuario no puede consultar un perfil comercial inexistente', function () {
    $usuario = Usuario::factory()->create();

    expect(fn () => app(VendedorService::class)->obtenerPerfil($usuario))
        ->toThrow(ModelNotFoundException::class);
});


test('un usuario no puede consultar el perfil de otro vendedor', function () {
    $propietario = Usuario::factory()->create();
    $otroUsuario = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $propietario,
        'Tienda privada'
    );

    expect(fn () => app(VendedorService::class)
        ->obtenerPerfil($otroUsuario))
        ->toThrow(ModelNotFoundException::class);
});

test('la actualizaciÃ³n no permite modificar campos protegidos', function () {
    $usuario = Usuario::factory()->create();

    $perfilOriginal = app(UsuarioService::class)->convertirEnVendedor(
        $usuario,
        'Tienda original'
    );

    $otroUsuario = Usuario::factory()->create();

    $perfil = app(VendedorService::class)->actualizarPerfil(
        $usuario,
        [
            'nombre_comercial' => 'Tienda modificada',
            'id_usuario' => $otroUsuario->id_usuario,
            'estado' => 'inactivo',
        ]
    );

    expect($perfil->id_usuario)->toBe($usuario->id_usuario)
        ->and($perfil->estado)->toBe('activo')
        ->and($perfil->id_vendedor)->toBe($perfilOriginal->id_vendedor);
});

=== FILE: .\tests\Feature\Settings\ProfileUpdateTest.php ===
<?php

use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Livewire\Livewire;

uses(DatabaseTransactions::class);

test('profile page is displayed', function () {
    $this->actingAs($usuario = Usuario::factory()->create());

    $this->get(route('profile.edit'))->assertOk();
});

test('profile information can be updated', function () {
    $usuario = Usuario::factory()->create();
    $correo = fake()->unique()->safeEmail();

    $this->actingAs($usuario);

    $response = Livewire::test('pages::settings.profile')
        ->set('nombre', 'Test')
        ->set('apellidos', 'User')
        ->set('correo', $correo)
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    $usuario->refresh();

    expect($usuario->nombre)->toEqual('Test');
    expect($usuario->apellidos)->toEqual('User');
    expect($usuario->correo)->toEqual($correo);
});

test('email address can remain unchanged when updating profile', function () {
    $usuario = Usuario::factory()->create();

    $correoOriginal = $usuario->correo;

    $this->actingAs($usuario);

    $response = Livewire::test('pages::settings.profile')
        ->set('nombre', 'Nuevo')
        ->set('apellidos', 'Nombre')
        ->set('correo', $correoOriginal)
        ->call('updateProfileInformation');

    $response->assertHasNoErrors();

    expect($usuario->refresh()->correo)->toEqual($correoOriginal);
});

test('user can delete their account', function () {
    $usuario = Usuario::factory()->create();

    $this->actingAs($usuario);

    $response = Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'password')
        ->call('deleteUser');

    $response
        ->assertHasNoErrors()
        ->assertRedirect('/');

    expect($usuario->fresh())->toBeNull();
    expect(auth()->check())->toBeFalse();
});

test('correct password must be provided to delete account', function () {
    $usuario = Usuario::factory()->create();

    $this->actingAs($usuario);

    $response = Livewire::test('pages::settings.delete-user-modal')
        ->set('password', 'wrong-password')
        ->call('deleteUser');

    $response->assertHasErrors(['password']);

    expect($usuario->fresh())->not->toBeNull();
});

=== FILE: .\tests\Feature\Settings\SecurityTest.php ===
<?php

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use Laravel\Fortify\Features;
use Livewire\Livewire;

beforeEach(function () {
    $this->skipUnlessFortifyHas(Features::twoFactorAuthentication());

    Features::twoFactorAuthentication([
        'confirm' => true,
        'confirmPassword' => true,
    ]);
    Features::passkeys([
        'confirmPassword' => true,
    ]);
});

test('security settings page can be rendered', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'));

    $response->assertOk();

    $response->assertSee('Passkeys');
    $response->assertSee('No passkeys yet');
    $response->assertSee('Two-factor authentication');
    $response->assertSee('Enable 2FA');
});

test('security settings page requires password confirmation when enabled', function () {
    $user = User::factory()->create();

    $response = $this->actingAs($user)
        ->get(route('security.edit'));

    $response->assertRedirect(route('password.confirm'));
});

test('security settings page renders without two factor when feature is disabled', function () {
    config(['fortify.features' => []]);

    $user = User::factory()->create();

    $this->actingAs($user)
        ->withSession(['auth.password_confirmed_at' => time()])
        ->get(route('security.edit'))
        ->assertOk()
        ->assertSee('Update password')
        ->assertDontSee('Manage your passkeys for passwordless sign-in')
        ->assertDontSee('Add a passkey to sign in without a password')
        ->assertDontSee('Two-factor authentication');
});

test('two factor authentication disabled when confirmation abandoned between requests', function () {
    $user = User::factory()->create();

    $user->forceFill([
        'two_factor_secret' => encrypt('test-secret'),
        'two_factor_recovery_codes' => encrypt(json_encode(['code1', 'code2'])),
        'two_factor_confirmed_at' => null,
    ])->save();

    $this->actingAs($user);

    $component = Livewire::test('pages::settings.security');

    $component->assertSet('twoFactorEnabled', false);

    $this->assertDatabaseHas('users', [
        'id' => $user->id,
        'two_factor_secret' => null,
        'two_factor_recovery_codes' => null,
    ]);
});

test('password can be updated', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.security')
        ->set('current_password', 'password')
        ->set('password', 'new-password')
        ->set('password_confirmation', 'new-password')
        ->call('updatePassword');

    $response->assertHasNoErrors();

    expect(Hash::check('new-password', $user->refresh()->password))->toBeTrue();
});

test('correct password must be provided to update password', function () {
    $user = User::factory()->create([
        'password' => Hash::make('password'),
    ]);

    $this->actingAs($user);

    $response = Livewire::test('pages::settings.security')
        ->set('current_password', 'wrong-password')
        ->set('password', 'new-password')
        ->set('password_confirmation', 'new-password')
        ->call('updatePassword');

    $response->assertHasErrors(['current_password']);
});

=== FILE: .\tests\Feature\Settings\SeguridadCuentaTest.php ===
<?php

use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(DatabaseTransactions::class);

test('un usuario puede actualizar su contraseÃ±a', function () {
    $usuario = Usuario::factory()->create([
        'contrasena' => 'password',
    ]);

    $this->actingAs($usuario);

    $respuesta = Livewire::test('pages::settings.security')
        ->set('current_password', 'password')
        ->set('password', 'nueva-contrasena')
        ->set('password_confirmation', 'nueva-contrasena')
        ->call('updatePassword');

    $respuesta->assertHasNoErrors();

    expect(
        Hash::check(
            'nueva-contrasena',
            $usuario->fresh()->contrasena
        )
    )->toBeTrue();
});

test('no se puede cambiar la contraseÃ±a con una contraseÃ±a actual incorrecta', function () {
    $usuario = Usuario::factory()->create([
        'contrasena' => 'password',
    ]);

    $this->actingAs($usuario);

    $respuesta = Livewire::test('pages::settings.security')
        ->set('current_password', 'incorrecta')
        ->set('password', 'nueva-contrasena')
        ->set('password_confirmation', 'nueva-contrasena')
        ->call('updatePassword');

    $respuesta->assertHasErrors(['current_password']);

    expect(
        Hash::check('password', $usuario->fresh()->contrasena)
    )->toBeTrue();
});

=== FILE: .\tests\Pest.php ===
<?php

use Tests\TestCase;
/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind different classes or traits.
|
*/

pest()->extend(TestCase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

function something()
{
    // ..
}

=== FILE: .\tests\TestCase.php ===
<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Laravel\Fortify\Features;

abstract class TestCase extends BaseTestCase
{
    protected function skipUnlessFortifyHas(string $feature, ?string $message = null): void
    {
        if (! Features::enabled($feature)) {
            $this->markTestSkipped($message ?? "Fortify feature [{$feature}] is not enabled.");
        }
    }
}

=== FILE: .\tests\Unit\ExampleTest.php ===
<?php

test('that true is true', function () {
    expect(true)->toBeTrue();
});


```

## ARCHIVO: REPORTE TÉCNICO — ETAPA 3.md
```php
# REPORTE TÃ‰CNICO â€” ETAPA 3

## AuditorÃ­a de relaciones Eloquent

**Proyecto:** TecnoMercado  
**Directorio:** `C:\Proyectos\TecnoMercadoLaravel`  
**Framework:** Laravel 13.39.0  
**ORM:** Eloquent  
**Base de datos:** MySQL â€” `tecnomercado_laravel`  
**Etapa:** 3 â€” AuditorÃ­a de relaciones Eloquent  
**Estado:** CERRADA

---

## 1. Objetivo

Revisar las relaciones definidas en los modelos Eloquent de TecnoMercado para comprobar que correspondan con la estructura real de la base de datos, que utilicen correctamente las claves primarias y forÃ¡neas, y que permitan consultar los datos relacionados de manera coherente.

La auditorÃ­a tambiÃ©n buscÃ³ detectar inconsistencias entre los modelos, las tablas y las reglas de negocio establecidas para la plataforma.

## 2. Alcance

Se revisaron los 16 modelos del proyecto:

- Carrito
- Categoria
- DetallePedido
- Favorito
- HistorialEstadoPedido
- Inventario
- ItemCarrito
- Notificacion
- Pedido
- PedidoVendedor
- Producto
- Rol
- User
- Usuario
- UsuarioRol
- Vendedor

Se analizaron las relaciones `BelongsTo`, `HasMany`, `HasOne` y `BelongsToMany`, incluyendo sus claves, tablas intermedias y modelos personalizados para las tablas pivote.

## 3. Actividades realizadas

### 3.1 Relaciones entre usuarios, roles y vendedores

Se revisaron las relaciones:

- `Usuario::roles()` â€” `BelongsToMany`.
- `Rol::usuarios()` â€” `BelongsToMany`.
- `Usuario::vendedor()` â€” `HasOne`.
- `Vendedor::usuario()` â€” `BelongsTo`.

Se verificÃ³ el uso de la tabla intermedia `usuario_roles`, las claves personalizadas y el modelo pivote `UsuarioRol`.

**Resultado:** las relaciones y sus claves corresponden con la estructura de la base de datos.

### 3.2 Relaciones entre categorÃ­as, productos, inventarios y favoritos

Se revisaron:

- `Categoria::productos()`.
- `Producto::categoria()`.
- `Producto::vendedor()`.
- `Producto::inventario()`.
- `Inventario::producto()`.
- `Producto::usuariosQueLoMarcaronFavorito()`.
- `Usuario::productosFavoritos()`.
- `Vendedor::productos()`.

TambiÃ©n se comprobÃ³ el uso del modelo pivote `Favorito` y el campo adicional `created_at`.

**Resultado:** las relaciones corresponden con las claves forÃ¡neas y restricciones de unicidad existentes.

### 3.3 Relaciones entre carritos, artÃ­culos y productos

Se revisaron:

- `Usuario::carritos()`.
- `Carrito::usuario()`.
- `Carrito::items()`.
- `ItemCarrito::carrito()`.
- `ItemCarrito::producto()`.
- `Producto::itemsCarrito()`.

**Resultado:** las relaciones estÃ¡n correctamente definidas para consultar carritos, artÃ­culos y productos relacionados.

**ObservaciÃ³n pendiente:** la regla de negocio establece que cada comprador debe tener un Ãºnico carrito permanente. Actualmente, `carritos.id_usuario` no tiene una restricciÃ³n `UNIQUE` y `Usuario::carritos()` estÃ¡ definido como `HasMany`. SerÃ¡ necesario alinear la relaciÃ³n y la restricciÃ³n de base de datos con esa regla en una etapa posterior.

### 3.4 Relaciones entre pedidos y vendedores

Se revisaron:

- `Usuario::pedidos()`.
- `Pedido::comprador()`.
- `Pedido::pedidosVendedor()`.
- `PedidoVendedor::pedido()`.
- `PedidoVendedor::vendedor()`.
- `Vendedor::pedidosVendedor()`.

**Resultado:** las relaciones permiten representar un pedido general asociado a un comprador y sus registros independientes por vendedor.

### 3.5 Relaciones entre detalles, historial y productos

Se revisaron:

- `PedidoVendedor::detalles()`.
- `PedidoVendedor::historialEstados()`.
- `DetallePedido::pedidoVendedor()`.
- `DetallePedido::producto()`.
- `HistorialEstadoPedido::pedidoVendedor()`.
- `HistorialEstadoPedido::usuarioResponsable()`.
- `Producto::detallesPedido()`.
- `Usuario::historialesEstadosResponsable()`.

**Resultado:** las relaciones permiten consultar los detalles de cada solicitud, los productos involucrados, el historial de estados y el usuario responsable de cada registro.

### 3.6 Relaciones de notificaciones

Se revisaron:

- `Usuario::notificaciones()`.
- `Notificacion::usuario()`.
- `Notificacion::pedidoVendedor()`.
- `PedidoVendedor::notificaciones()`.

**Resultado:** las relaciones permiten vincular las notificaciones con el usuario destinatario y, cuando corresponde, con la solicitud del vendedor relacionada.

## 4. Comprobaciones tÃ©cnicas

Durante la auditorÃ­a se realizaron las siguientes comprobaciones:

1. RevisiÃ³n de los archivos fuente de los 16 modelos.
2. Inventario de los mÃ©todos de relaciÃ³n definidos.
3. VerificaciÃ³n de los tipos de relaciÃ³n Eloquent.
4. RevisiÃ³n de claves forÃ¡neas y claves personalizadas.
5. ComprobaciÃ³n de las tablas pivote `usuario_roles` y `favoritos`.
6. VerificaciÃ³n de relaciones inversas.
7. InspecciÃ³n de las 15 tablas de negocio.
8. ComprobaciÃ³n de la construcciÃ³n de objetos de relaciÃ³n.
9. RevisiÃ³n de las consultas SQL generadas por las relaciones.
10. Pruebas de carga anticipada mediante `with()` (_eager loading_).
11. VerificaciÃ³n de la configuraciÃ³n efectiva del proveedor de autenticaciÃ³n.

El inventario global identificÃ³ **36 mÃ©todos de relaciÃ³n**:

| Tipo de relaciÃ³n | Cantidad |
| ---------------- | -------: |
| BelongsTo        |       13 |
| HasMany          |       16 |
| HasOne           |        2 |
| BelongsToMany    |        5 |
| **Total**        |   **36** |

## 5. Hallazgos y observaciones

### 5.1 Relaciones coherentes

Se comprobÃ³ que las relaciones revisadas utilizan las tablas y claves correspondientes. Las relaciones inversas tambiÃ©n se encuentran definidas de forma coherente.

Los modelos pivote personalizados `UsuarioRol` y `Favorito` se utilizan en las relaciones correspondientes.

### 5.2 Inventarios

La columna `inventarios.id_producto` cuenta con restricciÃ³n de unicidad, lo cual corresponde con la relaciÃ³n `Producto::inventario()` de tipo `HasOne`.

### 5.3 Vendedores

La columna `vendedores.id_usuario` cuenta con restricciÃ³n de unicidad, lo cual corresponde con la relaciÃ³n `Usuario::vendedor()` de tipo `HasOne`.

### 5.4 Carritos

Se identificÃ³ una diferencia entre la regla de negocio y la estructura actual:

- Regla: un carrito permanente por comprador.
- Estructura actual: `carritos.id_usuario` no es Ãºnico.
- RelaciÃ³n actual: `Usuario::carritos()` utiliza `HasMany`.

Este punto queda registrado como pendiente de correcciÃ³n. No se modificÃ³ durante la auditorÃ­a.

### 5.5 Restricciones de eliminaciÃ³n

Se revisaron las reglas `CASCADE`, `RESTRICT` y `SET NULL` de las claves forÃ¡neas. En particular, las referencias de los detalles de pedido a los productos utilizan restricciones que respaldan la regla de no eliminar productos con compras asociadas.

### 5.6 AutenticaciÃ³n

Se comprobÃ³ que el proveedor Eloquent del guard `web` utiliza `App\Models\Usuario` como modelo de autenticaciÃ³n.

El modelo `User` permanece separado como modelo heredado asociado a la tabla `users` y a la infraestructura de passkeys. No se identificaron referencias a `User::class` en los modelos de negocio revisados.

## 6. Limitaciones de la auditorÃ­a

Las tablas de negocio se encontraban sin registros suficientes para realizar pruebas funcionales con informaciÃ³n real. Por ello, las comprobaciones se concentraron en la construcciÃ³n de relaciones, sus consultas SQL y la carga anticipada, sin alterar ni poblar la base de datos.

La auditorÃ­a no implementÃ³ servicios, operaciones de negocio, polÃ­ticas de autorizaciÃ³n ni cambios estructurales.

## 7. Pendientes identificados

| Pendiente                            | AcciÃ³n futura                                                              |
| ------------------------------------ | -------------------------------------------------------------------------- |
| Un carrito por comprador             | Evaluar cambio a `HasOne` y restricciÃ³n `UNIQUE` en `carritos.id_usuario`. |
| Coherencia entre reglas y relaciones | Revisar durante la implementaciÃ³n de operaciones de carrito.               |
| Datos iniciales de roles             | Revisar en la auditorÃ­a de usuarios y roles.                               |
| Seeder de usuarios                   | Revisar el uso de `App\Models\User` frente a `App\Models\Usuario`.         |

Estos pendientes no invalidan el cierre de la auditorÃ­a de relaciones, pero deberÃ¡n resolverse en las etapas correspondientes.

## 8. ConclusiÃ³n

La etapa 3 de TecnoMercado concluye satisfactoriamente. Se revisaron los 16 modelos y sus 36 mÃ©todos de relaciÃ³n, verificando su correspondencia con las tablas, claves y restricciones existentes.

Las relaciones principales entre usuarios, roles, vendedores, productos, categorÃ­as, inventarios, favoritos, carritos, pedidos, detalles, historiales y notificaciones presentan una estructura coherente.

Se documentÃ³ como principal discrepancia la relaciÃ³n de carritos, debido a que la regla de negocio establece un Ãºnico carrito permanente por comprador, mientras que la estructura actual permite mÃ¡s de uno.

**Estado final: ETAPA 3 â€” CERRADA.**

La siguiente actividad corresponde a la **etapa 4: AuditorÃ­a de reglas de negocio**, comenzando por usuarios y roles. Esta etapa se realizarÃ¡ mediante revisiÃ³n y documentaciÃ³n, sin implementar cambios hasta concluir la auditorÃ­a.

```

## ARCHIVO: REPORTE TÉCNICO — ETAPA 4.md
```php
# REPORTE TÉCNICO — ETAPA 4
## Auditoría de reglas de negocio
**Proyecto:** TecnoMercado  
**Ruta del proyecto:** C:\Proyectos\TecnoMercadoLaravel  
**Tecnologías:** Laravel 13.39.0, PHP 8.5.0, MySQL 8.4.11, Livewire 4.4.8 y Tailwind CSS 4  
**Base de datos auditada:** tecnomercado_laravel  
**Fecha:** 11 de noviembre de 2026  
**Etapa:** 4 de 12  
**Estado:** Auditoría concluida; informe técnico en elaboración.

---

# 1. Objetivo de la etapa

Realizar una auditoría de las reglas de negocio de TecnoMercado para determinar si la estructura actual de la base de datos, los modelos Eloquent, sus relaciones y el código existente representan correctamente el funcionamiento esperado de la plataforma.

La auditoría busca identificar:

- Reglas de negocio correctamente representadas.
- Funcionalidades que todavía no cuentan con implementación.
- Inconsistencias entre las reglas establecidas y la estructura actual.
- Riesgos de integridad y operación.
- Comportamientos que deberán implementarse o corregirse en las siguientes etapas.

Esta etapa tiene carácter exclusivamente de revisión. No contempla implementar funcionalidades ni modificar la base de datos.

# 2. Alcance y metodología

Se revisaron las siguientes áreas:

1. Usuarios y roles.
2. Vendedores.
3. Productos y categorías.
4. Inventarios.
5. Favoritos y carritos.
6. Pedidos y generación de solicitudes.
7. Respuestas de vendedores.
8. Notificaciones e historial.
9. Integridad global.

Para cada área se siguió esta metodología:

1. Identificar y documentar la regla de negocio.
2. Revisar su representación en las tablas y migraciones.
3. Examinar los modelos y relaciones Eloquent correspondientes.
4. Buscar operaciones y funcionalidades existentes en el código.
5. Identificar cumplimiento, cumplimiento parcial o ausencia de implementación.
6. Registrar riesgos, contradicciones y comportamientos esperados.
7. Definir los puntos que deberán atenderse durante la implementación.

# 3. Reglas generales del sistema

Las siguientes reglas constituyen la base del funcionamiento esperado de TecnoMercado:

- Una misma cuenta puede desempeñar los roles de comprador y vendedor.
- Todo usuario nuevo debe registrarse inicialmente como comprador.
- Un comprador puede convertirse en vendedor desde la configuración de su cuenta, agregando el rol de vendedor sin perder el rol de comprador.
- Cada comprador debe tener un único carrito permanente.
- El carrito puede contener productos de diferentes vendedores.
- Al solicitar una compra, el sistema debe generar un pedido general y solicitudes independientes para cada vendedor involucrado.
- Cada vendedor debe poder aceptar o rechazar su solicitud de manera independiente.
- Los precios registrados en los pedidos deben conservarse como referencias históricas.
- Las operaciones que generen pedidos, solicitudes y reservas deben ejecutarse mediante transacciones.
- TecnoMercado funciona como intermediario: no procesa pagos ni administra entregas o envíos.
- El vendedor y el comprador acuerdan directamente las condiciones de entrega.
- Un producto que tenga compras asociadas no debe poder eliminarse.

# 4. Resultados de las auditorías

## 4.1 Usuarios y roles

### Elementos revisados

- Modelo Usuario.
- Modelo Rol.
- Modelo UsuarioRol.
- Relaciones entre usuarios y roles.
- Acción de registro CreateNewUser.
- DatabaseSeeder.
- Rutas, middleware, políticas y controles de acceso.
- Configuración de autenticación.
- Interfaz de configuración del perfil.

### Hallazgos

1. El modelo Usuario tiene una relación muchos a muchos con Rol mediante la tabla usuario_roles.
2. La tabla pivote utiliza una clave primaria compuesta por id_usuario e id_rol, evitando asignaciones duplicadas del mismo rol.
3. El registro crea usuarios con el campo activo establecido en true.
4. La acción CreateNewUser no asigna automáticamente el rol comprador.
5. No se encontró una operación que permita convertir una cuenta de comprador a vendedor.
6. No se encontró una operación que agregue el rol vendedor conservando el rol comprador.
7. No se encontraron controles de acceso propios para diferenciar las operaciones de comprador, vendedor y administrador.
8. No se encontraron operaciones de activación y desactivación de cuentas.
9. La interfaz de configuración del perfil todavía no contiene la opción para convertirse en vendedor.
10. DatabaseSeeder utiliza el modelo User, mientras que la autenticación principal utiliza Usuario.
11. Los roles de negocio todavía no cuentan con registros iniciales en la base de datos.

### Matriz de cumplimiento

| Regla | Resultado |
|---|---|
| Relación usuario-roles | Conforme estructuralmente |
| Registro automático como comprador | Pendiente |
| Conversión a vendedor | Pendiente |
| Conservación de ambos roles | Parcial |
| Restricciones de administradores | Pendiente de definición |
| Activación de cuentas | Parcial |
| Desactivación de cuentas | Pendiente |
| Interfaz para administrar roles | Pendiente |

### Comportamiento esperado

Todo usuario nuevo debe registrarse como comprador. Desde la configuración de su cuenta podrá solicitar convertirse en vendedor. El sistema deberá agregar el rol vendedor y conservar el rol comprador.

Los tres administradores tendrán restricciones especiales. Sus reglas específicas deberán definirse antes de implementar los controles correspondientes.

### Conclusión

La estructura de relaciones permite representar múltiples roles por usuario, pero todavía no existe la lógica completa para asignarlos, administrarlos y restringir operaciones según el rol.

## 4.2 Vendedores

### Elementos revisados

- Modelo Vendedor.
- Migración de vendedores.
- Relación con Usuario.
- Relación con Producto.
- Relación con PedidoVendedor.
- Estados y operaciones relacionadas con perfiles comerciales.

### Hallazgos

1. La tabla vendedores tiene una clave foránea hacia usuarios.
2. El campo id_usuario tiene restricción UNIQUE, garantizando un solo perfil de vendedor por cuenta.
3. El modelo Vendedor tiene las relaciones correspondientes con Usuario, Producto y PedidoVendedor.
4. Se dispone de nombre comercial, descripción, teléfono de contacto y estado.
5. No se encontró una operación que cree perfiles de vendedor.
6. No se encontraron operaciones para editar o administrar perfiles comerciales.
7. El campo estado es VARCHAR(20), sin catálogo de valores permitidos ni comportamiento implementado.
8. No se encontraron controles que impidan publicar productos a usuarios sin rol vendedor.
9. No se encontraron controles para impedir operaciones comerciales a vendedores inactivos.

### Matriz de cumplimiento

| Regla | Resultado |
|---|---|
| Relación vendedor-usuario | Conforme |
| Un perfil por usuario | Conforme |
| Datos comerciales | Conforme estructuralmente |
| Creación del perfil | Pendiente |
| Edición del perfil | Pendiente |
| Estados del vendedor | Parcial |
| Autorización para publicar | Pendiente |
| Desactivación comercial | Pendiente |
| Protección de productos e historial | Parcial, mediante restricciones de eliminación |

### Comportamiento esperado

- Cada vendedor debe estar asociado a una cuenta existente.
- La cuenta debe conservar su rol comprador.
- Un usuario sin rol vendedor no debe poder publicar productos.
- Un vendedor inactivo no debe poder publicar ni modificar productos.
- Desactivar un perfil comercial no debe eliminar productos ni historial de operaciones.
- La eliminación de perfiles deberá considerar sus productos y solicitudes relacionadas.

### Conclusión

La estructura de la tabla y sus relaciones es adecuada para representar perfiles comerciales, pero todavía no existen las operaciones de administración ni los controles de autorización.

## 4.3 Productos y categorías

### Elementos revisados

- Modelo Categoria.
- Modelo Producto.
- Migraciones de categorías y productos.
- Relaciones con vendedores, inventarios, favoritos, carritos y pedidos.
- Campos de imágenes y video.
- Restricciones de eliminación.

### Hallazgos

1. Categoria cuenta con nombre, descripción y campo activa.
2. Producto contiene vendedor, categoría, nombre, descripción, precio y estado activo.
3. La estructura permite almacenar una imagen principal, seis imágenes adicionales y un video opcional.
4. La relación entre producto y vendedor está definida mediante id_vendedor.
5. La relación entre producto y categoría está definida mediante id_categoria.
6. Las claves foráneas de vendedor y categoría utilizan RESTRICT.
7. Los productos relacionados con detalles de pedidos no pueden eliminarse debido a la restricción RESTRICT.
8. Los productos relacionados con carritos tampoco pueden eliminarse mientras exista esa referencia.
9. Los registros de favoritos se eliminan mediante CASCADE cuando se elimina un producto.
10. No se encontraron operaciones de creación, edición, eliminación o desactivación de productos.
11. No se encontraron operaciones para administrar categorías.
12. No se encontraron controles de propiedad que garanticen que un vendedor modifique únicamente sus propios productos.

### Matriz de cumplimiento

| Regla | Resultado |
|---|---|
| Relación producto-categoría | Conforme |
| Relación producto-vendedor | Conforme |
| Hasta siete imágenes opcionales | Conforme estructuralmente |
| Un video opcional | Conforme estructuralmente |
| Creación y edición de productos | Pendiente |
| Administración de categorías | Pendiente |
| Validación de vendedor propietario | Pendiente |
| Validación de categoría activa | Pendiente |
| Protección de productos con compras | Conforme estructuralmente |
| Administración del estado activo | Pendiente |

### Comportamiento esperado

- Un vendedor solo podrá administrar sus propios productos.
- No se podrán publicar productos si el vendedor está inactivo.
- No se podrán publicar productos en categorías inactivas.
- Las imágenes y el video serán opcionales, respetando los límites establecidos.
- No se permitirá eliminar un producto que tenga compras asociadas.
- La desactivación de un producto deberá conservar sus datos e historial.
- Antes de eliminar un producto deberán atenderse las referencias existentes en carritos y favoritos.

### Conclusión

La estructura de productos y categorías permite representar los datos necesarios, pero todavía no existe la lógica de administración ni las validaciones comerciales.

## 4.4 Inventarios

### Elementos revisados

- Modelo Inventario.
- Migración de inventarios.
- Relación Producto-Inventario.
- Campos stock_fisico y stock_reservado.
- Búsqueda de operaciones de actualización, reserva y liberación de existencias.

### Hallazgos

1. Cada inventario pertenece a un producto.
2. El campo id_producto tiene restricción UNIQUE, garantizando un inventario por producto.
3. stock_fisico y stock_reservado son enteros UNSIGNED.
4. Los valores negativos están impedidos por el tipo de columna.
5. La estructura no impide que stock_reservado sea superior a stock_fisico.
6. No se encontraron operaciones para calcular existencias disponibles.
7. No se encontraron operaciones para reservar o liberar unidades.
8. No se encontraron transacciones ni bloqueos de filas para proteger operaciones concurrentes.
9. No se encontró la creación automática de inventario al registrar productos.

### Regla de disponibilidad

La cantidad disponible deberá calcularse mediante:

**Stock disponible = stock físico - stock reservado**

### Matriz de cumplimiento

| Regla | Resultado |
|---|---|
| Un inventario por producto | Conforme |
| Evitar valores negativos | Conforme estructuralmente |
| Reservas no superiores al stock físico | Pendiente |
| Cálculo de disponibilidad | Pendiente |
| Creación automática de inventario | Pendiente |
| Reserva de unidades | Pendiente |
| Liberación de reservas | Pendiente |
| Protección ante compras simultáneas | Pendiente |

### Comportamiento esperado

1. Crear inventario cuando se registre un producto.
2. Calcular existencias disponibles.
3. Validar disponibilidad antes de aceptar solicitudes de compra.
4. Reservar unidades cuando se generen las solicitudes.
5. Liberar las unidades reservadas cuando el vendedor rechace.
6. Descontar del inventario físico en el momento definido por el flujo real de entrega, sin asumir que aceptar una solicitud significa que el producto ya fue entregado.
7. Utilizar transacciones y bloqueos adecuados para evitar sobreventa.

### Conclusión

La estructura representa correctamente el inventario físico y reservado, pero todavía no existe la lógica que garantiza su consistencia durante las operaciones comerciales.

## 4.5 Favoritos y carritos

### Elementos revisados

- Modelo Favorito.
- Modelo Carrito.
- Modelo ItemCarrito.
- Migraciones y claves compuestas.
- Relaciones con Usuario y Producto.
- Búsqueda de operaciones de favoritos y carrito.

### Hallazgos

1. La tabla favoritos utiliza una clave primaria compuesta por id_usuario e id_producto.
2. Esta clave impide registrar dos veces el mismo producto como favorito para un usuario.
3. La tabla carritos tiene una clave foránea hacia usuarios.
4. La tabla carritos no tiene una restricción UNIQUE sobre id_usuario.
5. La relación actual Usuario-Carrito es HasMany.
6. La tabla items_carrito tiene una restricción UNIQUE sobre id_carrito e id_producto.
7. La cantidad es UNSIGNED, por lo que no permite negativos, pero sí permite cero.
8. No se encontraron operaciones para agregar o eliminar favoritos.
9. No se encontraron operaciones para agregar, modificar o eliminar productos del carrito.
10. No se encontraron validaciones de cantidad, disponibilidad o estado activo del producto.
11. La estructura permite que un carrito contenga productos de distintos vendedores.

### Matriz de cumplimiento

| Regla | Resultado |
|---|---|
| Evitar favoritos duplicados | Conforme |
| Agregar y eliminar favoritos | Pendiente |
| Evitar productos duplicados por carrito | Conforme |
| Cantidades positivas | Parcial |
| Validación de disponibilidad | Pendiente |
| Validación de producto activo | Pendiente |
| Carrito con múltiples vendedores | Conforme estructuralmente |
| Un carrito permanente por comprador | Pendiente |

### Comportamiento esperado

- Cada comprador tendrá un único carrito permanente.
- El carrito persistirá entre sesiones.
- Podrá contener productos de diferentes vendedores.
- Un producto no deberá aparecer duplicado dentro del mismo carrito; su cantidad deberá actualizarse.
- Las cantidades deberán ser mayores que cero.
- Se validará que los productos estén activos y tengan disponibilidad.
- Al solicitar la compra, los artículos deberán salir del carrito y pasar a las solicitudes generadas.

### Corrección identificada

La tabla carritos requiere una restricción UNIQUE sobre id_usuario para garantizar un único carrito por comprador. También deberá revisarse la relación Usuario-Carrito, que actualmente es HasMany y deberá ajustarse a HasOne.

### Conclusión

La estructura de favoritos y artículos de carrito cuenta con restricciones útiles, pero faltan las operaciones comerciales y la garantía estructural de un carrito único por comprador.

## 4.6 Pedidos y generación de solicitudes

### Elementos revisados

- Modelo Pedido.
- Modelo PedidoVendedor.
- Modelo DetallePedido.
- Migraciones correspondientes.
- Relaciones entre comprador, pedido general, vendedor y detalles.
- Búsqueda de operaciones de generación de pedidos y transacciones.

### Hallazgos

1. La tabla pedidos representa el pedido general y conserva al comprador, fecha, total de referencia y estado general.
2. La tabla pedidos_vendedor permite dividir un pedido general en solicitudes independientes.
3. La restricción UNIQUE sobre id_pedido e id_vendedor impide solicitudes duplicadas del mismo vendedor dentro del pedido.
4. La tabla detalles_pedido conserva el nombre del producto, cantidad y precio unitario de referencia.
5. Los precios históricos se representan mediante campos separados del precio actual del producto.
6. Las claves foráneas RESTRICT protegen los pedidos y sus detalles frente a eliminaciones.
7. No se encontraron operaciones que generen pedidos.
8. No se encontraron operaciones que agrupen productos por vendedor.
9. No se encontraron cálculos de subtotales o total general.
10. No se encontraron operaciones que integren el carrito con la generación de solicitudes.
11. No se encontraron transacciones para garantizar la creación completa de los registros.
12. No se encontró el vaciado del carrito después de una solicitud exitosa.

### Matriz de cumplimiento

| Regla | Resultado |
|---|---|
| Pedido general | Conforme estructuralmente |
| Solicitud por vendedor | Conforme estructuralmente |
| Detalles de productos | Conforme estructuralmente |
| Precio histórico | Conforme estructuralmente |
| Agrupación por vendedor | Pendiente |
| Cálculo de subtotales | Pendiente |
| Cálculo del total general | Pendiente |
| Validación de carrito | Pendiente |
| Transacción de generación | Pendiente |
| Vaciado del carrito | Pendiente |

### Comportamiento esperado

Al seleccionar «Solicitar compra», el sistema deberá:

1. Obtener el carrito del comprador.
2. Validar que contenga artículos.
3. Validar que los productos estén activos.
4. Comprobar las existencias disponibles.
5. Agrupar los productos por vendedor.
6. Crear un pedido general.
7. Crear una solicitud independiente por cada vendedor.
8. Crear los detalles correspondientes conservando nombre, cantidad y precio de referencia.
9. Calcular subtotales y total general.
10. Reservar las unidades correspondientes.
11. Vaciar el carrito únicamente cuando toda la operación haya concluido correctamente.

Toda la operación deberá ejecutarse dentro de una transacción.

### Conclusión

Las tablas y modelos permiten representar el flujo de pedidos, pero todavía no existe la lógica que transforma el carrito en pedidos y solicitudes independientes.

## 4.7 Respuestas de vendedores

### Elementos revisados

- Modelo PedidoVendedor.
- Modelo HistorialEstadoPedido.
- Migraciones de solicitudes e historial.
- Campo estado.
- Campo fecha_respuesta.
- Relaciones con pedido, vendedor, detalles, historial y notificaciones.
- Búsqueda global de operaciones de aceptación y rechazo.

### Hallazgos

1. Cada solicitud pertenece a un pedido general y a un vendedor.
2. Cada solicitud tiene su propio estado.
3. El campo fecha_respuesta permite registrar cuándo respondió el vendedor.
4. La tabla historial_estados_pedido permite conservar el estado, comentario, fecha del cambio y usuario responsable.
5. La relación con el usuario responsable permite NULL cuando se elimina el usuario.
6. No se encontraron operaciones para aceptar solicitudes.
7. No se encontraron operaciones para rechazar solicitudes.
8. No se encontraron validaciones para garantizar que responda el vendedor propietario.
9. No se encontraron controles para impedir respuestas repetidas o cambios de estado inválidos.
10. No se encontró la actualización automática de fecha_respuesta.
11. No se encontró la generación automática de registros de historial.
12. No se encontró la liberación de inventario reservado cuando se rechaza una solicitud.
13. No se encontraron notificaciones asociadas a las respuestas.

### Matriz de cumplimiento

| Regla | Resultado |
|---|---|
| Estado individual por vendedor | Conforme estructuralmente |
| Fecha de respuesta | Conforme estructuralmente |
| Historial de cambios | Conforme estructuralmente |
| Aceptar solicitud | Pendiente |
| Rechazar solicitud | Pendiente |
| Verificar vendedor propietario | Pendiente |
| Evitar respuestas repetidas | Pendiente |
| Registrar historial automáticamente | Pendiente |
| Liberar inventario al rechazar | Pendiente |
| Notificar al comprador | Pendiente |

### Comportamiento esperado

Cada vendedor deberá responder únicamente a sus propias solicitudes.

Las respuestas serán independientes. Por ejemplo, si un pedido contiene solicitudes para tres vendedores, uno podrá aceptar, otro rechazar y el tercero permanecer pendiente.

El estado general del pedido deberá determinarse considerando el resultado de todas las solicitudes relacionadas.

### Conclusión

La estructura permite representar las respuestas independientes de los vendedores y conservar su historial, pero no existe todavía la lógica que ejecuta dichas operaciones.

## 4.8 Notificaciones e historial

### Elementos revisados

- Modelo Notificacion.
- Modelo HistorialEstadoPedido.
- Migraciones correspondientes.
- Relaciones con Usuario y PedidoVendedor.
- Búsqueda global de generación y lectura de notificaciones.
- Búsqueda de servicios, eventos, listeners y clases de notificación.

### Hallazgos

1. Cada notificación pertenece a un usuario.
2. Una notificación puede relacionarse con una solicitud de vendedor.
3. Se dispone de los campos tipo y mensaje.
4. El campo leida inicia en false.
5. El campo fecha_lectura permite registrar cuándo se leyó.
6. Si se elimina el usuario, sus notificaciones se eliminan mediante CASCADE.
7. Si se elimina la solicitud relacionada, la notificación se conserva y su referencia queda en NULL.
8. Las relaciones Eloquent con Usuario y PedidoVendedor están definidas.
9. No se encontraron operaciones para generar notificaciones comerciales.
10. No se encontraron operaciones para marcar notificaciones como leídas.
11. No se encontraron operaciones para consultar notificaciones.
12. No se encontraron servicios, eventos, listeners ni clases propias para el sistema de notificaciones comerciales.
13. Las coincidencias de Notification::fake() corresponden a pruebas de recuperación de contraseña de Laravel, no al sistema comercial de TecnoMercado.

### Matriz de cumplimiento

| Regla | Resultado |
|---|---|
| Relación con usuario destinatario | Conforme |
| Relación con solicitud | Conforme |
| Tipo y mensaje | Conforme estructuralmente |
| Estado de lectura | Conforme estructuralmente |
| Fecha de lectura | Conforme estructuralmente |
| Generación de notificaciones | Pendiente |
| Consulta de notificaciones | Pendiente |
| Marcar como leída | Pendiente |
| Control de acceso al destinatario | Pendiente |
| Integración con pedidos y respuestas | Pendiente |

### Comportamiento esperado

- El vendedor deberá recibir una notificación cuando se genere una solicitud dirigida a él.
- El comprador deberá recibir una notificación cuando el vendedor acepte o rechace.
- Cada usuario solo podrá consultar sus propias notificaciones.
- El sistema deberá registrar la fecha en que se marque una notificación como leída.
- Los cambios de estado de las solicitudes deberán quedar registrados en el historial.
- Las notificaciones y el historial deberán integrarse con las operaciones comerciales correspondientes.

### Conclusión

La estructura de notificaciones e historial es adecuada para representar la información necesaria, pero todavía no existe la lógica de generación, consulta, lectura e integración con las operaciones comerciales.

## 4.9 Integridad global

### Elementos revisados

Se consultaron las estructuras de las siguientes tablas mediante el comando artisan db:table:

- usuarios
- usuario_roles
- vendedores
- productos
- inventarios
- carritos
- items_carrito
- pedidos
- pedidos_vendedor
- detalles_pedido
- notificaciones
- historial_estados_pedido

También se consideraron las restricciones de integridad revisadas durante las actividades anteriores.

### Restricciones que cumplen su propósito

| Tabla o relación | Restricción | Resultado |
|---|---|---|
| usuario_roles | PK compuesta id_usuario, id_rol | Evita roles duplicados |
| vendedores | UNIQUE id_usuario | Un perfil por cuenta |
| productos | FK a vendedores y categorías con RESTRICT | Protege referencias |
| inventarios | UNIQUE id_producto | Un inventario por producto |
| items_carrito | UNIQUE id_carrito, id_producto | Evita duplicados |
| pedidos_vendedor | UNIQUE id_pedido, id_vendedor | Una solicitud por vendedor y pedido |
| detalles_pedido | FK con RESTRICT | Protege el historial de compras |
| notificaciones | FK a pedidos_vendedor con SET NULL | Conserva notificaciones |
| historial_estados_pedido | FK al usuario responsable con SET NULL | Conserva el historial |

### Hallazgos globales

1. La tabla carritos no tiene UNIQUE sobre id_usuario, por lo que permite más de un carrito para un comprador.
2. items_carrito.cantidad es UNSIGNED, pero permite valores iguales a cero.
3. inventarios.stock_reservado puede superar inventarios.stock_fisico porque no existe una restricción que compare ambos campos.
4. Los estados de vendedores, pedidos y solicitudes se almacenan como VARCHAR sin catálogos ni restricciones de valores.
5. No se encontraron operaciones transaccionales para generar pedidos y solicitudes.
6. No se encontraron bloqueos de filas para proteger las operaciones concurrentes sobre inventario.
7. Las tablas de negocio se encuentran prácticamente vacías, por lo que la revisión fue principalmente estructural y no permitió validar escenarios comerciales completos con datos reales.

### Matriz global

| Aspecto | Resultado |
|---|---|
| Claves primarias | Conforme |
| Claves foráneas principales | Conforme |
| Relaciones estructurales | Conforme |
| Restricciones UNIQUE principales | Conforme, con excepción del carrito |
| Protección de historial de compras | Conforme estructuralmente |
| Carrito único por comprador | Pendiente |
| Cantidades mayores que cero | Pendiente |
| Consistencia de inventario reservado | Pendiente |
| Catálogos y validación de estados | Pendiente |
| Transacciones comerciales | Pendiente |
| Pruebas con escenarios reales | Pendiente |

### Conclusión

La estructura general de la base de datos cuenta con relaciones y restricciones importantes para preservar la integridad referencial. Sin embargo, existen reglas que todavía no están garantizadas por la base de datos ni por la lógica de aplicación.

# 5. Consolidado general de hallazgos

Los hallazgos identificados durante la auditoría se agrupan de la siguiente manera.

## 5.1 Usuarios, roles y vendedores

- Asignación automática del rol comprador al registrarse.
- Conversión de comprador a vendedor sin perder el rol comprador.
- Creación y administración del perfil comercial.
- Definición de restricciones para los tres administradores.
- Implementación de activación y desactivación de cuentas y vendedores.
- Protección de operaciones según rol y propietario.

## 5.2 Productos y categorías

- Implementar operaciones de creación, edición y eliminación.
- Validar que el vendedor sea propietario del producto.
- Validar que el vendedor esté activo.
- Validar que la categoría esté activa.
- Implementar administración de categorías.
- Proteger productos con compras asociadas.

## 5.3 Inventarios

- Crear inventario automáticamente al registrar productos.
- Calcular stock disponible.
- Impedir reservas superiores al stock disponible.
- Reservar unidades al generar solicitudes.
- Liberar reservas al rechazar solicitudes.
- Definir el momento correcto de descuento del stock físico.
- Utilizar transacciones y bloqueos para evitar sobreventa.

## 5.4 Favoritos y carritos

- Implementar operaciones de favoritos.
- Implementar operaciones del carrito.
- Garantizar un único carrito por comprador.
- Cambiar la relación Usuario-Carrito a HasOne y agregar UNIQUE a carritos.id_usuario.
- Impedir cantidades iguales a cero.
- Validar productos activos y disponibilidad.
- Mantener el carrito entre sesiones.
- Vaciar el carrito únicamente después de generar correctamente las solicitudes.

## 5.5 Pedidos y solicitudes

- Implementar la generación del pedido general.
- Agrupar productos por vendedor.
- Generar solicitudes independientes.
- Calcular subtotales y total general.
- Conservar los precios históricos.
- Crear detalles de pedido.
- Reservar inventario.
- Ejecutar todo el proceso en una transacción.

## 5.6 Respuestas de vendedores

- Implementar aceptación y rechazo.
- Verificar la propiedad de cada solicitud.
- Validar transiciones de estado.
- Registrar fecha de respuesta.
- Generar historial automáticamente.
- Liberar inventario cuando corresponda.
- Calcular el estado general del pedido.

## 5.7 Notificaciones e historial

- Generar notificaciones al crear solicitudes.
- Notificar al comprador al recibir respuestas.
- Consultar notificaciones propias.
- Marcar notificaciones como leídas.
- Registrar fechas de lectura.
- Integrar el historial con los cambios de estado.
- Restringir el acceso a notificaciones ajenas.

## 5.8 Integridad general

- Corregir la restricción de carrito único.
- Validar cantidades positivas.
- Garantizar la consistencia entre stock físico y reservado.
- Definir catálogos o validaciones para estados.
- Implementar transacciones y bloqueos donde sean necesarios.
- Agregar pruebas con escenarios de múltiples vendedores y respuestas independientes.

# 6. Decisiones y reglas que deberán conservarse durante la implementación

Las siguientes decisiones son fundamentales y no deberán modificarse accidentalmente durante las siguientes etapas:

1. TecnoMercado no procesa pagos.
2. TecnoMercado no gestiona envíos ni entregas.
3. El comprador y el vendedor acuerdan directamente la entrega.
4. Una cuenta puede tener simultáneamente los roles comprador y vendedor.
5. Todo usuario nuevo se registra como comprador.
6. La conversión a vendedor agrega el rol, no sustituye el rol comprador.
7. Cada comprador tiene un único carrito permanente.
8. El carrito puede contener productos de diferentes vendedores.
9. Cada vendedor responde de manera independiente a su solicitud.
10. Los pedidos conservan precios históricos de referencia.
11. Las operaciones de generación de solicitudes deben ser transaccionales.
12. Los productos con compras asociadas no pueden eliminarse.
13. El rechazo de una solicitud debe liberar las unidades reservadas correspondientes.
14. La aceptación de una solicitud no significa automáticamente que el producto haya sido entregado.

# 7. Limitaciones de la auditoría

La auditoría se realizó sobre el código, modelos, migraciones, relaciones y estructura actual de la base de datos.

Se identifican las siguientes limitaciones:

- Las tablas comerciales se encuentran prácticamente vacías.
- No fue posible comprobar flujos completos de compra con registros reales.
- No fue posible validar escenarios concurrentes de inventario.
- Las reglas de los tres administradores todavía requieren definición.
- La revisión de una estructura existente no demuestra que una funcionalidad esté operativa.
- Los resultados describen el estado encontrado durante esta auditoría y deberán actualizarse cuando se implementen las funcionalidades.

Por lo tanto, los resultados distinguen entre cumplimiento estructural y funcionamiento implementado.

# 8. Estado de la etapa

| Actividad | Descripción | Estado |
|---|---|---|
| 4.1 | Usuarios y roles | Cerrada |
| 4.2 | Vendedores | Cerrada |
| 4.3 | Productos y categorías | Cerrada |
| 4.4 | Inventarios | Cerrada |
| 4.5 | Favoritos y carritos | Cerrada |
| 4.6 | Pedidos y solicitudes | Cerrada |
| 4.7 | Respuestas de vendedores | Cerrada |
| 4.8 | Notificaciones e historial | Cerrada |
| 4.9 | Integridad global | Cerrada |
| 4.10 | Informe final | Documentado |

**Resultado:** las actividades de auditoría de reglas de negocio han sido completadas y documentadas.

# 9. Conclusión técnica

La auditoría de reglas de negocio permitió comprobar que TecnoMercado cuenta con una estructura de base de datos y modelos Eloquent capaz de representar los principales elementos de la plataforma: usuarios, roles, vendedores, productos, inventarios, favoritos, carritos, pedidos, solicitudes, notificaciones e historial.

También permitió identificar que una parte importante de las reglas de negocio todavía no cuenta con operaciones implementadas. Entre los puntos de mayor importancia se encuentran la asignación y administración de roles, la gestión de perfiles comerciales, las operaciones de inventario, la generación transaccional de pedidos, las respuestas independientes de vendedores y el sistema de notificaciones.

Se identificaron además ajustes estructurales pendientes, especialmente la garantía de un único carrito por comprador, la validación de cantidades positivas y la consistencia entre inventario físico y reservado.

La etapa se considera concluida desde el punto de vista de auditoría y documentación. Los hallazgos se conservarán como base para las siguientes etapas de implementación, validación, pruebas e integración.

**No se realizaron modificaciones al código fuente, migraciones, estructura de la base de datos ni registros comerciales durante esta etapa.**

---

# 10. Transición a la etapa 5

La siguiente etapa será la implementación de servicios y operaciones de negocio.

Se recomienda comenzar por los componentes fundamentales que serán utilizados por múltiples módulos:

1. Servicios de usuarios, roles y perfiles de vendedor.
2. Servicios de productos y categorías.
3. Servicios de inventario y reservaciones.
4. Servicios de favoritos y carrito.
5. Servicio transaccional para generar pedidos y solicitudes.
6. Servicio para aceptar y rechazar solicitudes.
7. Integración de notificaciones e historial.

Cada implementación deberá acompañarse de validaciones y pruebas, respetando las reglas documentadas en este informe.

**Fin del reporte técnico — Etapa 4.**

```

## ARCHIVO: REPORTE_AVANCE_AUTENTICACION_06_11_2026.md
```php
# Reporte de avance â€“ TecnoMercado

**Fecha:** 6 de noviembre de 2026  
**Proyecto:** TecnoMercado  
**TecnologÃ­a:** Laravel 13, PHP 8.5, MySQL 8.4, Fortify y Livewire  
**Base de datos:** `tecnomercado_laravel`

## 1. Objetivo del avance

Continuar con la adaptaciÃ³n del sistema de autenticaciÃ³n de Laravel para que funcione con la estructura personalizada de la base de datos de TecnoMercado, especialmente con el modelo `Usuario` y sus campos en espaÃ±ol.

En esta etapa se corrigieron incompatibilidades relacionadas con el registro de usuarios y el restablecimiento de contraseÃ±as.

## 2. Archivos modificados

Se realizaron cambios en cinco archivos:

### 2.1. `app/Actions/Fortify/ResetUserPassword.php`

Se corrigiÃ³ la acciÃ³n encargada de restablecer contraseÃ±as.

- Se cambiÃ³ el campo de validaciÃ³n de `contrasena` a `password`.
- Se adaptÃ³ la lectura del valor recibido para utilizar `$input['password']`.
- Se conserva el almacenamiento de la contraseÃ±a en la columna `contrasena` de la tabla `usuarios`.
- Se mantiene la validaciÃ³n mediante las reglas definidas en `PasswordValidationRules`.

Esto permite respetar los nombres de campos que espera Fortify sin modificar la estructura de nuestra base de datos.

### 2.2. `app/Models/Usuario.php`

Se aÃ±adieron dos mÃ©todos para adaptar el modelo a los procesos de recuperaciÃ³n de contraseÃ±a y notificaciones:

- `getEmailForPasswordReset()`: devuelve el valor de `correo` como direcciÃ³n asociada a la recuperaciÃ³n de contraseÃ±a.
- `routeNotificationForMail()`: indica que las notificaciones por correo deben enviarse a la direcciÃ³n almacenada en `correo`.

Se conserva el mÃ©todo `getAuthPasswordName()`, que identifica `contrasena` como el atributo donde se almacena la contraseÃ±a del usuario.

### 2.3. `resources/views/pages/auth/forgot-password.blade.php`

Se adaptÃ³ el formulario para solicitar el restablecimiento de contraseÃ±a:

- Se cambiÃ³ el nombre del campo de `email` a `correo`.
- Se agregÃ³ la recuperaciÃ³n del valor anterior mediante `old('correo')`.
- Se actualizaron las etiquetas al espaÃ±ol.
- Se agregÃ³ el atributo `autocomplete="email"`.
- Se estableciÃ³ un correo de ejemplo como placeholder.

### 2.4. `resources/views/pages/auth/register.blade.php`

Se adaptÃ³ el formulario de registro a los campos de la tabla `usuarios`.

Los campos ahora son:

- `nombre`
- `apellidos`
- `correo`
- `contrasena`
- `contrasena_confirmation`

TambiÃ©n se actualizaron las etiquetas, los textos de ayuda, los valores anteriores y los atributos de autocompletado.

Esto permite registrar por separado el nombre y los apellidos, en lugar de utilizar el campo genÃ©rico `name` de la plantilla original de Laravel.

### 2.5. `resources/views/pages/auth/reset-password.blade.php`

Se adaptÃ³ el formulario para establecer una nueva contraseÃ±a:

- Se conserva el token necesario para identificar la solicitud de recuperaciÃ³n.
- Se cambiÃ³ el campo de correo de `email` a `correo`.
- Se utiliza `request('email', request('correo'))` para recuperar la direcciÃ³n de correo de la URL generada por Laravel.
- Se mantienen los campos `password` y `password_confirmation`, porque son los nombres que espera el proceso de restablecimiento de Fortify.
- Se actualizaron las etiquetas y los textos al espaÃ±ol.

## 3. Pruebas y verificaciones realizadas

Se realizaron pruebas desde PowerShell, Artisan y Tinker.

### 3.1. ConfiguraciÃ³n

Se verificÃ³ que:

- El controlador de correo utiliza el driver `log`.
- Fortify utiliza `correo` como campo de identificaciÃ³n por correo.
- El broker de contraseÃ±as utiliza la configuraciÃ³n `users`.
- Existe la tabla `password_reset_tokens`.
- La tabla contiene las columnas `email`, `token` y `created_at`.

### 3.2. Registro de usuario

Se realizÃ³ un registro de prueba mediante la aplicaciÃ³n.

Se comprobÃ³ que el registro se almacenÃ³ en la tabla `usuarios` y que el usuario quedÃ³ activo.

### 3.3. Solicitud de restablecimiento

Se ejecutÃ³ una solicitud de recuperaciÃ³n mediante el broker de contraseÃ±as.

El resultado fue:

`passwords.sent`

TambiÃ©n se comprobÃ³ que Laravel generÃ³ la notificaciÃ³n y escribiÃ³ el enlace de restablecimiento en `storage/logs/laravel.log`.

**Importante:** actualmente se utiliza el driver `log`, por lo que los mensajes se registran localmente y no se envÃ­an a una cuenta de correo real.

### 3.4. Restablecimiento de contraseÃ±a

Se generÃ³ un token de recuperaciÃ³n y se ejecutÃ³ el proceso de restablecimiento utilizando la acciÃ³n personalizada `ResetUserPassword`.

El resultado fue:

`passwords.reset`

DespuÃ©s se verificÃ³ que:

- La contraseÃ±a quedÃ³ almacenada como hash.
- `Hash::check()` confirmÃ³ que la nueva contraseÃ±a coincide con el hash almacenado.
- La autenticaciÃ³n acepta la contraseÃ±a correcta.
- La autenticaciÃ³n rechaza una contraseÃ±a incorrecta.
- El mismo token no puede reutilizarse despuÃ©s de completar el restablecimiento.

### 3.5. RevisiÃ³n de cÃ³digo

Se ejecutaron las siguientes verificaciones:

| Comando                                            | Resultado               |
| -------------------------------------------------- | ----------------------- |
| `git diff --check`                                 | Sin errores             |
| `php -l app/Actions/Fortify/ResetUserPassword.php` | Sin errores de sintaxis |
| `php -l app/Models/Usuario.php`                    | Sin errores de sintaxis |

## 4. ConfiguraciÃ³n y decisiones que se conservan

- La tabla de usuarios continÃºa utilizando `id_usuario` como clave primaria.
- El correo electrÃ³nico se almacena en `correo`.
- La contraseÃ±a se almacena en `contrasena`.
- No se agregaron columnas innecesarias a la tabla `usuarios`.
- Se conserva el uso de Fortify para los procesos de autenticaciÃ³n.
- El registro y la recuperaciÃ³n de contraseÃ±as se adaptan a la estructura de TecnoMercado.

## 5. Pendientes

Los siguientes puntos todavÃ­a requieren trabajo:

1. Configurar un servicio de correo real para enviar enlaces de recuperaciÃ³n fuera del entorno local.
2. Realizar una prueba completa del restablecimiento desde el navegador, incluyendo el envÃ­o del formulario.
3. Continuar con la adaptaciÃ³n de las vistas que todavÃ­a utilizan propiedades del usuario predeterminadas de Laravel.

Durante la prueba del registro se detectÃ³ un error al cargar `/dashboard`, relacionado con el mÃ©todo `initials()` y el acceso a propiedades como `name` en el menÃº de usuario.

Este problema corresponde a la adaptaciÃ³n de la interfaz y queda pendiente para la etapa de frontend. No se incluye dentro de las correcciones funcionales de recuperaciÃ³n de contraseÃ±a de este avance.

## 6. Estado de Git

Antes de registrar estos cambios se verificÃ³:

- Rama actual: `main`.
- Rama local sincronizada con `origin/main`.
- Cinco archivos modificados.
- NingÃºn archivo nuevo sin seguimiento.
- Los cambios todavÃ­a no estaban preparados para commit al momento de elaborar este reporte.

Ãšltimo commit registrado:

`0c02b44 feat: adaptar autenticacion de Laravel a usuarios de TecnoMercado`

## 7. ConclusiÃ³n

Se corrigieron las incompatibilidades principales entre Fortify y el modelo personalizado `Usuario` para el proceso de recuperaciÃ³n de contraseÃ±as.

Las pruebas realizadas confirmaron que Laravel puede generar solicitudes de recuperaciÃ³n, restablecer la contraseÃ±a, almacenarla correctamente y autenticar al usuario utilizando los campos personalizados de TecnoMercado.

El proyecto continÃºa con su estructura de base de datos actual, sin necesidad de modificar las tablas para resolver estas incompatibilidades.

**Siguiente etapa:** continuar con las tareas pendientes de autenticaciÃ³n y posteriormente revisar la adaptaciÃ³n de las vistas de usuario.

```

## ARCHIVO: REPORTE_AVANCE_AUTENTICACION_09_11_2026.md
```php
# Reporte de avance â€“ TecnoMercadoLaravel
**Fecha:** 09 de noviembre de 2026  
**Rama:** `main`  
**Proyecto:** TecnoMercado

## 1. Objetivo del trabajo

Continuar la adaptaciÃ³n del sistema de autenticaciÃ³n de Laravel Fortify para utilizar la estructura personalizada de TecnoMercado, cuya tabla principal de usuarios es `usuarios`, con los campos `correo` y `contrasena`.

TambiÃ©n se corrigieron errores detectados durante las pruebas, se incorporaron elementos necesarios para la recuperaciÃ³n de contraseÃ±as y se revisaron dependencias del proyecto.

## 2. AdaptaciÃ³n de autenticaciÃ³n

Se realizaron ajustes para integrar el sistema de autenticaciÃ³n de Laravel con el modelo personalizado `Usuario`.

Cambios principales:

- ConfiguraciÃ³n del proveedor de autenticaciÃ³n para utilizar `App\Models\Usuario`.
- AdaptaciÃ³n del inicio de sesiÃ³n para utilizar `correo` en lugar de `email`.
- AdaptaciÃ³n del registro para utilizar los campos `nombre`, `apellidos`, `correo` y `contrasena`.
- ConfiguraciÃ³n de Fortify para trabajar con el campo personalizado `correo`.
- AdaptaciÃ³n de las validaciones de perfil y correo electrÃ³nico.
- Ajustes en las vistas de inicio de sesiÃ³n, registro y recuperaciÃ³n de contraseÃ±a.
- ConfiguraciÃ³n de la recuperaciÃ³n de contraseÃ±a para enviar notificaciones al correo registrado en `usuarios`.

## 3. CorrecciÃ³n del restablecimiento de contraseÃ±as

Se identificÃ³ una incompatibilidad entre los nombres de campos esperados por Laravel Fortify y los utilizados por la estructura personalizada de TecnoMercado.

Se corrigiÃ³ el proceso para que:

- El formulario envÃ­e `password` y `password_confirmation`, como espera Fortify.
- La contraseÃ±a se almacene en la columna `contrasena`.
- La recuperaciÃ³n identifique al usuario mediante `correo`.
- Se utilice el mecanismo de tokens de recuperaciÃ³n de Laravel.
- Se compruebe que los tokens no puedan reutilizarse despuÃ©s de completar el restablecimiento.

No fue necesario modificar archivos internos de `vendor`.

## 4. Compatibilidad del modelo Usuario

Se incorporaron ajustes en `app/Models/Usuario.php` para permitir la integraciÃ³n con los mecanismos de autenticaciÃ³n y recuperaciÃ³n de contraseÃ±as de Laravel.

Entre ellos:

- IdentificaciÃ³n de la contraseÃ±a mediante el campo `contrasena`.
- ObtenciÃ³n del correo de recuperaciÃ³n mediante `correo`.
- ConfiguraciÃ³n del destinatario de las notificaciones por correo.
- Uso de hashing para almacenar las contraseÃ±as.
- Compatibilidad con las pruebas mediante el uso de factories.

## 5. Factory para usuarios

Se creÃ³:

`database/factories/UsuarioFactory.php`

Esta factory permite generar registros de prueba compatibles con la estructura personalizada de la tabla `usuarios`.

Se utiliza para realizar pruebas automatizadas de autenticaciÃ³n, registro y recuperaciÃ³n de contraseÃ±as.

## 6. MigraciÃ³n de remember_token

Se creÃ³ y ejecutÃ³ la migraciÃ³n:

`2026_11_08_165350_add_remember_token_to_usuarios_table.php`

Esta migraciÃ³n incorpora la columna `remember_token` a la tabla `usuarios`.

Su finalidad es permitir que Laravel gestione correctamente la renovaciÃ³n del token de sesiÃ³n persistente durante determinados procesos de autenticaciÃ³n y recuperaciÃ³n de contraseÃ±as.

La ejecuciÃ³n de la migraciÃ³n fue confirmada por Laravel con el resultado `DONE`.

La base de datos utilizada es `tecnomercado_laravel`.

## 7. Correcciones en las vistas de autenticaciÃ³n

Se realizaron ajustes en las siguientes vistas:

- `resources/views/pages/auth/login.blade.php`
- `resources/views/pages/auth/confirm-password.blade.php`
- `resources/views/pages/auth/forgot-password.blade.php`
- `resources/views/pages/auth/register.blade.php`
- `resources/views/pages/auth/reset-password.blade.php`

Se corrigieron elementos relacionados con los campos personalizados y se retiraron componentes de verificaciÃ³n mediante passkeys que no corresponden a las funciones habilitadas actualmente.

## 8. Pruebas automatizadas

Se adaptaron pruebas para utilizar el modelo `Usuario` y los campos personalizados de TecnoMercado.

Archivos de pruebas modificados:

- `tests/Feature/Auth/AuthenticationTest.php`
- `tests/Feature/Auth/RegistrationTest.php`
- `tests/Feature/Auth/PasswordResetTest.php`

### Resultados de las pruebas de autenticaciÃ³n

Se ejecutÃ³:

`php artisan test tests/Feature/Auth --stop-on-failure`

Resultado:

| Resultado | Cantidad |
|---|---:|
| Pruebas aprobadas | 9 |
| Pruebas omitidas | 7 |
| Pruebas fallidas | 0 |
| Aserciones | 20 |

Las pruebas aprobadas corresponden al inicio de sesiÃ³n, cierre de sesiÃ³n, registro, visualizaciÃ³n de pantallas y recuperaciÃ³n de contraseÃ±as.

Las siete pruebas omitidas corresponden a funciones que actualmente estÃ¡n deshabilitadas en Fortify:

- Cinco pruebas de verificaciÃ³n de correo electrÃ³nico.
- Dos pruebas de autenticaciÃ³n de dos factores.

Estas omisiones son intencionales y no representan errores de ejecuciÃ³n.

## 9. ActualizaciÃ³n y revisiÃ³n de dependencias

Se ejecutÃ³ una actualizaciÃ³n dirigida de componentes Symfony:

`composer update symfony/http-foundation symfony/http-kernel symfony/routing symfony/serializer symfony/yaml --with-all-dependencies`

Se actualizaron los componentes seleccionados de la versiÃ³n `8.1.10` a `8.1.11`.

Posteriormente se ejecutÃ³:

`composer audit`

Resultado: no se encontraron avisos de vulnerabilidades de seguridad en las dependencias revisadas.

El archivo `composer.lock` presenta modificaciones derivadas de la actualizaciÃ³n.

## 10. Archivos principales involucrados

**Archivos creados:**

- `database/factories/UsuarioFactory.php`
- `database/migrations/2026_11_08_165350_add_remember_token_to_usuarios_table.php`

**Archivos modificados o involucrados en las correcciones:**

- `app/Models/Usuario.php`
- `app/Actions/Fortify/ResetUserPassword.php`
- `config/auth.php`
- `config/fortify.php`
- `resources/views/pages/auth/login.blade.php`
- `resources/views/pages/auth/confirm-password.blade.php`
- `resources/views/pages/auth/forgot-password.blade.php`
- `resources/views/pages/auth/register.blade.php`
- `resources/views/pages/auth/reset-password.blade.php`
- `tests/Feature/Auth/AuthenticationTest.php`
- `tests/Feature/Auth/RegistrationTest.php`
- `tests/Feature/Auth/PasswordResetTest.php`
- `composer.lock`

La lista definitiva de archivos que deberÃ¡n incluirse en el commit se determinarÃ¡ mediante `git status` y la revisiÃ³n de los cambios.

## 11. Pendientes de verificaciÃ³n

Antes de considerar concluida esta etapa:

1. Ejecutar la suite completa de pruebas con `php artisan test --stop-on-failure`.
2. Revisar y corregir cualquier fallo que aparezca fuera de las pruebas de autenticaciÃ³n.
3. Revisar los cambios pendientes con Git.
4. Comprobar que no se incluyan archivos temporales, credenciales ni archivos `.env`.
5. Actualizar el reporte con los resultados de la suite completa.

## 12. Estado general

La adaptaciÃ³n de autenticaciÃ³n y recuperaciÃ³n de contraseÃ±as cuenta con nueve pruebas aprobadas y ninguna fallida dentro del conjunto de autenticaciÃ³n.

La migraciÃ³n de `remember_token` fue ejecutada correctamente y la revisiÃ³n de dependencias no reportÃ³ vulnerabilidades.

**Estado de esta etapa:** validaciÃ³n de autenticaciÃ³n completada; validaciÃ³n general del proyecto pendiente.

**Importante:** todavÃ­a no se debe considerar este conjunto de cambios como confirmado en Git hasta revisar el estado del repositorio y completar las pruebas generales.

# REPORTE DE AVANCE â€” TECNOMERCADO
**Fecha:** 09 de noviembre de 2026  
**Proyecto:** TecnoMercadoLaravel  
**TecnologÃ­as:** Laravel 13, PHP 8.5, MySQL 8.4, Livewire 4 y Tailwind CSS 4  
**Rama:** `main`

---

## 1. Objetivo del trabajo realizado

Durante las sesiones de trabajo correspondientes a Â«JustificaciÃ³n tablas relaciones (9)Â» y las conversaciones posteriores, se continuÃ³ con la preparaciÃ³n del backend de TecnoMercadoLaravel.

El trabajo se concentrÃ³ principalmente en la configuraciÃ³n del entorno, la seguridad de dependencias, la adaptaciÃ³n del sistema de autenticaciÃ³n de Laravel a la estructura propia de TecnoMercado y la correcciÃ³n de pruebas automatizadas.

Se mantuvo como prioridad validar el funcionamiento del servidor antes de comenzar con el desarrollo de las interfaces y funcionalidades visuales.

## 2. ConfiguraciÃ³n y verificaciÃ³n del proyecto

Se continuÃ³ verificando la configuraciÃ³n del proyecto y su conexiÃ³n con la base de datos MySQL.

Se confirmÃ³ que la conexiÃ³n activa utiliza:

- **Motor:** MySQL.
- **Base de datos:** `tecnomercado_laravel`.
- **Servidor:** `127.0.0.1`.
- **Puerto:** `3306`.

Se verificÃ³ que la base de datos activa es `tecnomercado_laravel` y no la base anterior `tecnomercado_db`.

TambiÃ©n se continuÃ³ trabajando con la configuraciÃ³n de almacenamiento pÃºblico de Laravel. Se ejecutÃ³ `php artisan storage:link` y Laravel confirmÃ³ la creaciÃ³n del enlace:

`public/storage` â†’ `storage/app/public`.

## 3. ActualizaciÃ³n de dependencias y seguridad

Se realizÃ³ una actualizaciÃ³n especÃ­fica de componentes Symfony utilizados por Laravel.

Se ejecutÃ³:

`composer update symfony/http-foundation symfony/http-kernel symfony/routing symfony/serializer symfony/yaml --with-all-dependencies`

La actualizaciÃ³n permitiÃ³ instalar Symfony 8.1.11 en los componentes correspondientes.

Posteriormente se ejecutÃ³ `composer audit` y Composer informÃ³ que no encontrÃ³ avisos de vulnerabilidades de seguridad en las dependencias auditadas.

El archivo `composer.lock` quedÃ³ modificado como resultado de esta actualizaciÃ³n.

## 4. AdaptaciÃ³n de la autenticaciÃ³n a la estructura de TecnoMercado

Se continuÃ³ adaptando el sistema de autenticaciÃ³n para utilizar la tabla `usuarios` en lugar de depender de la estructura predeterminada de Laravel.

Se trabajÃ³ con el modelo `Usuario`, considerando las particularidades de la base de datos:

- Clave primaria: `id_usuario`.
- Correo electrÃ³nico: `correo`.
- ContraseÃ±a almacenada: `contrasena`.
- Estado de la cuenta: `activo`.

Se mantuvo la configuraciÃ³n de autenticaciÃ³n para que Laravel y Fortify utilicen el modelo `Usuario`.

TambiÃ©n se conservaron los nombres de campos propios del proyecto en los formularios de registro y recuperaciÃ³n de contraseÃ±a, respetando los nombres que Laravel Fortify necesita recibir para procesar las operaciones de autenticaciÃ³n.

## 5. Correcciones en las pantallas de autenticaciÃ³n

Se corrigieron referencias relacionadas con Passkeys en las vistas de inicio de sesiÃ³n y confirmaciÃ³n de contraseÃ±a.

Se eliminaron los componentes `<x-passkey-verify />` de:

- `resources/views/pages/auth/login.blade.php`
- `resources/views/pages/auth/confirm-password.blade.php`

La finalidad fue evitar errores al intentar renderizar componentes de Passkeys que no forman parte de las funcionalidades habilitadas en la configuraciÃ³n actual de Fortify.

Las funcionalidades de verificaciÃ³n de correo electrÃ³nico y autenticaciÃ³n de dos factores permanecen deshabilitadas intencionalmente.

## 6. Correcciones del restablecimiento de contraseÃ±a

Se continuÃ³ corrigiendo el proceso de recuperaciÃ³n de contraseÃ±a para que funcione con el modelo `Usuario`.

Se ajustaron las pruebas de `PasswordResetTest.php`, incluyendo la captura correcta de la variable `$usuario` dentro de las funciones utilizadas para verificar las notificaciones.

TambiÃ©n se identificÃ³ que Laravel necesita una columna `remember_token` para completar correctamente determinadas operaciones relacionadas con el restablecimiento de contraseÃ±as.

Para resolverlo sin modificar migraciones que ya habÃ­an sido ejecutadas, se creÃ³ una migraciÃ³n independiente:

`database/migrations/2026_11_08_165350_add_remember_token_to_usuarios_table.php`

La migraciÃ³n agrega el campo mediante `$table->rememberToken()` y contempla su eliminaciÃ³n en el mÃ©todo `down()`.

Se ejecutÃ³ `php artisan migrate` y Laravel confirmÃ³ que la migraciÃ³n se aplicÃ³ correctamente.

## 7. CreaciÃ³n de la fÃ¡brica de usuarios

Se creÃ³:

`database/factories/UsuarioFactory.php`

Esta fÃ¡brica permite generar registros de prueba compatibles con la estructura de la tabla `usuarios`.

Se contemplan los campos:

- `nombre`
- `apellidos`
- `correo`
- `contrasena`
- `activo`

Esto permite utilizar `Usuario::factory()` en las pruebas automatizadas sin depender del modelo predeterminado `User`.

## 8. AdaptaciÃ³n y correcciÃ³n de pruebas automatizadas

Se actualizaron las pruebas para que utilicen el modelo `Usuario` y los campos propios de TecnoMercado.

Archivos modificados:

- `tests/Feature/Auth/AuthenticationTest.php`
- `tests/Feature/Auth/PasswordResetTest.php`
- `tests/Feature/Auth/RegistrationTest.php`

Se corrigieron los datos enviados durante las operaciones de inicio de sesiÃ³n, registro y restablecimiento de contraseÃ±a.

### Resultados de pruebas individuales

| Prueba | Resultado |
|---|---|
| PasswordResetTest | 4 aprobadas |
| AuthenticationTest | 4 aprobadas, 1 omitida |
| RegistrationTest | 2 aprobadas |

### Resultado del conjunto de pruebas de autenticaciÃ³n

Se ejecutÃ³:

`php artisan test tests/Feature/Auth --stop-on-failure`

Resultado:

- **9 pruebas aprobadas.**
- **7 pruebas omitidas.**
- **0 pruebas fallidas.**
- **20 aserciones.**

Las pruebas omitidas corresponden a funcionalidades que permanecen deshabilitadas:

- 5 pruebas de verificaciÃ³n de correo electrÃ³nico.
- 2 pruebas de autenticaciÃ³n de dos factores.

Por lo tanto, el conjunto de pruebas de autenticaciÃ³n habilitado actualmente se ejecutÃ³ sin errores.

## 9. Archivos modificados y creados pendientes de registrar en Git

De acuerdo con el estado de Git del 9 de noviembre de 2026, se identificaron los siguientes cambios:

### Archivos modificados

- `composer.lock`
- `resources/views/pages/auth/confirm-password.blade.php`
- `resources/views/pages/auth/login.blade.php`
- `tests/Feature/Auth/AuthenticationTest.php`
- `tests/Feature/Auth/PasswordResetTest.php`
- `tests/Feature/Auth/RegistrationTest.php`

### Archivos nuevos

- `database/factories/UsuarioFactory.php`
- `database/migrations/2026_11_08_165350_add_remember_token_to_usuarios_table.php`
- `REPORTE_AVANCE_AUTENTICACION_09_11_2026.md`

## 10. Estado actual del repositorio

La rama de trabajo continÃºa siendo `main`.

El Ãºltimo commit registrado es:

`f34c2ba docs: agregar reporte de avance de autenticacion 06-11-2026`

El repositorio local se encuentra sincronizado con `origin/main`, pero los cambios descritos en este reporte todavÃ­a no han sido agregados a un nuevo commit.

## 11. Actividades pendientes

Antes de registrar los cambios en Git, se debe:

1. Ejecutar la suite completa mediante `php artisan test --stop-on-failure`.
2. Revisar y corregir cualquier prueba fallida que aparezca.
3. Verificar nuevamente los archivos modificados con `git status`.
4. Revisar el contenido del reporte y los cambios que se van a registrar.
5. Agregar los archivos correspondientes al Ã¡rea de preparaciÃ³n de Git.
6. Crear un commit descriptivo.
7. Enviar los cambios al repositorio remoto de GitHub.

**Importante:** La validaciÃ³n completa del proyecto todavÃ­a estÃ¡ pendiente. El resultado satisfactorio de las pruebas de autenticaciÃ³n no significa que toda la suite de pruebas estÃ© aprobada.

---

## 12. ConclusiÃ³n

Durante este periodo se avanzÃ³ en la adaptaciÃ³n y estabilizaciÃ³n del sistema de autenticaciÃ³n de TecnoMercadoLaravel, corrigiendo incompatibilidades entre Laravel Fortify y la estructura personalizada de usuarios del proyecto.

TambiÃ©n se incorporÃ³ la columna `remember_token` mediante una nueva migraciÃ³n, se creÃ³ una fÃ¡brica de usuarios para pruebas y se actualizaron dependencias relacionadas con la seguridad.

El conjunto de pruebas de autenticaciÃ³n terminÃ³ con 9 pruebas aprobadas, 7 omitidas por funcionalidades deshabilitadas y ningÃºn fallo.

El siguiente objetivo es validar la suite completa de pruebas y posteriormente registrar los cambios en GitHub, manteniendo un historial de desarrollo organizado y documentado.
```

## ARCHIVO: REPORTE_AVANCE_MODELS_05_11_2026.md
```php
# TecnoMercado â€“ Reporte de avance del desarrollo

**Fecha:** 5 de noviembre de 2026  
**Proyecto:** TecnoMercado  
**TecnologÃ­a:** Laravel 13, PHP 8.3+, MySQL 8.4 y Livewire  
**Repositorio:** https://github.com/bacaaaaaaaaaaaaaaaaaaab/TecnoMercado

## 1. Objetivo de la actividad

En el contexto de Laravel y su ORM Eloquent, un modelo es una clase PHP que actÃºa como una representaciÃ³n orientada a objetos de una tabla de base de datos.
Cada modelo se asocia directamente con una tabla especÃ­fica, donde cada instancia del modelo representa una fila de esa tabla.
Los modelos extienden la clase base Model y permiten realizar operaciones CRUD (Crear, Leer, Actualizar, Eliminar) de manera intuitiva sin escribir cÃ³digo SQL manualmente.
Siguen convenciones de nombres, como usar el singular para el modelo y el plural para la tabla, facilitando la asociaciÃ³n automÃ¡tica entre el cÃ³digo y la base de datos.

Continuar con la preparaciÃ³n del lado servidor de TecnoMercado despuÃ©s de completar la creaciÃ³n de las tablas principales de la base de datos. El objetivo de esta etapa fue preparar los modelos Eloquent y revisar la configuraciÃ³n de autenticaciÃ³n de Laravel antes de comenzar con los controladores, CRUD, validaciones, polÃ­ticas de autorizaciÃ³n e integraciÃ³n con las vistas.

## 2. Modelos Eloquent

Se revisÃ³ la carpeta `app/Models` para identificar los modelos existentes y evitar generar archivos duplicados.

Se identificaron los siguientes modelos:

- Usuario
- Rol
- UsuarioRol
- Vendedor
- Categoria
- Producto
- Inventario
- Favorito
- Carrito
- ItemCarrito
- Pedido
- User (modelo predeterminado de Laravel)

Se realizaron las siguientes actividades:

- Se identificÃ³ que el modelo `pedido.php` tenÃ­a el nombre de clase `pedido` en minÃºsculas.
- Se renombrÃ³ el archivo a `Pedido.php` para mantener la convenciÃ³n de nombres de Laravel.
- Se generaron los modelos faltantes:
  - PedidoVendedor
  - DetallePedido
  - Notificacion
  - HistorialEstadoPedido

Con estas actividades se completÃ³ la creaciÃ³n de los 15 modelos correspondientes a las tablas principales del negocio, ademÃ¡s del modelo predeterminado `User` de Laravel.

## 3. RevisiÃ³n del modelo de autenticaciÃ³n

Se revisÃ³ el contenido de los siguientes archivos:

- `app/Models/Usuario.php`
- `app/Models/User.php`
- `config/auth.php`
- `config/fortify.php`

Se identificÃ³ que el modelo `Usuario` todavÃ­a utiliza la clase base `Illuminate\Database\Eloquent\Model`, por lo que aÃºn necesita configurarse para trabajar con la autenticaciÃ³n de Laravel.

TambiÃ©n se identificÃ³ que el modelo predeterminado `User` utiliza:

- Laravel Fortify.
- VerificaciÃ³n de correo electrÃ³nico.
- AutenticaciÃ³n de dos factores.
- Passkeys.
- Hashing de contraseÃ±as.
- Notificaciones.

Se determinÃ³ que serÃ¡ necesario adaptar la autenticaciÃ³n para utilizar la tabla personalizada `usuarios`, cuyos campos son `id_usuario`, `correo` y `contrasena`, en lugar de depender de la tabla predeterminada `users`.

## 4. RevisiÃ³n de rutas

Se ejecutÃ³ el comando:

`php artisan route:list`

Se identificaron 60 rutas registradas por Laravel y sus componentes instalados.

Entre ellas se encontraron:

- Inicio de sesiÃ³n.
- Registro de usuarios.
- Cierre de sesiÃ³n.
- RecuperaciÃ³n de contraseÃ±as.
- VerificaciÃ³n de correo electrÃ³nico.
- AutenticaciÃ³n de dos factores.
- Passkeys.
- ConfiguraciÃ³n del perfil.
- ConfiguraciÃ³n de seguridad.
- Rutas de Livewire.

TambiÃ©n se ejecutaron:

`php artisan route:list --path=login`

`php artisan route:list --path=register`

Esto permitiÃ³ comprobar que las rutas de inicio de sesiÃ³n y registro ya estÃ¡n disponibles mediante Laravel Fortify.

## 5. Estado actual del desarrollo

**Actividades completadas:**

- CreaciÃ³n de las 15 tablas principales mediante migraciones.
- CreaciÃ³n de los modelos correspondientes.
- IdentificaciÃ³n y correcciÃ³n del nombre del modelo Pedido.
- CreaciÃ³n de los cuatro modelos faltantes.
- RevisiÃ³n del modelo predeterminado User.
- InspecciÃ³n de la configuraciÃ³n de autenticaciÃ³n.
- InspecciÃ³n de la configuraciÃ³n de Fortify.
- RevisiÃ³n de las rutas existentes de Laravel y Livewire.

**Actividades pendientes:**

- ConfiguraciÃ³n de los modelos y sus claves primarias personalizadas.
- DefiniciÃ³n de relaciones Eloquent.
- AdaptaciÃ³n de Usuario para la autenticaciÃ³n.
- ConfiguraciÃ³n del registro e inicio de sesiÃ³n con la tabla `usuarios`.
- ConfiguraciÃ³n de hashing de contraseÃ±as.
- Validaciones mediante Form Requests o validaciones de Laravel.
- ImplementaciÃ³n de controladores y CRUD.
- ConfiguraciÃ³n de Soft Deletes donde corresponda.
- ConfiguraciÃ³n del almacenamiento de imÃ¡genes y videos.
- ImplementaciÃ³n de Policies y Gates.
- Pruebas de funcionamiento y seguridad.
- IntegraciÃ³n progresiva con Livewire.

## 6. ConclusiÃ³n

En esta etapa se avanzÃ³ en la preparaciÃ³n de la estructura del servidor de TecnoMercado. Se completÃ³ la creaciÃ³n de los modelos principales y se revisaron los componentes de autenticaciÃ³n que Laravel proporciona por defecto.

El siguiente objetivo serÃ¡ configurar correctamente los modelos Eloquent y sus relaciones, para posteriormente adaptar el sistema de autenticaciÃ³n a la estructura personalizada de la base de datos.

El desarrollo continuarÃ¡ aprovechando las herramientas nativas de Laravel para reducir cÃ³digo innecesario, mejorar la seguridad y facilitar la implementaciÃ³n de los CRUD y las funcionalidades del sistema.

```

## ARCHIVO: Reporte_avance_TecnoMercado.md
```php
REPORTE DE AVANCE DEL PROYECTO TECNOMERCADO
Continuidad de trabajo: auditorÃ­a de base de datos y preparaciÃ³n de auditorÃ­a Eloquent
Fecha de corte: 10 de noviembre de 2026

PROYECTO
Nombre: TecnoMercadoLaravel
Ruta local: C:\Proyectos\TecnoMercadoLaravel
Framework: Laravel 13.39.0
PHP: 8.5
Base de datos: MySQL 8.4.11
Base activa: tecnomercado_laravel
TecnologÃ­as previstas: Laravel, MySQL, Livewire 4.4.8 y Tailwind CSS 4.
Repositorio: https://github.com/bacaaaaaaaaaaaaaaaaaaab/TecnoMercado.git
Rama: main

OBJETIVO Y FORMA DE TRABAJO
El objetivo es completar primero un backend consistente, probado y funcional. DespuÃ©s se desarrollarÃ¡n las interfaces completas con Livewire y Tailwind.
No se desea trabajar con Vue ni centrar el proyecto en Blade como tecnologÃ­a.
El trabajo se realiza por etapas, una actividad a la vez. Primero se recopila evidencia y se diagnostica; no se modifican archivos ni la base de datos durante una auditorÃ­a. No se crean commits hasta que las pruebas correspondientes estÃ©n correctas y el usuario autorice.
Se debe indicar expresamente cuÃ¡ndo comienza y cuÃ¡ndo termina cada actividad o etapa. Mantener el avance documentado y evitar repetir consultas ya confirmadas.
El usuario prefiere recibir un Ãºnico bloque de comandos por turno, ejecutarlo y compartir el resultado antes de continuar.

CONTEXTO ACADÃ‰MICO
Proyecto universitario de sÃ©ptimo semestre de IngenierÃ­a en Sistemas Computacionales, Instituto TecnolÃ³gico Superior de Motul, grupo A.
Docente de desarrollo web: Walter Ivan Manzanilla Yuit.

DECISIONES FUNCIONALES DEL SISTEMA
- Roles: vendedor, comprador y administrador. Se contemplan Ãºnicamente tres personas administradoras.
- Una misma cuenta puede desempeÃ±ar los roles de comprador y vendedor.
- No se utilizarÃ¡ una tabla de direcciones.
- TecnoMercado funciona como intermediario. No procesa pagos ni administra entregas o envÃ­os.
- Un carrito puede contener productos de distintos vendedores y mostrar un total general.
- Al solicitar la compra, se generan las solicitudes correspondientes para los vendedores. Cada vendedor puede contactar al comprador y aceptar o rechazar su parte del pedido.
- El pedido general se divide en pedidos por vendedor.
- Los detalles del pedido conservan el nombre del producto y el precio de referencia para preservar el historial.
- No habrÃ¡ una tabla separada de imÃ¡genes de productos. La tabla productos contempla hasta siete campos opcionales de imagen y un campo opcional de video.
- Un producto no debe poder eliminarse si tiene compras asociadas.
- El inventario distingue stock fÃ­sico y stock reservado.

TRABAJO PREVIO DE AUTENTICACIÃ“N Y PERFIL
Se adaptÃ³ la autenticaciÃ³n al modelo personalizado App\Models\Usuario:
- Tabla principal: usuarios.
- Llave primaria: id_usuario.
- Campos principales: nombre, apellidos, correo, contrasena y activo.
- El modelo utiliza getAuthPasswordName() para indicar contrasena.
- Se configuraron los mÃ©todos de correo para recuperaciÃ³n de contraseÃ±a y notificaciones.
- Se agregÃ³ remember_token a usuarios mediante la migraciÃ³n 2026_11_08_165350_add_remember_token_to_usuarios_table.php, la cual ya fue ejecutada.
- El provider de autenticaciÃ³n utiliza App\Models\Usuario.
- Fortify tiene habilitados registro y recuperaciÃ³n de contraseÃ±a. La verificaciÃ³n de correo y la autenticaciÃ³n de dos factores estÃ¡n deshabilitadas intencionalmente.
- Se adaptÃ³ el perfil Livewire a los campos nombre, apellidos y correo.
- Se adaptÃ³ la eliminaciÃ³n de cuenta para comprobar la contraseÃ±a actual y cerrar sesiÃ³n.
- Se incorporaron accesores name y email, ademÃ¡s del mÃ©todo initials(), para mantener compatibilidad con componentes del Starter Kit y Flux.
- Se actualizÃ³ la fÃ¡brica UsuarioFactory para crear registros compatibles con usuarios. La fÃ¡brica UserFactory heredada utiliza campos distintos y no debe usarse para probar el modelo Usuario.
- Se actualizaron las pruebas del perfil para utilizar Usuario::factory().

PRUEBAS PREVIAS
Pruebas especÃ­ficas de perfil:
Comando: php artisan test tests/Feature/Settings/ProfileUpdateTest.php --stop-on-failure
Resultado: 5 pruebas correctas, 16 aserciones.

Suite completa:
Comando: php artisan test --stop-on-failure
Resultado: 18 pruebas correctas, 13 omitidas, 41 aserciones y 0 fallidas.
Las pruebas omitidas corresponden a funciones intencionalmente deshabilitadas:
- VerificaciÃ³n de correo.
- AutenticaciÃ³n de dos factores y pruebas de seguridad asociadas.

GIT
Ãšltimo commit de trabajo confirmado: b29b48e adaptar perfil al modelo de usuario personalizado.
Se confirmÃ³ que el commit fue enviado a origin/main y que el Ã¡rbol de trabajo estaba limpio en ese momento.
Repositorio remoto: https://github.com/bacaaaaaaaaaaaaaaaaaaab/TecnoMercado.git
No crear nuevos commits sin pruebas y autorizaciÃ³n del usuario.

HOJA DE RUTA GENERAL DEL BACKEND
1. AuditorÃ­a completa de base de datos.
2. AuditorÃ­a de modelos Eloquent.
3. AuditorÃ­a de relaciones Eloquent.
4. AuditorÃ­a de reglas de negocio.
5. ImplementaciÃ³n de servicios y operaciones.
6. Validaciones, permisos y seguridad.
7. Notificaciones y procesos complementarios.
8. RevisiÃ³n final de autenticaciÃ³n y cuentas.
9. Pruebas automatizadas por mÃ³dulo.
10. IntegraciÃ³n completa del backend.
11. RevisiÃ³n tÃ©cnica y optimizaciÃ³n.
12. Cierre y entrega tÃ©cnica.

ETAPA 1: AUDITORÃA DE BASE DE DATOS

ConexiÃ³n y migraciones:
- La conexiÃ³n predeterminada es mysql.
- La base de datos activa confirmada es tecnomercado_laravel, no tecnomercado_db.
- MySQL Server reportado: 8.4.11.
- php artisan migrate:status mostrÃ³ 21 migraciones registradas como ejecutadas.
- php artisan db:show llegÃ³ a informar datos de la conexiÃ³n, pero terminÃ³ con RuntimeException por falta de la extensiÃ³n PHP intl al formatear la salida. No se interpretÃ³ como un fallo de conexiÃ³n ni de la base de datos.
- Se consultÃ³ INFORMATION_SCHEMA directamente para obtener evidencia estructural.

Tablas:
Se identificaron 25 tablas en la base de datos:
Tablas de negocio:
usuarios, roles, usuario_roles, vendedores, categorias, productos, inventarios, favoritos, carritos, items_carrito, pedidos, pedidos_vendedor, detalles_pedido, notificaciones, historial_estados_pedido.

Tablas de infraestructura o heredadas de Laravel:
cache, cache_locks, failed_jobs, job_batches, jobs, migrations, passkeys, password_reset_tokens, sessions, users.

Columnas:
- Se inspeccionaron 168 columnas mediante INFORMATION_SCHEMA.
- Las tablas principales de negocio contienen las columnas esperadas de acuerdo con el diseÃ±o general.
- usuarios utiliza id_usuario, nombre, apellidos, correo, contrasena, activo, correo_verificado_en y remember_token.
- inventarios distingue stock_fisico y stock_reservado, ambos con valor predeterminado cero.
- productos tiene campos opcionales para imagen_principal, imagen_2 a imagen_7 y video.
- pedidos y pedidos_vendedor separan el pedido general de la solicitud dirigida a cada vendedor.
- detalles_pedido conserva nombre_producto y precio_unitario_referencia.
- Los estados y fechas obligatorios sin valor predeterminado deben asignarse explÃ­citamente desde la aplicaciÃ³n.
- No se identificÃ³ una restricciÃ³n CHECK registrada en MySQL. Las validaciones deberÃ¡n estar garantizadas por Laravel y se evaluarÃ¡ posteriormente si conviene incorporar restricciones de base de datos.

Claves primarias, forÃ¡neas e Ã­ndices:
- Se identificaron 21 claves forÃ¡neas.
- Todas las tablas tienen Ã­ndice PRIMARY.
- favoritos utiliza llave primaria compuesta (id_usuario, id_producto).
- usuario_roles utiliza llave primaria compuesta (id_usuario, id_rol).
- Se confirmaron Ã­ndices Ãºnicos relevantes para categorias.nombre, roles.nombre, usuarios.correo, vendedores.id_usuario, inventarios.id_producto, items_carrito(id_carrito, id_producto) y pedidos_vendedor(id_pedido, id_vendedor).
- No se confirmÃ³ una ausencia concreta de Ã­ndices que deba corregirse en esta etapa.

Reglas de eliminaciÃ³n y actualizaciÃ³n:
- Se revisaron las 21 relaciones y sus reglas ON DELETE y ON UPDATE.
- Todas las reglas ON UPDATE observadas son NO ACTION.
- CASCADE se utiliza en relaciones accesorias como favoritos, usuario_roles, inventarios, carritos e items de carrito, entre otras.
- RESTRICT protege relaciones importantes, por ejemplo los detalles de pedidos respecto de productos y pedidos por vendedor.
- SET NULL permite conservar historial o notificaciones cuando se elimina el registro referenciado en las relaciones correspondientes.
- La restricciÃ³n detalles_pedido.id_producto hacia productos.id_producto protege el historial de compras y coincide con la regla de no eliminar productos que ya fueron comprados.
- La restricciÃ³n items_carrito.id_producto puede impedir borrar un producto que todavÃ­a estÃ¡ en un carrito. Queda pendiente decidir la regla funcional definitiva.
- La eliminaciÃ³n de usuarios vendedores puede verse limitada por productos asociados. Se deberÃ¡ manejar desde las reglas de negocio y no asumir que CASCADE elimina toda la informaciÃ³n relacionada.

Valores predeterminados y nulabilidad:
- Se inspeccionaron los valores DEFAULT, IS_NULLABLE y EXTRA de las 168 columnas.
- categorias.activa, productos.activo y usuarios.activo tienen valor predeterminado true.
- inventarios.stock_fisico y stock_reservado tienen valor predeterminado cero.
- notificaciones.leida tiene valor predeterminado false.
- Las cantidades, precios y estados obligatorios no tienen todos valores predeterminados; la aplicaciÃ³n debe asignarlos y validarlos.
- Los campos opcionales de imÃ¡genes, video, descripciones y algunos datos de historial/notificaciones admiten NULL conforme al diseÃ±o.

INVESTIGACIÃ“N DE TABLAS HEREDADAS users, usuarios Y passkeys
Se revisaron las tablas y dependencias:
- users es una tabla heredada del Starter Kit y contiene campos estÃ¡ndar como id, name, email y password, ademÃ¡s de columnas de verificaciÃ³n, 2FA y remember_token.
- usuarios es la tabla principal del sistema TecnoMercado y utiliza el modelo App\Models\Usuario.
- passkeys.user_id tiene una clave forÃ¡nea hacia users.id.
- Las tablas de negocio se relacionan con usuarios, no con users.
- El modelo User heredado implementa funcionalidades de verificaciÃ³n, 2FA y passkeys.
- Fortify tiene habilitados solamente registro y recuperaciÃ³n de contraseÃ±a; verificaciÃ³n de correo y 2FA estÃ¡n deshabilitados intencionalmente.
- La vista de seguridad heredada contiene operaciones de contraseÃ±a que utilizan el campo password, incompatible con el campo contrasena del modelo Usuario.
- La funcionalidad passkeys estÃ¡ asociada a users y no se ha confirmado su compatibilidad con Usuario.
- DatabaseSeeder todavÃ­a importa App\Models\User y utiliza User::factory(), por lo que es inconsistente con el modelo principal.
- No se eliminÃ³ ni modificÃ³ ninguna tabla, modelo o migraciÃ³n heredada durante la auditorÃ­a.
- Se decidiÃ³ revisar estas dependencias antes de retirar o adaptar componentes heredados.

ANOMALÃA DE LAS MIGRACIONES roles Y usuario_roles
Se identificÃ³ una inconsistencia entre el nombre y el contenido de dos migraciones:
- database/migrations/2026_11_02_230341_create_roles_table.php actualmente crea la tabla usuario_roles.
- database/migrations/2026_11_02_230342_create_usuario_roles_table.php actualmente crea la tabla roles.
Por tanto, los contenidos actuales estÃ¡n intercambiados respecto a los nombres de archivo.

El historial de la tabla migrations mostrÃ³:
- 2026_11_02_224604_create_usuarios_table: batch 1.
- 2026_11_02_230341_create_roles_table: batch 2.
- 2026_11_02_230342_create_usuario_roles_table: batch 3.
- Las otras migraciones de negocio aparecen en batch 3.

Git mostrÃ³ para ambos archivos Ãºnicamente el commit:
74354d9 feat: agregar migraciones de la base de datos
Fecha del commit: 2026-11-05 09:17:23 -0600.

MySQL informÃ³:
- Tabla roles creada el 2026-11-02 16:57:45.
- Tabla usuario_roles creada el 2026-11-03 09:42:46.

ConclusiÃ³n:
La evidencia es compatible con que las tablas se crearan correctamente y que posteriormente los contenidos de los archivos de migraciÃ³n se intercambiaran antes del primer commit que los conserva. No es posible demostrar el momento exacto del intercambio con la informaciÃ³n disponible.
No modificar migraciones ejecutadas ni ejecutar migrate:fresh. Cualquier correcciÃ³n futura debe hacerse mediante una estrategia segura y documentada para migraciones ya ejecutadas.

RESULTADO Y CIERRE DE LA ETAPA 1
La auditorÃ­a de base de datos quedÃ³ cerrada como diagnÃ³stico.
La estructura principal estÃ¡ presente y cubre los mÃ³dulos previstos. No se encontrÃ³ motivo para reconstruir la base desde cero.
Se documentaron los riesgos y pendientes:
- Inconsistencia de contenido/nombre de migraciones roles y usuario_roles.
- Coexistencia de users y usuarios, con passkeys apuntando a users.
- Seeder y modelo heredados que deben revisarse.
- Ausencia de CHECK para validar cantidades, precios, stocks y otros lÃ­mites.
- DecisiÃ³n pendiente sobre carrito activo Ãºnico por usuario.
- DecisiÃ³n pendiente sobre eliminaciÃ³n de productos presentes en carritos.
- Revisar Ã­ndices segÃºn consultas reales durante optimizaciÃ³n.
No se modificÃ³ la estructura ni los datos durante esta auditorÃ­a.

ESTADO ACTUAL Y PUNTO EXACTO DE CONTINUACIÃ“N

ETAPA 1. AuditorÃ­a de base de datos:
CERRADA como diagnÃ³stico. Las anomalÃ­as y decisiones pendientes quedaron documentadas.

ETAPA 2. AuditorÃ­a de modelos Eloquent:
INICIADA, pero todavÃ­a no se ha revisado el contenido de los modelos en esta etapa.

Actividad 2.1: modelos de usuarios y roles.
Pendiente de ejecutar y analizar el siguiente bloque de lectura:
- app/Models/Usuario.php
- app/Models/Rol.php
- app/Models/UsuarioRol.php
- app/Models/User.php

El objetivo serÃ¡ revisar tabla, llave primaria, autoincremento, fillable/guarded, casts, atributos, mÃ©todos, relaciones y compatibilidad con las columnas reales.
DespuÃ©s se continuarÃ¡ con los demÃ¡s modelos, sin adelantarse a la auditorÃ­a de relaciones ni modificar cÃ³digo durante el diagnÃ³stico.

LISTADO DE MODELOS ENCONTRADOS
Carrito.php
Categoria.php
DetallePedido.php
Favorito.php
HistorialEstadoPedido.php
Inventario.php
Notificacion.php
Pedido.php
PedidoVendedor.php
Producto.php
Rol.php
User.php
Usuario.php
UsuarioRol.php
Vendedor.php

Se observÃ³ que existe el modelo User heredado y no aparece un modelo ItemCarrito, a pesar de que existe la tabla items_carrito. Esto debe investigarse durante la auditorÃ­a de modelos; todavÃ­a no se debe asumir que sea un error.

INSTRUCCIONES PARA CONTINUAR
1. Comenzar indicando expresamente: â€œActividad 2.1 â€” AuditorÃ­a de modelos de usuarios y rolesâ€.
2. No repetir consultas de base de datos ya ejecutadas, salvo que una inconsistencia concreta requiera evidencia nueva.
3. Solicitar Ãºnicamente la lectura de los cuatro modelos indicados en la actividad 2.1.
4. Esperar la salida del usuario antes de analizar o solicitar el siguiente bloque.
5. No modificar archivos ni base de datos durante la auditorÃ­a.
6. No crear commits ni hacer push sin pruebas y autorizaciÃ³n.
7. Registrar cada hallazgo, su evidencia, su clasificaciÃ³n y la etapa en la que debe resolverse.
8. No adelantar dashboard ni interfaces; primero terminar el backend conforme a la hoja de ruta.

## Etapa 7. Notificaciones, eventos comerciales y procesamiento de correos

**Fecha de cierre:** 27 de noviembre de 2026  
**Estado:** Validada tÃ©cnicamente  
**Resultado de pruebas:** 145 aprobadas, 13 omitidas, 0 fallidas y 370 aserciones.

### 1. Objetivo

Implementar y consolidar el sistema de notificaciones de TecnoMercado, integrÃ¡ndolo con los principales eventos comerciales del backend. TambiÃ©n incorporar el envÃ­o de correos mediante trabajos en cola, el vencimiento automÃ¡tico de solicitudes de vendedores y el sistema de incidencias y sanciones correspondiente.

### 2. Sistema centralizado de notificaciones

Se implementÃ³ `NotificacionService` como punto central para administrar las notificaciones de los usuarios.

Sus operaciones incluyen:

- Registrar notificaciones asociadas al usuario destinatario.
- Consultar las notificaciones de un usuario, ordenadas por fecha y con lÃ­mite configurable.
- Marcar una notificaciÃ³n propia como leÃ­da.
- Marcar todas las notificaciones propias como leÃ­das.
- Consultar la cantidad de notificaciones pendientes de lectura.
- Asociar notificaciones con pedidos de vendedores y detalles especÃ­ficos de los pedidos cuando corresponde.

Se incorporÃ³ el modelo `Notificacion`, con su clave primaria personalizada `id_notificacion` y relaciones con `Usuario`, `PedidoVendedor` y `DetallePedido`. TambiÃ©n se integrÃ³ la relaciÃ³n de notificaciones en el modelo `Usuario`.

Las operaciones de consulta y lectura mantienen el alcance del usuario propietario, evitando que un usuario administre las notificaciones de otra cuenta.

### 3. IntegraciÃ³n con los eventos comerciales

Se integraron notificaciones en los principales flujos del sistema:

- **GeneraciÃ³n de pedidos:** aviso al comprador y a cada vendedor involucrado en la solicitud.
- **Respuesta del vendedor:** aviso al comprador cuando el vendedor acepta o rechaza un producto.
- **Vencimiento de solicitudes:** aviso al comprador cuando una solicitud vence y se procesa automÃ¡ticamente.
- **ReactivaciÃ³n de publicaciones:** aviso al vendedor cuando una publicaciÃ³n pausada por vencimiento se reactiva automÃ¡ticamente.
- **Amonestaciones y sanciones:** avisos al vendedor cuando alcanza los niveles de advertencia, suspensiÃ³n o inhabilitaciÃ³n permanente.

Las notificaciones relacionadas con las respuestas de los vendedores incluyen la referencia a la solicitud y al detalle correspondiente.

### 4. Procesamiento de correos mediante trabajos en cola

Se implementÃ³ el trabajo `EnviarCorreoNotificacion`, que procesa el envÃ­o de correos asociados a las notificaciones.

Se configuraron los siguientes mecanismos:

- Cuatro intentos de ejecuciÃ³n.
- Intervalos de reintento de 60, 300 y 900 segundos.
- Tiempo mÃ¡ximo de ejecuciÃ³n de 60 segundos.
- Registro de errores cuando se agotan los intentos.
- Registro de advertencias cuando la notificaciÃ³n relacionada ya no existe.
- Despacho despuÃ©s de confirmar la transacciÃ³n mediante `afterCommit()`.

TambiÃ©n se creÃ³ `CorreoNotificacion` y la plantilla HTML `resources/views/emails/notificaciones/general.blade.php`.

En el entorno de desarrollo se conserva `QUEUE_CONNECTION=database` y `MAIL_MAILER=log`, lo que permite probar el procesamiento sin realizar envÃ­os reales a direcciones externas.

### 5. Vencimiento automÃ¡tico de solicitudes e incidencias de vendedores

Se implementÃ³ `VencimientoPedidoService` para procesar solicitudes de vendedores que superan el plazo de respuesta establecido.

El proceso contempla:

- Identificar y bloquear solicitudes vencidas que todavÃ­a tengan detalles pendientes.
- Evitar procesar dos veces una misma solicitud vencida.
- Rechazar automÃ¡ticamente los detalles pendientes.
- Liberar las unidades reservadas del inventario sin reducir el stock fÃ­sico.
- Registrar las respuestas y los cambios de estado correspondientes.
- Actualizar el estado general de la solicitud y del pedido.
- Notificar al comprador.
- Registrar una incidencia por solicitud vencida, evitando duplicados.

### 6. Sistema de amonestaciones y sanciones

Se integrÃ³ el esquema de sanciones acordado para vendedores:

- Se manejan tres ciclos de nueve incidencias, para un mÃ¡ximo de 27 incidencias.
- En cada ciclo, las incidencias 3, 6 y 9 generan la primera, segunda y tercera amonestaciÃ³n, respectivamente.
- Al completar nueve incidencias en el primer ciclo, se aplica una suspensiÃ³n de la capacidad de vender durante 15 dÃ­as.
- Al completar nueve incidencias adicionales en el segundo ciclo, se aplica nuevamente una suspensiÃ³n de 15 dÃ­as.
- Al completar las 27 incidencias del tercer ciclo, se inhabilita permanentemente el perfil de vendedor y se retira el rol de vendedor.

Las sanciones conservan su historial y los contadores de incidencias. La inhabilitaciÃ³n comercial no elimina la cuenta de comprador ni impide conservar el historial de operaciones.

Se incorporaron las estructuras de persistencia necesarias para registrar incidencias, sanciones y periodos de pausa de publicaciones.

### 7. ReactivaciÃ³n automÃ¡tica de publicaciones

Se implementÃ³ `ReactivacionPublicacionService` para reactivar publicaciones cuyo periodo de pausa haya vencido.

La operaciÃ³n se realiza dentro de una transacciÃ³n, bloquea el producto durante el procesamiento, actualiza su estado y registra una notificaciÃ³n al vendedor. Las pruebas verifican que la reactivaciÃ³n y la notificaciÃ³n no se dupliquen.

### 8. Pruebas y correcciones de integraciÃ³n

Se agregaron pruebas para los servicios de notificaciones, vencimiento de pedidos, reactivaciÃ³n de publicaciones y envÃ­o de correos.

TambiÃ©n se corrigieron dos problemas detectados durante la validaciÃ³n integral:

- `DashboardTest` utilizaba el modelo predeterminado `User`, aunque la autenticaciÃ³n del proyecto utiliza el modelo personalizado `Usuario`. Se ajustÃ³ la prueba para utilizar `UsuarioFactory`, sin debilitar el middleware de cuentas activas.
- `RespuestaVendedorServiceTest` comprobaba cantidades globales de notificaciones que dejaron de ser vÃ¡lidas despuÃ©s de integrar nuevos eventos. Se ajustaron las aserciones para comprobar la notificaciÃ³n `producto_aceptado` del comprador correspondiente.

### 9. Resultado de validaciÃ³n

Se ejecutaron las pruebas focalizadas de los archivos corregidos:

| Prueba | Resultado |
|---|---:|
| `DashboardTest` | 2 aprobadas |
| `RespuestaVendedorServiceTest` | 7 aprobadas |

Posteriormente se ejecutÃ³ la suite completa del proyecto:

| Resultado integral | Cantidad |
|---|---:|
| Pruebas aprobadas | 145 |
| Pruebas omitidas | 13 |
| Pruebas fallidas | 0 |
| Aserciones | 370 |
| DuraciÃ³n | 11.75 segundos |

Las 13 pruebas omitidas corresponden a funcionalidades de verificaciÃ³n de correo y autenticaciÃ³n de dos factores que no estÃ¡n habilitadas en la configuraciÃ³n actual de Fortify.

TambiÃ©n se ejecutÃ³ `git diff --check`, sin errores. Se mostrÃ³ Ãºnicamente una advertencia de normalizaciÃ³n de finales de lÃ­nea CRLF/LF en `RespuestaVendedorServiceTest.php`.

### 10. ConclusiÃ³n

La Etapa 7 queda **validada tÃ©cnicamente**. El backend cuenta con un servicio centralizado de notificaciones, integraciÃ³n con eventos comerciales, procesamiento de correos mediante trabajos en cola, vencimiento automÃ¡tico de solicitudes, registro de incidencias, aplicaciÃ³n de sanciones y reactivaciÃ³n automÃ¡tica de publicaciones.

La suite completa terminÃ³ con 145 pruebas aprobadas, 13 omitidas y ninguna fallida.

**Cierre en Git:** la implementaciÃ³n y esta documentaciÃ³n se registran en commits separados y se publican en `origin/main` antes de iniciar la Etapa 8.
```

## ARCHIVO: reporte_de_avance_sincronizacion_y_autenticacion.md
```php
# Reporte de Avance: SincronizaciÃ³n del Repositorio y AdaptaciÃ³n de la AutenticaciÃ³n

**Proyecto:** TecnoMercado  
**TecnologÃ­as:** Laravel 13, Livewire 4, PHP 8.3 y MySQL 8.4  
**Fecha:** 06 de noviembre de 2026  
**Rama activa:** `main`  
**Repositorio:** GitHub - TecnoMercado

---

## 1. Objetivo del avance

Durante esta etapa se continuÃ³ con la preparaciÃ³n del proyecto TecnoMercado y la adaptaciÃ³n de los mecanismos de autenticaciÃ³n de Laravel Fortify a la estructura personalizada de la base de datos.

El objetivo principal es utilizar la tabla `usuarios` y el modelo `Usuario` como base para el registro, inicio de sesiÃ³n y recuperaciÃ³n de contraseÃ±as, evitando depender de la estructura predeterminada de Laravel (`users`).

TambiÃ©n se documentaron las actividades de sincronizaciÃ³n del repositorio y las modificaciones realizadas durante esta etapa.

## 2. SincronizaciÃ³n y organizaciÃ³n del repositorio

Se continuÃ³ trabajando sobre la rama `main` del repositorio de GitHub.

Entre las actividades realizadas anteriormente se encuentran:

- IncorporaciÃ³n de la documentaciÃ³n de los modelos Eloquent.
- VerificaciÃ³n del archivo `.gitignore`.
- ProtecciÃ³n del archivo `.env`, que contiene las credenciales locales.
- ConservaciÃ³n de `.env.example` como plantilla de configuraciÃ³n.
- ExclusiÃ³n de dependencias y archivos generados automÃ¡ticamente, como `vendor/`, `node_modules/` y `public/build/`.
- IncorporaciÃ³n de la estructura base de Laravel y Livewire al repositorio.

### Commits relacionados

| Commit | DescripciÃ³n |
|---|---|
| `74354d9` | Agregar migraciones de la base de datos. |
| `c39c351` | Documentar el avance y la configuraciÃ³n de la base de datos. |
| `408a173` | Crear modelos Eloquent y documentar su implementaciÃ³n. |
| `ac588ca` | Ampliar la explicaciÃ³n de los modelos Eloquent. |
| `8b41e1a` | Agregar la estructura base de Laravel y Livewire. |

## 3. AdaptaciÃ³n de la autenticaciÃ³n

### 3.1. Diferencias entre Laravel y TecnoMercado

Laravel utiliza por defecto una estructura de autenticaciÃ³n basada en una tabla `users` y un modelo `User`.

Sin embargo, TecnoMercado utiliza una estructura personalizada:

| Elemento | Estructura predeterminada | Estructura de TecnoMercado |
|---|---|---|
| Tabla | `users` | `usuarios` |
| Modelo | `App\Models\User` | `App\Models\Usuario` |
| Llave primaria | `id` | `id_usuario` |
| Correo | `email` | `correo` |
| ContraseÃ±a almacenada | `password` | `contrasena` |
| VerificaciÃ³n de correo | `email_verified_at` | `correo_verificado_en` |

Por esta razÃ³n, fue necesario adaptar el modelo y las configuraciones de autenticaciÃ³n para que Laravel pueda trabajar con la estructura existente.

### 3.2. AdaptaciÃ³n del modelo Usuario

Se modificÃ³ `app/Models/Usuario.php` para que el modelo pueda participar en el sistema de autenticaciÃ³n de Laravel.

Los cambios incluyen:

- Extender la clase `Authenticatable`.
- Establecer `usuarios` como tabla correspondiente.
- Definir `id_usuario` como llave primaria.
- Configurar los campos permitidos para asignaciÃ³n masiva.
- Ocultar `contrasena` al serializar el modelo.
- Configurar la conversiÃ³n de `contrasena` mediante hash.
- Configurar `correo_verificado_en` como fecha.
- Configurar `activo` como valor booleano.
- Sobrescribir `getAuthPasswordName()` para indicar que el campo de contraseÃ±a almacenada es `contrasena`.

### 3.3. ConfiguraciÃ³n de autenticaciÃ³n

Se modificÃ³ `config/auth.php` para utilizar `Usuario::class` como modelo del proveedor Eloquent.

Se conservÃ³ el identificador `users` del proveedor, ya que otras configuraciones de Laravel Fortify hacen referencia a dicho proveedor. Esto no significa que se utilice la tabla `users`; el modelo configurado apunta a `usuarios`.

### 3.4. AdaptaciÃ³n de las reglas de validaciÃ³n

Se modificÃ³ `app/Concerns/ProfileValidationRules.php`.

Ahora se validan los campos:

- `nombre`, con una longitud mÃ¡xima de 100 caracteres.
- `apellidos`, con una longitud mÃ¡xima de 150 caracteres.
- `correo`, con formato de correo electrÃ³nico y longitud mÃ¡xima de 255 caracteres.

TambiÃ©n se configurÃ³ la validaciÃ³n de unicidad del correo directamente sobre la columna `correo` de la tabla `usuarios`, utilizando `id_usuario` para excluir al usuario correspondiente cuando se realizan validaciones de actualizaciÃ³n.

### 3.5. AdaptaciÃ³n del registro de usuarios

Se modificÃ³ `app/Actions/Fortify/CreateNewUser.php` para utilizar el modelo `Usuario`.

El registro ahora contempla los siguientes campos:

- `nombre`
- `apellidos`
- `correo`
- `contrasena`
- `activo`

El campo `activo` se establece inicialmente en `true`.

### 3.6. AdaptaciÃ³n del restablecimiento de contraseÃ±as

Se modificÃ³ `app/Actions/Fortify/ResetUserPassword.php` para trabajar con el modelo `Usuario` y actualizar el campo `contrasena`.

La contraseÃ±a se procesa mediante el mecanismo de hash configurado en el modelo.

### 3.7. ConfiguraciÃ³n de Laravel Fortify

Se modificÃ³ `config/fortify.php` para establecer:

- `correo` como identificador de inicio de sesiÃ³n.
- `correo` como campo de correo utilizado por Fortify.
- El registro de usuarios como funcionalidad habilitada.
- El restablecimiento de contraseÃ±as como funcionalidad habilitada.

La verificaciÃ³n de correo electrÃ³nico, la autenticaciÃ³n de dos factores y las passkeys permanecen deshabilitadas temporalmente, ya que requieren adaptaciones adicionales.

Se conservaron comentarios como referencia para implementar estas funcionalidades posteriormente.

## 4. AdaptaciÃ³n del formulario de inicio de sesiÃ³n

Se modificÃ³ `resources/views/pages/auth/login.blade.php` para comenzar a adaptar el formulario a la estructura personalizada.

Los cambios realizados incluyen:

- Cambiar el nombre del campo de correo de `email` a `correo`.
- Actualizar la recuperaciÃ³n del valor anterior mediante `old('correo')`.
- Cambiar la etiqueta del campo a Â«Correo electrÃ³nicoÂ».
- Establecer como ejemplo de placeholder `maria.23070008@itsmotul.edu.mx`.

El placeholder funciona como una sugerencia visual: desaparece cuando el usuario comienza a escribir.

El campo de contraseÃ±a conserva `name="password"`, debido a que Fortify utiliza ese identificador durante el proceso de autenticaciÃ³n. La correspondencia con la columna `contrasena` se realiza mediante la configuraciÃ³n del modelo `Usuario`.

La opciÃ³n de recordar sesiÃ³n permanece comentada temporalmente porque la tabla `usuarios` no cuenta actualmente con una columna `remember_token`.

## 5. Comprobaciones realizadas

Se ejecutaron comprobaciones de sintaxis PHP mediante `php -l` en los siguientes archivos:

- `app/Models/Usuario.php`
- `app/Actions/Fortify/CreateNewUser.php`
- `app/Actions/Fortify/ResetUserPassword.php`
- `app/Concerns/ProfileValidationRules.php`
- `config/auth.php`
- `config/fortify.php`

Todos los archivos comprobados reportaron que no presentan errores de sintaxis.

TambiÃ©n se ejecutÃ³:

```powershell
php artisan config:clear
```

El comando permitiÃ³ limpiar la configuraciÃ³n almacenada en cachÃ©.

Estas comprobaciones verifican la sintaxis y la carga de configuraciÃ³n, pero no representan una prueba funcional completa del sistema de autenticaciÃ³n.

## 6. Actividades pendientes

Para continuar con la adaptaciÃ³n se deberÃ¡n realizar las siguientes actividades:

1. Finalizar la adaptaciÃ³n del formulario de inicio de sesiÃ³n.
2. Adaptar el formulario de registro para solicitar `nombre`, `apellidos`, `correo`, `contrasena` y su confirmaciÃ³n.
3. Adaptar el formulario de solicitud de recuperaciÃ³n de contraseÃ±a.
4. Adaptar el formulario de restablecimiento de contraseÃ±a.
5. Revisar la configuraciÃ³n del proveedor de recuperaciÃ³n de contraseÃ±as y su compatibilidad con el campo `correo`.
6. Revisar la asignaciÃ³n del rol inicial correspondiente al nuevo usuario en `usuario_roles`.
7. Verificar que el inicio de sesiÃ³n utilice correctamente el modelo `Usuario`.
8. Realizar pruebas funcionales de registro, inicio de sesiÃ³n y recuperaciÃ³n de contraseÃ±a.
9. Revisar la compatibilidad de las demÃ¡s funciones del starter kit con la estructura personalizada.

## 7. ConclusiÃ³n

Durante esta etapa se avanzÃ³ en la integraciÃ³n de Laravel Fortify con la estructura de usuarios de TecnoMercado.

Se adaptaron el modelo `Usuario`, la configuraciÃ³n de autenticaciÃ³n, las reglas de validaciÃ³n, las acciones de registro y restablecimiento de contraseÃ±as, asÃ­ como una parte del formulario de inicio de sesiÃ³n.

La adaptaciÃ³n todavÃ­a se encuentra en desarrollo. Aunque se verificÃ³ la sintaxis de los archivos PHP modificados y se limpiÃ³ la configuraciÃ³n almacenada en cachÃ©, aÃºn es necesario completar los formularios y realizar pruebas funcionales para confirmar el correcto funcionamiento de la autenticaciÃ³n.

Las modificaciones realizadas mantienen la estructura existente de la base de datos y no requieren alterar las migraciones que ya fueron ejecutadas.
```

## ARCHIVO: Reporte_Etapa_8_Autenticacion_Autorizacion.md
```php
# Etapa 8. AutenticaciÃ³n y autorizaciÃ³n

## 1. Objetivo

Consolidar la autenticaciÃ³n y autorizaciÃ³n del backend de TecnoMercado, verificando que cada usuario pueda realizar Ãºnicamente las operaciones permitidas por su cuenta, sus roles y la propiedad de los recursos.

Se priorizÃ³ la protecciÃ³n en los servicios existentes y las Policies de Laravel, sin anticipar la creaciÃ³n de controladores ni rutas comerciales que corresponden a etapas posteriores.

## 2. AutenticaciÃ³n con el modelo Usuario

Se verificÃ³ la configuraciÃ³n de autenticaciÃ³n personalizada del proyecto:

- El modelo autenticable es `App\Models\Usuario`.
- El inicio de sesiÃ³n utiliza el campo `correo`.
- La contraseÃ±a se verifica contra el atributo `contrasena` mediante `Hash::check`.
- Se rechaza el acceso de cuentas inexistentes, inactivas o eliminadas.
- Se conserva el mecanismo de recordar sesiÃ³n mediante `remember_token`.
- Se mantiene la limitaciÃ³n de intentos de inicio de sesiÃ³n.
- El registro pÃºblico asigna el rol comprador y no permite asignar el rol administrador.

Se verificÃ³ tambiÃ©n el funcionamiento del cierre de sesiÃ³n, la protecciÃ³n del dashboard y la configuraciÃ³n de Fortify.

La verificaciÃ³n de correo electrÃ³nico y la autenticaciÃ³n de dos factores permanecen deshabilitadas en la configuraciÃ³n actual.

## 3. Middleware y protecciÃ³n de cuentas

Se revisaron los mecanismos de protecciÃ³n de rutas y sesiones:

- `VerificarCuentaActiva` comprueba que la cuenta autenticada continÃºe activa y no haya sido eliminada.
- Cuando una cuenta deja de cumplir estas condiciones, se cierra su sesiÃ³n y se invalida el estado correspondiente.
- `VerificarRol` permite restringir el acceso de acuerdo con los roles autorizados.
- Los alias de middleware se encuentran registrados en `bootstrap/app.php`.

Las pruebas confirmaron que las cuentas inactivas y eliminadas no pueden utilizar las operaciones protegidas.

## 4. Policies de autorizaciÃ³n

Se revisaron y validaron las siguientes Policies:

**PedidoPolicy**

- Permite consultar los pedidos de acuerdo con la propiedad del comprador y los permisos administrativos de consulta.
- Restringe la creaciÃ³n de pedidos a usuarios activos con rol comprador.

**PedidoVendedorPolicy**

- Restringe la consulta de solicitudes de acuerdo con el rol y la propiedad del vendedor.
- Permite modificar solicitudes Ãºnicamente al vendedor propietario que pueda operar comercialmente.
- Bloquea las operaciones de vendedores suspendidos, perfiles inactivos e inhabilitados permanentemente.

**ProductoPolicy**

- Restringe la administraciÃ³n de productos al vendedor propietario.
- Comprueba que el perfil comercial pueda operar.
- Permite las consultas administrativas previstas sin conceder automÃ¡ticamente permisos de modificaciÃ³n.

Se verificÃ³ el registro y reconocimiento de las Policies mediante el sistema de autorizaciÃ³n de Laravel.

## 5. IntegraciÃ³n de autorizaciÃ³n en los servicios

Se confirmÃ³ que `PedidoService` aplica `PedidoPolicy` al generar pedidos.

TambiÃ©n se verificÃ³ que `ProductoService` aplica `ProductoPolicy` en las operaciones de creaciÃ³n, actualizaciÃ³n, desactivaciÃ³n, reactivaciÃ³n y eliminaciÃ³n.

Se corrigiÃ³ `RespuestaVendedorService`, que anteriormente comprobaba manualmente la propiedad y el estado de la cuenta, pero no aplicaba `PedidoVendedorPolicy`.

La integraciÃ³n utiliza el usuario recuperado de la base de datos y el vendedor bloqueado dentro de la transacciÃ³n. Se establece la relaciÃ³n del vendedor en la solicitud y se ejecuta la autorizaciÃ³n de la operaciÃ³n `update`.

Con ello, la respuesta de solicitudes queda protegida tambiÃ©n frente a vendedores suspendidos e inhabilitados permanentemente, conservando las comprobaciones existentes y el procesamiento transaccional.

## 6. Alcance de la autorizaciÃ³n en los demÃ¡s servicios

Se revisaron los servicios existentes para determinar si requerÃ­an cambios adicionales:

- `CarritoService` y `FavoritoService` operan sobre las relaciones del usuario y comprueban el estado activo de la cuenta.
- `InventarioService` limita las operaciones a productos del propio vendedor y perfiles activos. No se agregÃ³ una restricciÃ³n por suspensiÃ³n comercial porque no existe una regla de negocio que prohÃ­ba el mantenimiento del inventario durante ese periodo.
- `CategoriaService` no recibe actualmente un usuario responsable. Su autorizaciÃ³n administrativa se integrarÃ¡ cuando se implementen los endpoints o componentes que permitan acceder a esas operaciones.
- Los procesos automÃ¡ticos de vencimiento y reactivaciÃ³n no representan acciones iniciadas directamente por usuarios.

La inspecciÃ³n confirmÃ³ que las rutas comerciales y los controladores comerciales propios todavÃ­a no estÃ¡n implementados. Por tanto, las Policies de consulta se conectarÃ¡n a sus respectivos endpoints o componentes cuando se desarrollen esas funcionalidades.

No se crearon rutas ni controladores anticipadamente.

## 7. Pruebas de autenticaciÃ³n y autorizaciÃ³n

Se incorporaron pruebas para comprobar el comportamiento de autenticaciÃ³n y los permisos de cada tipo de usuario.

Entre los escenarios validados se encuentran:

- Inicio de sesiÃ³n correcto e incorrecto.
- Rechazo de cuentas inexistentes, inactivas o eliminadas.
- Cierre de sesiÃ³n y recordar sesiÃ³n.
- ProtecciÃ³n del dashboard.
- Registro pÃºblico con rol comprador.
- Restricciones de acceso por propiedad y rol.
- Restricciones para vendedores suspendidos.
- Restricciones para perfiles comerciales inactivos.
- Restricciones para vendedores inhabilitados permanentemente.
- Permisos administrativos de consulta sin autorizaciÃ³n automÃ¡tica para modificar recursos.

Se agregaron dos pruebas especÃ­ficas para verificar que un vendedor suspendido o inhabilitado permanentemente no pueda actualizar solicitudes propias.

## 8. Resultado de validaciÃ³n

Las validaciones focalizadas de la integraciÃ³n final fueron:

| Prueba | Resultado |
|---|---:|
| `AutorizacionPoliciesTest` | 11 aprobadas |
| `RespuestaVendedorServiceTest` | 7 aprobadas |
| Total focalizado | 18 aprobadas |
| Aserciones focalizadas | 62 |
| Errores | 0 |

Posteriormente se ejecutÃ³ la suite integral del proyecto:

| Resultado integral | Cantidad |
|---|---:|
| Pruebas aprobadas | 165 |
| Pruebas omitidas | 13 |
| Pruebas fallidas | 0 |
| Aserciones | 434 |
| DuraciÃ³n | 13.04 segundos |

Las 13 pruebas omitidas corresponden a funcionalidades de verificaciÃ³n de correo electrÃ³nico y autenticaciÃ³n de dos factores que no estÃ¡n habilitadas en la configuraciÃ³n actual de Fortify.

La suite integral finalizÃ³ correctamente, sin pruebas fallidas.

## 9. ConclusiÃ³n

La Etapa 8 queda validada tÃ©cnicamente. El backend cuenta con autenticaciÃ³n personalizada mediante el modelo `Usuario`, protecciÃ³n de cuentas, middleware de roles, Policies para pedidos, solicitudes y productos, e integraciÃ³n de las reglas de autorizaciÃ³n en los servicios comerciales existentes.

TambiÃ©n se corrigiÃ³ la falta de aplicaciÃ³n de `PedidoVendedorPolicy` en `RespuestaVendedorService`, y se verificaron las restricciones para vendedores suspendidos e inhabilitados permanentemente.

La suite integral terminÃ³ con 165 pruebas aprobadas, 13 omitidas, ninguna fallida y 434 aserciones.

**Estado: Etapa 8 terminada y validada tÃ©cnicamente.** La siguiente etapa queda pendiente de confirmaciÃ³n antes de comenzar su implementaciÃ³n.

```

## ARCHIVO: REPORTE_PUNTO_5_IMPLEMENTACION_BACKEND.md
```php
# REPORTE DE AVANCE â€“ PUNTO 5: IMPLEMENTACIÃ“N DE SERVICIOS Y OPERACIONES DEL BACKEND

**Proyecto:** TecnoMercado  
**Carrera:** IngenierÃ­a en Sistemas Computacionales  
**InstituciÃ³n:** Instituto TecnolÃ³gico Superior de Motul  
**Etapa:** Desarrollo del backend  
**Punto:** 5. ImplementaciÃ³n de servicios y operaciones del backend  
**Fecha de finalizaciÃ³n:** 18 de noviembre de 2026  
**Estado:** COMPLETADO

---

## 1. IntroducciÃ³n

Durante el desarrollo del punto 5 del proyecto TecnoMercado se llevÃ³ a cabo la implementaciÃ³n de los servicios encargados de gestionar las principales operaciones y reglas de negocio de la aplicaciÃ³n.

El objetivo de esta actividad fue centralizar la lÃ³gica del backend en clases de servicio, evitando concentrar las operaciones directamente en los controladores y facilitando la reutilizaciÃ³n, mantenimiento y comprobaciÃ³n de las funcionalidades.

Se trabajÃ³ con Laravel 13, PHP 8.5 y MySQL 8.4, utilizando Eloquent ORM para la interacciÃ³n con la base de datos y transacciones para proteger las operaciones que requieren consistencia.

La implementaciÃ³n se realizÃ³ considerando la estructura existente de la base de datos y respetando las reglas de negocio definidas para TecnoMercado.

## 2. Objetivo

Implementar los servicios del backend necesarios para administrar usuarios, vendedores, categorÃ­as, productos, inventario, favoritos, carrito de compras, pedidos y respuestas de los vendedores.

Asimismo, integrar las operaciones entre estos mÃ³dulos, establecer las reglas de negocio correspondientes y desarrollar pruebas automatizadas para comprobar su funcionamiento.

## 3. Servicios implementados

Se desarrollaron nueve servicios principales:

| N.Âº | Servicio                   | Responsabilidad                                                                                |
| --- | -------------------------- | ---------------------------------------------------------------------------------------------- |
| 1   | `UsuarioService`           | GestiÃ³n de operaciones de usuarios y asignaciÃ³n de roles conforme a las reglas del sistema.    |
| 2   | `VendedorService`          | ConversiÃ³n de usuarios en vendedores y administraciÃ³n de su perfil.                            |
| 3   | `CategoriaService`         | GestiÃ³n de categorÃ­as y sus operaciones correspondientes.                                      |
| 4   | `ProductoService`          | CreaciÃ³n y administraciÃ³n de productos, incluyendo su inventario inicial.                      |
| 5   | `InventarioService`        | Control de existencias fÃ­sicas, reservas y disponibilidad de productos.                        |
| 6   | `FavoritoService`          | AdministraciÃ³n de los productos favoritos de los usuarios.                                     |
| 7   | `CarritoService`           | AdministraciÃ³n del carrito permanente y sus productos.                                         |
| 8   | `PedidoService`            | GeneraciÃ³n de pedidos a partir del carrito y reserva de inventario.                            |
| 9   | `RespuestaVendedorService` | Procesamiento de las respuestas individuales de los vendedores ante las solicitudes de pedido. |

TambiÃ©n se realizaron modificaciones en los modelos relacionados con estas operaciones para incorporar atributos, relaciones y comportamientos necesarios.

## 4. Funcionalidades desarrolladas

### 4.1. GestiÃ³n de usuarios y vendedores

Se implementaron operaciones para administrar usuarios y perfiles de vendedor.

Se respetaron las siguientes reglas:

- El registro pÃºblico asigna Ãºnicamente el rol de comprador.
- El rol de administrador no puede obtenerse mediante el registro pÃºblico.
- Un comprador puede convertirse posteriormente en vendedor.
- La conversiÃ³n a vendedor no elimina su capacidad de operar como comprador.
- El perfil de vendedor puede desactivarse y reactivarse sin eliminar la cuenta ni su historial.

### 4.2. GestiÃ³n de categorÃ­as y productos

Se implementaron servicios para administrar las categorÃ­as y los productos publicados en la plataforma.

La creaciÃ³n de productos contempla la generaciÃ³n de su registro de inventario correspondiente dentro de una transacciÃ³n.

Se consideraron los siguientes datos para la creaciÃ³n de productos:

- CategorÃ­a.
- Nombre.
- DescripciÃ³n.
- Precio.
- Existencia fÃ­sica inicial.

El inventario inicial comienza con cero unidades reservadas.

### 4.3. Control de inventario

Se implementÃ³ la lÃ³gica para mantener la consistencia de las existencias.

Se estableciÃ³ la siguiente regla:

**Stock disponible = Stock fÃ­sico âˆ’ Stock reservado**

Las operaciones de inventario deben respetar estas condiciones:

- El stock fÃ­sico no puede ser negativo.
- El stock reservado no puede ser negativo.
- El stock reservado no puede superar al stock fÃ­sico.
- Las reservas se realizan durante la generaciÃ³n del pedido.
- Las reservas no disminuyen inmediatamente las existencias fÃ­sicas.

### 4.4. Carrito de compras

Se implementÃ³ la administraciÃ³n del carrito de compras considerando que cada usuario mantiene un carrito permanente.

Entre las operaciones contempladas se encuentran:

- Agregar productos.
- Consultar el contenido del carrito.
- Actualizar cantidades.
- Eliminar productos.
- Validar la disponibilidad correspondiente.

Agregar productos al carrito no reserva inventario.

Cuando se genera un pedido, los productos correspondientes se procesan y los elementos del carrito se eliminan, conservando el registro del carrito permanente.

### 4.5. GeneraciÃ³n de pedidos

Se desarrollÃ³ `PedidoService` para generar pedidos a partir del carrito del comprador.

El proceso contempla:

1. Identificar los productos incluidos en el carrito.
2. Validar las condiciones necesarias para generar el pedido.
3. Agrupar los productos de acuerdo con sus respectivos vendedores.
4. Crear el registro del pedido.
5. Generar las solicitudes correspondientes para cada vendedor.
6. Crear los detalles de los pedidos.
7. Reservar las cantidades correspondientes del inventario.
8. Vaciar los elementos del carrito sin eliminar el carrito permanente.
9. Retornar el pedido con sus relaciones necesarias.

Las operaciones se realizan mediante transacciones para evitar registros incompletos cuando ocurre un error durante el proceso.

### 4.6. Respuestas individuales de los vendedores

Se implementÃ³ `RespuestaVendedorService` para procesar las respuestas de los vendedores sobre los productos incluidos en las solicitudes de pedido.

Cada vendedor puede responder de manera independiente sobre los productos que le corresponden.

Se contemplaron los siguientes escenarios:

- Aceptar un producto disponible.
- Rechazar un producto disponible indicando el motivo.
- Indicar que un producto ya no estÃ¡ disponible.
- Rechazar un producto que no estÃ¡ disponible.
- Decidir si se debe desactivar la publicaciÃ³n del producto.
- Proporcionar una justificaciÃ³n cuando se decide mantener publicada una oferta que no estÃ¡ disponible.

TambiÃ©n se incorporaron controles para impedir respuestas duplicadas y respuestas de usuarios que no sean responsables de atender la solicitud.

### 4.7. ActualizaciÃ³n del inventario despuÃ©s de la respuesta

Se establecieron las siguientes operaciones:

| Respuesta del vendedor | Stock fÃ­sico | Stock reservado |
| ---------------------- | -----------: | --------------: |
| Acepta el producto     |    Disminuye |       Disminuye |
| Rechaza el producto    |  Se conserva |       Disminuye |

De esta manera, cuando el vendedor acepta, las unidades reservadas se descuentan de las existencias fÃ­sicas. Cuando rechaza, Ãºnicamente se libera la reserva.

Si el producto no estÃ¡ disponible y el vendedor decide dar de baja su publicaciÃ³n, el producto se marca como inactivo.

### 4.8. Historial y notificaciones

Se incorporÃ³ el registro histÃ³rico de las respuestas de los vendedores.

Se creÃ³ la tabla `historial_respuestas_producto`, destinada a conservar informaciÃ³n como:

- Detalle del pedido relacionado.
- Usuario responsable de la respuesta.
- Estado anterior y nuevo.
- Disponibilidad del producto.
- Motivo de la respuesta.
- DecisiÃ³n de dar de baja la publicaciÃ³n.
- JustificaciÃ³n para mantener la publicaciÃ³n.
- Fecha de respuesta.

TambiÃ©n se modificÃ³ la estructura de notificaciones para permitir relacionar una notificaciÃ³n con el detalle del pedido correspondiente.

El comprador recibe notificaciones individuales cuando cada vendedor responde. No se genera una notificaciÃ³n de respuesta pendiente para el comprador.

## 5. Cambios realizados en la base de datos

Para soportar el flujo de respuestas de los vendedores se creÃ³ y ejecutÃ³ la siguiente migraciÃ³n:

`2026_11_18_143133_add_responses_to_order_details_and_notifications.php`

La migraciÃ³n incorporÃ³ los siguientes cambios:

### Tabla `detalles_pedido`

Se agregaron los campos:

- `estado_respuesta`
- `disponibilidad_producto`
- `motivo_respuesta`
- `dar_de_baja_publicacion`
- `justificacion_publicacion`
- `fecha_respuesta`

### Nueva tabla `historial_respuestas_producto`

Se creÃ³ una tabla para conservar el historial de las respuestas de los vendedores, incluyendo sus relaciones con los detalles de pedido y los usuarios responsables.

### Tabla `notificaciones`

Se agregÃ³ el campo nullable `id_detalle_pedido`, junto con su relaciÃ³n correspondiente, para asociar las notificaciones con los detalles de pedido.

La migraciÃ³n se ejecutÃ³ correctamente y quedÃ³ registrada como aplicada.

**Importante:** se conservÃ³ la base de datos existente `tecnomercado_laravel`. No se reconstruyeron las tablas ni se utilizÃ³ `migrate:fresh`.

## 6. Pruebas automatizadas

Se desarrollaron pruebas automatizadas para comprobar el funcionamiento de los servicios y sus reglas de negocio.

Se incorporaron pruebas relacionadas con:

- Usuarios.
- Vendedores.
- CategorÃ­as.
- Productos.
- Inventario.
- Favoritos.
- Carrito.
- Pedidos.
- Respuestas de vendedores.
- AutenticaciÃ³n.
- ActualizaciÃ³n del perfil.

TambiÃ©n se realizaron ajustes en las pruebas de autenticaciÃ³n y configuraciÃ³n de Pest para trabajar con transacciones sobre la base de datos MySQL de pruebas, evitando depender de SQLite, cuyo controlador no se encontraba disponible en el entorno utilizado.

### 6.1. Resultado de la suite completa

La ejecuciÃ³n final de las pruebas automatizadas presentÃ³ el siguiente resultado:

| Indicador         | Resultado |
| ----------------- | --------: |
| Pruebas aprobadas |       128 |
| Pruebas omitidas  |        13 |
| Pruebas fallidas  |         0 |
| Aserciones        |       279 |

**Resultado:** la suite completa terminÃ³ sin pruebas fallidas.

Las 13 pruebas omitidas se mantienen identificadas como omitidas y no se contabilizan como pruebas aprobadas.

## 7. Archivos incorporados y modificados

El conjunto de cambios publicado incluyÃ³:

- Servicios de negocio.
- Modelos y relaciones de Eloquent.
- MigraciÃ³n para respuestas de vendedores.
- Seeder de roles.
- Ajustes en el registro de usuarios.
- Pruebas automatizadas de servicios.
- Ajustes en pruebas de autenticaciÃ³n y perfil.
- ConfiguraciÃ³n de pruebas.

En total, el commit de esta unidad incorporÃ³ cambios en **34 archivos**, con **5,013 lÃ­neas aÃ±adidas y 37 eliminadas**.

## 8. PublicaciÃ³n en GitHub

Una vez finalizada la implementaciÃ³n y comprobadas las pruebas, se prepararon los cambios y se creÃ³ un commit para registrar el avance.

**Datos del commit:**

| Campo                 | Valor                                       |
| --------------------- | ------------------------------------------- |
| Rama                  | `main`                                      |
| Identificador         | `7112aa3`                                   |
| Mensaje               | `Implementa servicios y flujos del backend` |
| Archivos modificados  | 34                                          |
| Inserciones           | 5,013                                       |
| Eliminaciones         | 37                                          |
| Estado de publicaciÃ³n | Exitoso                                     |

El commit se publicÃ³ correctamente en el repositorio:

https://github.com/bacaaaaaaaaaaaaaaaaaaab/TecnoMercado.git

La rama local `main` quedÃ³ sincronizada con `origin/main` y el directorio de trabajo quedÃ³ limpio despuÃ©s de la publicaciÃ³n.

## 9. Resultado obtenido

Con la finalizaciÃ³n de este punto se cuenta con una base de servicios para las principales operaciones del negocio de TecnoMercado.

Los mÃ³dulos de usuarios, vendedores, categorÃ­as, productos, inventario, favoritos, carrito, pedidos y respuestas de vendedores disponen de sus respectivas clases de servicio.

TambiÃ©n se integraron las operaciones relacionadas con la generaciÃ³n de pedidos, reservas de inventario, respuestas independientes de vendedores, historial y notificaciones.

Las pruebas automatizadas permiten comprobar el comportamiento implementado y detectar regresiones durante las siguientes etapas de desarrollo.

## 10. ConclusiÃ³n

El punto 5 permitiÃ³ completar una parte fundamental de la arquitectura del backend de TecnoMercado, centralizando las operaciones del negocio en servicios independientes y estableciendo las reglas necesarias para mantener la consistencia de la informaciÃ³n.

La implementaciÃ³n de los procesos de carrito, pedidos e inventario, junto con el flujo de respuestas de vendedores, representa un avance importante para el funcionamiento de la plataforma como intermediaria entre compradores y vendedores.

La unidad quedÃ³ respaldada mediante pruebas automatizadas y publicada en GitHub.

**Estado final del punto 5: COMPLETADO.**

Las siguientes actividades corresponden a las etapas posteriores del proyecto, particularmente la revisiÃ³n y cierre de validaciones, permisos, seguridad, notificaciones, autenticaciÃ³n, integraciÃ³n y revisiÃ³n tÃ©cnica, antes de iniciar el desarrollo del dashboard y las interfaces del frontend.

```

## ARCHIVO: REPORTE_REVISION_PUNTOS_9_10_20261128_155452.txt
```php

[]
Coincidencias encontradas: 0
ESTADO: NO SE DETECTO EVIDENCIA ESTATICA.

===========================================================================
1. ESTADO GENERAL DEL REPOSITORIO
===========================================================================
Proyecto: C:\Proyectos\TecnoMercadoLaravel
Fecha: 2026-11-28 15:54:56
Archivos analizados: 124
Líneas analizadas: 27750
Rama actual: main
Último commit: 892e66f docs: documenta cierre de etapa 7
Cambios pendientes en Git:
   M app/Services/CarritoService.php
   M app/Services/InventarioService.php
   M app/Services/ProductoService.php
   M app/Services/RespuestaVendedorService.php
   M tests/Feature/Services/PedidoServiceTest.php
  ?? Reporte_Etapa_8_Autenticacion_Autorizacion.md
  ?? app/Services/CarritoService.php.backup_bloqueos_20261128_101132
  ?? app/Services/CarritoService.php.backup_concurrencia_20261128_100000
  ?? contexto_tecnomercado.txt
  ?? tests/Feature/Auth/InicioSesionTest.php
  ?? tests/Feature/Integracion/
  ?? tests/Feature/Policies/

===========================================================================
2. DOCUMENTACION Y PLAN DE LOS PUNTOS 9 Y 10
===========================================================================

[Planes, reportes y documentos relacionados con puntos 9 y 10]
Archivos encontrados: 2
  Reporte_avance_TecnoMercado.md
  app\Services\CarritoService.php.backup_concurrencia_20261128_100000

===========================================================================
3. PUNTO 9 - TRANSACCIONES, CONCURRENCIA Y BLOQUEOS
===========================================================================

Servicio: CarritoService.php
  Archivo encontrado.
  Referencias a transacciones: 4
  Referencias a bloqueos: 5
  Declaraciones DB::transaction: 4
    TX 55: return DB::transaction(function () use (
    TX 114: return DB::transaction(function () use (
    TX 162: return DB::transaction(function () use (
    TX 192: return DB::transaction(function () use ($usuario) {
    LOCK 75: ->lockForUpdate()
    LOCK 123: ->lockForUpdate()
    LOCK 170: ->lockForUpdate()
    LOCK 292: $consulta->lockForUpdate();
    LOCK 339: ->lockForUpdate()

Servicio: InventarioService.php
  Archivo encontrado.
  Referencias a transacciones: 3
  Referencias a bloqueos: 2
  Declaraciones DB::transaction: 3
    TX 62: return DB::transaction(function () use (
    TX 95: return DB::transaction(function () use (
    TX 122: return DB::transaction(function () use (
    LOCK 180: ->lockForUpdate()
    LOCK 185: ->lockForUpdate()

Servicio: PedidoService.php
  Archivo encontrado.
  Referencias a transacciones: 2
  Referencias a bloqueos: 13
  Declaraciones DB::transaction: 2
    TX 40: return DB::transaction(function () use ($comprador) {
    TX 40: $procesada = DB::transaction(function () use ($idSolicitud) {
    LOCK 48: ->lockForUpdate()
    LOCK 66: ->lockForUpdate()
    LOCK 78: ->lockForUpdate()
    LOCK 98: ->lockForUpdate()
    LOCK 116: ->lockForUpdate()
    LOCK 214: ->lockForUpdate()
    LOCK 242: ->lockForUpdate()
    LOCK 43: ->lockForUpdate()
    LOCK 61: ->lockForUpdate()
    LOCK 104: ->lockForUpdate()
    LOCK 197: ->lockForUpdate()
    LOCK 275: ->lockForUpdate()

Servicio: RespuestaVendedorService.php
  Archivo encontrado.
  Referencias a transacciones: 1
  Referencias a bloqueos: 6
  Declaraciones DB::transaction: 1
    TX 98: return DB::transaction(function () use (
    LOCK 111: ->lockForUpdate()
    LOCK 116: ->lockForUpdate()
    LOCK 120: ->lockForUpdate()
    LOCK 125: ->lockForUpdate()
    LOCK 164: ->lockForUpdate()
    LOCK 169: ->lockForUpdate()

Servicio: VencimientoPedidoService.php
  Archivo encontrado.
  Referencias a transacciones: 1
  Referencias a bloqueos: 6
  Declaraciones DB::transaction: 1
    TX 40: $procesada = DB::transaction(function () use ($idSolicitud) {
    LOCK 43: ->lockForUpdate()
    LOCK 61: ->lockForUpdate()
    LOCK 104: ->lockForUpdate()
    LOCK 197: ->lockForUpdate()
    LOCK 275: ->lockForUpdate()
    LOCK 392: ->lockForUpdate()

Servicio: ProductoService.php
  Archivo encontrado.
  Referencias a transacciones: 3
  Referencias a bloqueos: 1
  Declaraciones DB::transaction: 3
    TX 62: return DB::transaction(function () use (
    TX 115: return DB::transaction(function () use (
    TX 196: DB::transaction(function () use ($producto) {
    LOCK 199: ->lockForUpdate()

===========================================================================
4. PUNTO 9 - EVIDENCIA DE PRUEBAS EXISTENTES (SIN EJECUTAR)
===========================================================================

[Pruebas de concurrencia, bloqueos y transacciones]
Archivos encontrados: 2
  tests\Feature\Integracion\BloqueosMySQLTest.php
  tests\Feature\Integracion\ProductoRollbackTest.php

===========================================================================
5. PUNTO 10 - FACTORIES NECESARIAS
===========================================================================

[Factories disponibles]
Archivos encontrados: 2
  database\factories\UserFactory.php
  database\factories\UsuarioFactory.php

===========================================================================
6. PUNTO 10 - PRUEBAS AUTOMATIZADAS POR MODULO
===========================================================================

[Pruebas de servicios]
Archivos encontrados: 29
  tests\Feature\DashboardTest.php
  tests\Feature\ExampleTest.php
  tests\Feature\Auth\AuthenticationTest.php
  tests\Feature\Auth\EmailVerificationTest.php
  tests\Feature\Auth\InicioSesionTest.php
  tests\Feature\Auth\PasswordConfirmationTest.php
  tests\Feature\Auth\PasswordResetTest.php
  tests\Feature\Auth\RegistrationTest.php
  tests\Feature\Auth\TwoFactorChallengeTest.php
  tests\Feature\Integracion\BloqueosMySQLTest.php
  tests\Feature\Integracion\ProductoRollbackTest.php
  tests\Feature\Jobs\EnviarCorreoNotificacionTest.php
  tests\Feature\Policies\AutorizacionPoliciesTest.php
  tests\Feature\Services\CarritoServiceTest.php
  tests\Feature\Services\CategoriaServiceTest.php
  tests\Feature\Services\FavoritoServiceTest.php
  tests\Feature\Services\InventarioServiceTest.php
  tests\Feature\Services\NotificacionServiceTest.php
  tests\Feature\Services\PedidoServiceTest.php
  tests\Feature\Services\ProductoServiceTest.php
  tests\Feature\Services\ReactivacionPublicacionServiceTest.php
  tests\Feature\Services\RespuestaVendedorServiceTest.php
  tests\Feature\Services\UsuarioServiceTest.php
  tests\Feature\Services\VencimientoPedidoServiceTest.php
  tests\Feature\Services\VendedorServiceTest.php
  tests\Feature\Settings\ProfileUpdateTest.php
  tests\Feature\Settings\SecurityTest.php
  tests\Feature\Settings\SeguridadCuentaTest.php
  tests\Unit\ExampleTest.php

[Pruebas de integración]
Archivos encontrados: 0
ESTADO: NO DETECTADO.

===========================================================================
7. PUNTO 10 - MATRIZ DE ROLES Y OPERACIONES
===========================================================================

[Policies existentes]
Archivos encontrados: 3
  app\Policies\PedidoPolicy.php
  app\Policies\PedidoVendedorPolicy.php
  app\Policies\ProductoPolicy.php

===========================================================================
8. PUNTO 10 - INTEGRACION DE MODULOS
===========================================================================

Módulo: UsuarioService
  app\Services\UsuarioService.php
  tests\Feature\Services\UsuarioServiceTest.php

Módulo: VendedorService
  app\Services\VendedorService.php
  tests\Feature\Services\VendedorServiceTest.php

Módulo: ProductoService
  app\Services\ProductoService.php
  tests\Feature\Services\ProductoServiceTest.php

Módulo: CategoriaService
  app\Services\CategoriaService.php
  tests\Feature\Services\CategoriaServiceTest.php

Módulo: InventarioService
  app\Services\InventarioService.php
  tests\Feature\Services\InventarioServiceTest.php

Módulo: CarritoService
  app\Services\CarritoService.php
  tests\Feature\Services\CarritoServiceTest.php

Módulo: PedidoService
  app\Services\PedidoService.php
  tests\Feature\Services\PedidoServiceTest.php

Módulo: RespuestaVendedorService
  app\Services\RespuestaVendedorService.php
  tests\Feature\Services\RespuestaVendedorServiceTest.php

Módulo: VencimientoPedidoService
  app\Services\VencimientoPedidoService.php
  tests\Feature\Services\VencimientoPedidoServiceTest.php

Módulo: NotificacionService
  app\Services\NotificacionService.php
  tests\Feature\Services\NotificacionServiceTest.php

===========================================================================
9. PUNTO 10 - ESCENARIO INTEGRAL DE 17 PASOS
===========================================================================

===========================================================================
10. PUNTO 10 - CUATRO ESCENARIOS NEGATIVOS
===========================================================================

1. Producto sin stock suficiente
Coincidencias relacionadas: 306
  app\Http\Middleware\VerificarCuentaActiva.php:30 'correo' => 'Tu cuenta no estÃ¡ disponible para iniciar sesiÃ³n.',
  app\Models\Inventario.php:19 'stock_fisico',
  app\Models\Inventario.php:20 'stock_reservado',
  app\Models\Inventario.php:26 'stock_fisico' => 'integer',
  app\Models\Inventario.php:27 'stock_reservado' => 'integer',
  app\Models\Inventario.php:32 * Calcula las unidades disponibles para venta.
  app\Models\Inventario.php:34 protected function stockDisponible(): Attribute
  app\Models\Inventario.php:37 get: fn (): int => $this->stock_fisico - $this->stock_reservado
  app\Services\CarritoService.php:62 $producto = $this->obtenerProductoDisponible(
  app\Services\CarritoService.php:70 $stockDisponible = $inventario->stock_fisico
  app\Services\CarritoService.php:71 - $inventario->stock_reservado;
  app\Services\CarritoService.php:81 if ($nuevaCantidad > $stockDisponible) {

2. Cuenta inactiva
Coincidencias relacionadas: 406
  app\Actions\Fortify\CreateNewUser.php:40 'activo' => true,
  app\Actions\Fortify\CreateNewUser.php:50 'estado' => 'activo',
  app\Http\Middleware\VerificarCuentaActiva.php:19 || ! $cuentaActualizada->activo
  app\Models\Producto.php:33 'activo',
  app\Models\Producto.php:40 'activo' => 'boolean',
  app\Models\Usuario.php:36 'activo',
  app\Models\Usuario.php:55 'activo' => 'boolean',
  app\Policies\PedidoPolicy.php:12 return $usuario->activo && $usuario->eliminado_en === null;
  app\Policies\PedidoPolicy.php:17 if (! $usuario->activo || $usuario->eliminado_en !== null) {
  app\Policies\PedidoPolicy.php:27 if (! $usuario->activo || $usuario->eliminado_en !== null) {
  app\Policies\PedidoVendedorPolicy.php:13 if (! $usuario->activo || $usuario->eliminado_en !== null) {
  app\Policies\PedidoVendedorPolicy.php:25 if (! $usuario->activo || $usuario->eliminado_en !== null) {

3. Permiso o rol incorrecto
Coincidencias relacionadas: 570
  AGENTS.md:63 2. Use `"quoted phrases"` for exact position matching: `"infinite scroll"` requires adjacent words in order.
  AGENTS.md:87 - Always use curly braces for control structures, even for single-line bodies.
  AGENTS.md:115 - Use `php artisan make:` commands to create new files (i.e. migrations, controllers, models, etc.). You can list available Artisan commands using `php artisan list` and check their parameters with `php artisan [command] --help`.
  app\Actions\Fortify\CreateNewUser.php:43 $this->usuarioService->asignarRol(
  app\Http\Controllers\Controller.php:3 namespace App\Http\Controllers;
  app\Http\Controllers\Controller.php:5 abstract class Controller
  app\Http\Middleware\VerificarRol.php:9 class VerificarRol
  app\Http\Middleware\VerificarRol.php:12 * Comprobar que el usuario tenga alguno de los roles requeridos.
  app\Http\Middleware\VerificarRol.php:17 string ...$roles
  app\Http\Middleware\VerificarRol.php:21 if (! $usuario || empty($roles)) {
  app\Http\Middleware\VerificarRol.php:25 $tieneRol = $usuario->roles()
  app\Http\Middleware\VerificarRol.php:26 ->whereIn('roles.nombre', $roles)

4. Vendedor rechaza la solicitud
Coincidencias relacionadas: 225
  app\Models\Inventario.php:20 'stock_reservado',
  app\Models\Inventario.php:27 'stock_reservado' => 'integer',
  app\Models\Inventario.php:37 get: fn (): int => $this->stock_fisico - $this->stock_reservado
  app\Services\CarritoService.php:71 - $inventario->stock_reservado;
  app\Services\CarritoService.php:135 - $inventario->stock_reservado;
  app\Services\InventarioService.php:37 $inventario->stock_fisico - $inventario->stock_reservado
  app\Services\InventarioService.php:72 if ($datos['stock_fisico'] < $inventario->stock_reservado) {
  app\Services\InventarioService.php:134 if ($nuevoStock < $inventario->stock_reservado) {
  app\Services\InventarioService.php:215 $inventario->stock_fisico - $inventario->stock_reservado
  app\Services\PedidoService.php:185 $inventario->stock_reservado += $detalle['cantidad'];
  app\Services\PedidoService.php:332 $stockReservado = (int) $inventario->stock_reservado;
  app\Services\ProductoService.php:83 'stock_reservado' => 0,

===========================================================================
11. NOTIFICACIONES Y PROCESOS AUTOMATICOS
===========================================================================

===========================================================================
12. REGLAS DE NEGOCIO RELACIONADAS
===========================================================================

===========================================================================
13. RUTAS, CONTROLADORES Y ACCIONES
===========================================================================

[Controladores del proyecto]
Archivos encontrados: 1
  app\Http\Controllers\Controller.php

===========================================================================
14. RESUMEN DE ARCHIVOS CLAVE
===========================================================================
[ENCONTRADO] app/Services/CarritoService.php
[ENCONTRADO] app/Services/InventarioService.php
[ENCONTRADO] app/Services/PedidoService.php
[ENCONTRADO] app/Services/RespuestaVendedorService.php
[ENCONTRADO] app/Services/VencimientoPedidoService.php
[ENCONTRADO] app/Services/ProductoService.php
[ENCONTRADO] app/Services/NotificacionService.php
[ENCONTRADO] tests/Feature/Integracion/BloqueosMySQLTest.php
[ENCONTRADO] tests/Feature/Integracion/ProductoRollbackTest.php
[ENCONTRADO] tests/Feature/Services/PedidoServiceTest.php
[ENCONTRADO] database/factories
[ENCONTRADO] app/Policies
[ENCONTRADO] routes/web.php
[ENCONTRADO] routes/console.php

===========================================================================
15. CRITERIOS QUE DEBEN QUEDAR CERRADOS
===========================================================================
[PENDIENTE DE CONFIRMAR EN REVISION FINAL] Punto 9: transacciones completas en los seis servicios críticos.
[PENDIENTE DE CONFIRMAR EN REVISION FINAL] Punto 9: bloqueos de filas en operaciones que compiten por los mismos registros.
[PENDIENTE DE CONFIRMAR EN REVISION FINAL] Punto 9: orden consistente de adquisición de bloqueos.
[PENDIENTE DE CONFIRMAR EN REVISION FINAL] Punto 9: reintentos de transacciones ante deadlocks cuando corresponda.
[PENDIENTE DE CONFIRMAR EN REVISION FINAL] Punto 9: consistencia entre stock físico, reservado y disponible.
[PENDIENTE DE CONFIRMAR EN REVISION FINAL] Punto 9: operaciones atómicas y rollback ante errores.
[PENDIENTE DE CONFIRMAR EN REVISION FINAL] Punto 9: evidencia de concurrencia con conexiones independientes.
[PENDIENTE DE CONFIRMAR EN REVISION FINAL] Punto 10: factories necesarias para los módulos involucrados.
[PENDIENTE DE CONFIRMAR EN REVISION FINAL] Punto 10: pruebas automatizadas positivas por módulo.
[PENDIENTE DE CONFIRMAR EN REVISION FINAL] Punto 10: pruebas automatizadas negativas por módulo.
[PENDIENTE DE CONFIRMAR EN REVISION FINAL] Punto 10: matriz de administrador, comprador y vendedor frente a operaciones.
[PENDIENTE DE CONFIRMAR EN REVISION FINAL] Punto 10: autorización integrada en operaciones y rutas.
[PENDIENTE DE CONFIRMAR EN REVISION FINAL] Punto 10: integración de usuario, vendedor, producto, inventario y carrito.
[PENDIENTE DE CONFIRMAR EN REVISION FINAL] Punto 10: integración de pedido, respuesta del vendedor y vencimiento.
[PENDIENTE DE CONFIRMAR EN REVISION FINAL] Punto 10: notificaciones relacionadas con los cambios de estado.
[PENDIENTE DE CONFIRMAR EN REVISION FINAL] Punto 10: escenario integral completo de 17 pasos.
[PENDIENTE DE CONFIRMAR EN REVISION FINAL] Punto 10: escenario negativo de stock insuficiente.
[PENDIENTE DE CONFIRMAR EN REVISION FINAL] Punto 10: escenario negativo de cuenta inactiva.
[PENDIENTE DE CONFIRMAR EN REVISION FINAL] Punto 10: escenario negativo de permiso incorrecto.
[PENDIENTE DE CONFIRMAR EN REVISION FINAL] Punto 10: escenario negativo de rechazo del vendedor.

IMPORTANTE:
Este informe identifica evidencia estática en archivos y código.
Una coincidencia no demuestra por sí sola que una funcionalidad esté completa.
La ausencia de coincidencias tampoco demuestra por sí sola que no exista.
No se ejecutaron pruebas ni se modificó ningún archivo del proyecto.

Total de archivos inspeccionados: 124
Total de líneas inspeccionadas: 27750
Reporte generado: C:\Proyectos\TecnoMercadoLaravel\REPORTE_REVISION_PUNTOS_9_10_20261128_155452.txt

```

# 10. INVENTARIO DE ARCHIVOS

## app/Services
app\Services\CarritoService.php
app\Services\CarritoService.php.backup_bloqueos_20261128_101132
app\Services\CarritoService.php.backup_concurrencia_20261128_100000
app\Services\CategoriaService.php
app\Services\FavoritoService.php
app\Services\InventarioService.php
app\Services\NotificacionService.php
app\Services\PedidoService.php
app\Services\ProductoService.php
app\Services\ReactivacionPublicacionService.php
app\Services\RespuestaVendedorService.php
app\Services\UsuarioService.php
app\Services\VencimientoPedidoService.php
app\Services\VendedorService.php

## app/Policies
app\Policies\PedidoPolicy.php
app\Policies\PedidoVendedorPolicy.php
app\Policies\ProductoPolicy.php

## app/Http/Controllers
app\Http\Controllers\Controller.php

## app/Http/Middleware
app\Http\Middleware\VerificarCuentaActiva.php
app\Http\Middleware\VerificarRol.php

## database/factories
database\factories\UserFactory.php
database\factories\UsuarioFactory.php

## tests/Feature/Services
tests\Feature\Services\CarritoServiceTest.php
tests\Feature\Services\CategoriaServiceTest.php
tests\Feature\Services\FavoritoServiceTest.php
tests\Feature\Services\InventarioServiceTest.php
tests\Feature\Services\NotificacionServiceTest.php
tests\Feature\Services\PedidoServiceTest.php
tests\Feature\Services\ProductoServiceTest.php
tests\Feature\Services\ReactivacionPublicacionServiceTest.php
tests\Feature\Services\RespuestaVendedorServiceTest.php
tests\Feature\Services\UsuarioServiceTest.php
tests\Feature\Services\VencimientoPedidoServiceTest.php
tests\Feature\Services\VendedorServiceTest.php

## tests/Feature/Integracion
tests\Feature\Integracion\BloqueosMySQLTest.php
tests\Feature\Integracion\ProductoRollbackTest.php

## tests/Feature/Policies
tests\Feature\Policies\AutorizacionPoliciesTest.php
