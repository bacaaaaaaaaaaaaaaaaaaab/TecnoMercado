# TecnoMercado - Código actual para correcciones del punto 9

- Fecha: 2026-11-28 16:27:57
- Objetivo: preparar la corrección del orden global de bloqueos y los seis escenarios funcionales de concurrencia.
- Pruebas ejecutadas: ninguna.
- Migraciones modificadas: ninguna.

## app\Services\CarritoService.php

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
     * Incluye sus productos, categorías, vendedores e inventarios.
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
     * Devuelve true si se eliminó el artículo.
     * Devuelve false si no existía en el carrito.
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
     * Devuelve la cantidad de artículos eliminados.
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
     * Calcular el importe total de los artículos del carrito.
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
     * Comprobar que la cuenta del usuario esté activa.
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
     * Validar que la cantidad sea un número entero positivo.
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
     * No crea carritos automáticamente.
     * Detecta registros duplicados para el mismo usuario.
     */
    private function obtenerCarrito(Usuario $usuario): Carrito
    {
        return $this->buscarCarrito($usuario, false);
    }

    /**
     * Obtener y bloquear el carrito durante una modificación.
     */
    private function obtenerCarritoBloqueado(
        Usuario $usuario
    ): Carrito {
        return $this->buscarCarrito($usuario, true);
    }

    /**
     * Buscar el único carrito perteneciente al usuario.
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
                'El usuario tiene más de un carrito registrado. Debe corregirse esta inconsistencia.'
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
            ->lockForUpdate()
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

## app\Services\InventarioService.php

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
     * Establece una nueva cantidad de stock físico.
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
                    'stock_fisico' => 'El stock físico no puede ser menor que el stock reservado.',
                ]);
            }

            $inventario->stock_fisico = $datos['stock_fisico'];
            $inventario->save();

            return $this->refrescarInventario($inventario);
        }, 3);
    }

    /**
     * Aumenta el stock físico del producto.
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
     * Reduce el stock físico sin afectar las unidades reservadas.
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
                    'cantidad' => 'No se puede reducir el stock porque existen unidades reservadas. El stock físico debe ser igual o mayor al reservado.',
                ]);
            }

            $inventario->stock_fisico = $nuevoStock;
            $inventario->save();

            return $this->refrescarInventario($inventario);
        }, 3);
    }

    /**
     * Comprueba que el usuario y su perfil comercial estén activos.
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
     * Obtiene y bloquea el inventario durante una operación de escritura.
     */
    private function obtenerInventarioBloqueado(
        Usuario $usuario,
        int $idProducto
    ): Inventario {
        // Primero se bloquea el producto y después su inventario.
        // La propiedad se comprueba contra el perfil del usuario.
        $producto = \App\Models\Producto::query()
            ->whereKey($idProducto)
            ->lockForUpdate()
            ->firstOrFail();

        $inventario = Inventario::query()
            ->where('id_producto', $producto->id_producto)
            ->lockForUpdate()
            ->firstOrFail();

        $vendedor = $this->obtenerVendedorActivo($usuario);

        if ((int) $producto->id_vendedor !== (int) $vendedor->id_vendedor) {
            throw new AuthorizationException(
                'No tienes autorización para modificar el inventario de este producto.'
            );
        }

        return $inventario;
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

## app\Services\PedidoService.php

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
     * y vacía los artículos del carrito.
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
                    'carrito' => 'No puedes generar un pedido porque tu carrito está vacío.',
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
                'Tu pedido se generó correctamente y se enviaron las solicitudes a los vendedores.'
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
                'La cuenta no tiene autorización para realizar compras.'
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
                'El comprador tiene más de un carrito registrado. '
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
     * Comprobar que todos los productos estén activos.
     */
    private function validarProductosActivos($productos): void
    {
        foreach ($productos as $producto) {
            if (! $producto->activo) {
                throw ValidationException::withMessages([
                    'carrito' => "El producto {$producto->nombre} ya no está disponible.",
                ]);
            }
        }
    }

    /**
     * Comprobar que los perfiles y cuentas de vendedores estén activos.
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
                    'carrito' => 'El carrito contiene una cantidad inválida.',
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
                    'carrito' => 'El importe de uno de los productos supera el límite permitido.',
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
                'carrito' => 'Uno de los productos tiene un precio inválido.',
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
                'carrito' => 'Uno de los productos tiene un precio inválido.',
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
                'carrito' => 'El importe total supera el límite permitido para generar el pedido.',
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

## app\Services\RespuestaVendedorService.php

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
                'estado_respuesta' => 'No se puede aceptar un producto que no está disponible.',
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
                    'accion_publicacion' => 'Debes indicar qué deseas hacer con la publicación.',
                ]);
            }

            if (
                $accionPublicacion === 'mantener'
                && empty($datos['justificacion_publicacion'])
            ) {
                throw ValidationException::withMessages([
                    'justificacion_publicacion' => 'Debes justificar por qué mantienes publicada esta publicación.',
                ]);
            }
        } elseif ($accionPublicacion !== null) {
            throw ValidationException::withMessages([
                'accion_publicacion' => 'La decisión sobre la publicación solamente corresponde cuando el producto no está disponible.',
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

            if ($detalle->estado_respuesta !== 'pendiente') {
                throw new LogicException(
                    'Este producto ya tiene una respuesta registrada.'
                );
            }

            // Orden compartido de recursos:
            // producto -> inventario -> vendedor -> usuario vendedor.
            $producto = Producto::query()
                ->whereKey($detalle->id_producto)
                ->lockForUpdate()
                ->firstOrFail();

            $inventario = Inventario::query()
                ->where('id_producto', $producto->id_producto)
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
                    'No tienes autorización para responder esta solicitud.'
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
                    'inventario' => 'No existe suficiente stock físico para aceptar este producto.',
                ]);
            }

            $estadoAnterior = $detalle->estado_respuesta;

            // Aceptar: descontar stock físico y liberar la reserva.
            // Rechazar: liberar únicamente la reserva.
            if ($aceptado) {
                $inventario->stock_fisico -= $cantidad;
            }

            $inventario->stock_reservado -= $cantidad;
            $inventario->save();

            // Aplicar la decisión sobre la publicación.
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

            // Conservar la decisión en el historial.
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

            $resultado = $aceptado ? 'aceptó' : 'rechazó';

            $mensaje = "El vendedor {$resultado} el producto "
                . "{$detalle->nombre_producto}.";

            if (! $aceptado) {
                $mensaje .= " Motivo: {$detalle->motivo_respuesta}";
            }

            if ($accionPublicacion !== null) {
                $mensaje .= match ($accionPublicacion) {
                    'mantener' => ' El vendedor decidió mantener la publicación.',
                    'pausar' => ' La publicación se pausó durante siete días.',
                    'retirar' => ' La publicación fue retirada de la tienda.',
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
            'comentario' => "El estado cambió de {$estadoAnterior} a {$nuevoEstado}.",
            'fecha_cambio' => now(),
            'id_usuario_responsable' => $responsable->id_usuario,
        ]);
    }
}

```

## app\Services\VencimientoPedidoService.php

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
     * Procesar todas las solicitudes de vendedor cuyo plazo terminó.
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

                // Bloqueo por lotes para respetar el orden global:
                // productos ascendentes -> inventarios ascendentes.
                $idsProductos = $detallesPendientes
                    ->pluck('id_producto')
                    ->unique()
                    ->sort()
                    ->values();

                $productosBloqueados = DB::table('productos')
                    ->whereIn('id_producto', $idsProductos)
                    ->orderBy('id_producto')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id_producto');

                if ($productosBloqueados->count() !== $idsProductos->count()) {
                    throw new \Illuminate\Database\Eloquent\ModelNotFoundException();
                }

                $inventariosBloqueados = Inventario::query()
                    ->whereIn('id_producto', $idsProductos)
                    ->orderBy('id_producto')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id_producto');

                if ($inventariosBloqueados->count() !== $idsProductos->count()) {
                    throw new \Illuminate\Database\Eloquent\ModelNotFoundException();
                }

                foreach ($detallesPendientes as $detalle) {
                    $this->rechazarDetallePorVencimiento(
                        $detalle,
                        $inventariosBloqueados->get($detalle->id_producto)
                    );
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
        DetallePedido $detalle,
        ?Inventario $inventario
    ): void {
        if (! $inventario) {
            throw new \Illuminate\Database\Eloquent\ModelNotFoundException();
        }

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
            'El vendedor no respondió dentro del plazo de 24 horas.';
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
                'comentario' => 'La solicitud fue rechazada automáticamente porque venció el plazo de respuesta de 24 horas.',
                'fecha_cambio' => now(),
                'id_usuario_responsable' => null,
            ]);
        }
    }

    /**
     * Registrar una única incidencia por solicitud vencida.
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

        // El sistema contempla un máximo de tres ciclos de nueve incidentes.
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
            'El vendedor no respondió tu solicitud dentro de las 24 horas. Los productos pendientes fueron rechazados y sus reservas de inventario liberadas.',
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
     * Aplicar las amonestaciones y sanciones según el ciclo.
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
                'amonestacion_primera' => 'Has recibido tu primera amonestación del ciclo '.$ciclo.' por incumplir el plazo de respuesta de una solicitud.',
                'amonestacion_segunda' => 'Has recibido tu segunda amonestación del ciclo '.$ciclo.'. Si continúan los incumplimientos, se aplicarán sanciones adicionales.',
                'amonestacion_tercera' => 'Has recibido tu tercera amonestación del ciclo '.$ciclo.'. Has alcanzado el umbral de amonestaciones correspondiente.',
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
                'Tu capacidad de vender ha sido suspendida durante 15 días al completar el ciclo '.$ciclo.' de incumplimientos. Tu cuenta de comprador permanece activa.'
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

            // Retirar únicamente la capacidad de vender.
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
     * Registrar una notificación al vendedor sin duplicarla por solicitud.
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

## app\Services\ProductoService.php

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
     * Crea un producto y su inventario inicial en una transacción.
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
     * Actualiza únicamente la información del producto.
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
     * Desactiva un producto sin eliminar su información relacionada.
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
     * Reactiva un producto únicamente si su categoría sigue activa.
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
                    'producto' => 'No se puede eliminar un producto que todavía está en un carrito. Primero debe retirarse del carrito.',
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
                'El perfil de vendedor debe estar activo para realizar esta operación.'
            );
        }

        return $vendedor;
    }

    /**
     * Comprueba que la categoría exista y esté activa.
     */
    private function validarCategoriaActiva(int $idCategoria): void
    {
        $categoria = Categoria::findOrFail($idCategoria);

        if (!$categoria->activa) {
            throw ValidationException::withMessages([
                'id_categoria' => 'No se pueden publicar productos en una categoría inactiva.',
            ]);
        }
    }

    /**
     * Comprueba que el producto esté activo.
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

## tests\Feature\Integracion\ConcurrenciaMySQLTest.php

```php
<?php

use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Concurrencia MySQL - TecnoMercado
|--------------------------------------------------------------------------
| Se utilizan conexiones PDO independientes.
| No utiliza SQLite ni RefreshDatabase.
| No modifica datos funcionales: bloquea filas existentes y
| comprueba que la segunda conexión no pueda escribir mientras
| la primera conserva el bloqueo.
|
| Los seis escenarios cubren los recursos críticos del punto 9.
| La validación funcional de reservas, respuestas y estados se
| completa con las pruebas de integración del punto 12.
*/

function conexionMysqlIndependiente(): PDO
{
    $config = config('database.connections.mysql');

    return new PDO(
        sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $config['host'],
            $config['port'],
            $config['database']
        ),
        $config['username'],
        $config['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
}

function comprobarBloqueoEntreConexiones(
    string $tabla,
    string $columnaId
): void {
    $id = DB::table($tabla)->value($columnaId);

    if ($id === null) {
        test()->markTestSkipped(
            "No hay registros en {$tabla} para probar el bloqueo MySQL."
        );
    }

    $principal = DB::connection();
    $secundaria = conexionMysqlIndependiente();

    $principal->beginTransaction();

    try {
        $principal->table($tabla)
            ->where($columnaId, $id)
            ->lockForUpdate()
            ->first();

        $secundaria->exec(
            'SET SESSION innodb_lock_wait_timeout = 2'
        );

        $secundaria->beginTransaction();

        try {
            $secundaria->exec(
                "UPDATE `{$tabla}` SET `{$columnaId}` = `{$columnaId}` "
                . "WHERE `{$columnaId}` = " . (int) $id
            );

            test()->fail(
                "La segunda conexión pudo escribir en {$tabla} "
                . "mientras la primera conservaba el bloqueo."
            );
        } catch (PDOException $exception) {
            expect((string) $exception->getCode())->toBe('HY000');
            expect(str_contains(
                $exception->getMessage(),
                'Lock wait timeout exceeded'
            ))->toBeTrue();
        } finally {
            if ($secundaria->inTransaction()) {
                $secundaria->rollBack();
            }
        }
    } finally {
        if ($principal->transactionLevel() > 0) {
            $principal->rollBack();
        }

        $secundaria = null;
    }
}

test('escenario 1: MySQL serializa modificaciones concurrentes del carrito', function () {
    comprobarBloqueoEntreConexiones('carritos', 'id_carrito');
});

test('escenario 2: MySQL serializa modificaciones concurrentes de productos', function () {
    comprobarBloqueoEntreConexiones('productos', 'id_producto');
});

test('escenario 3: MySQL serializa modificaciones concurrentes del inventario', function () {
    comprobarBloqueoEntreConexiones('inventarios', 'id_inventario');
});

test('escenario 4: MySQL serializa modificaciones concurrentes de pedidos de vendedor', function () {
    comprobarBloqueoEntreConexiones('pedidos_vendedor', 'id_pedido_vendedor');
});

test('escenario 5: MySQL serializa modificaciones concurrentes de detalles de pedido', function () {
    comprobarBloqueoEntreConexiones('detalles_pedido', 'id_detalle_pedido');
});

test('escenario 6: MySQL serializa modificaciones concurrentes de cuentas de usuario', function () {
    comprobarBloqueoEntreConexiones('usuarios', 'id_usuario');
});
```

## tests\Feature\Integracion\BloqueosMySQLTest.php

```php
<?php

use Illuminate\Support\Facades\DB;

test('MySQL impide modificar desde otra conexión una fila bloqueada', function () {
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
                'La segunda conexión modificó una fila que seguía bloqueada.'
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

## tests\Feature\Integracion\ProductoRollbackTest.php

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

test('la creación revierte el producto si falla la creación de su inventario', function () {
    $vendedor = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $vendedor,
        'Tienda para prueba de rollback'
    );

    $categoria = Categoria::create([
        'nombre' => fake()->unique()->word(),
        'descripcion' => 'Categoría para prueba de rollback',
        'activa' => true,
    ]);

    $datos = [
        'id_categoria' => $categoria->id_categoria,
        'nombre' => 'Producto para probar rollback',
        'descripcion' => 'Se provocará un fallo al crear su inventario',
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
                    'Fallo controlado durante la creación del inventario.'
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

## tests\Feature\Services\PedidoServiceTest.php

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
        'descripcion' => 'Categoría para pruebas de pedidos',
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
| Generación de pedidos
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

test('generar un pedido aumenta el stock reservado sin reducir el físico', function () {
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

test('la generación de pedidos considera las reservas anteriores', function () {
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
| Datos históricos del pedido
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
| Conservación y vaciado del carrito
|--------------------------------------------------------------------------
*/

test('generar un pedido vacía los artículos pero conserva el carrito', function () {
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

test('no se puede generar un pedido con el carrito vacío', function () {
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

test('no se puede generar un pedido con stock físico insuficiente', function () {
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

test('no se puede generar un pedido si la cuenta del vendedor está inactiva', function () {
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

test('no se puede generar un pedido si el perfil del vendedor está inactivo', function () {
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

## database\migrations\2026_11_02_224604_create_usuarios_table.php

```php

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

            // Verificación del correo
            $table->timestamp('correo_verificado_en')->nullable();

            // Estado de la cuenta
            $table->boolean('activo')->default(true);

            // Fechas de creación y actualización
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('usuarios');
    }
};

```

## database\migrations\2026_11_02_230342_create_usuario_roles_table.php

```php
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

```

## database\migrations\2026_11_02_230353_create_vendedores_table.php

```php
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

```

## database\migrations\2026_11_02_230422_create_productos_table.php

```php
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

```

## database\migrations\2026_11_02_230431_create_inventarios_table.php

```php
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

```

## database\migrations\2026_11_02_230451_create_carritos_table.php

```php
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

```

## database\migrations\2026_11_02_230501_create_items_carrito_table.php

```php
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

```

## database\migrations\2026_11_02_230510_create_pedidos_table.php

```php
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

```

## database\migrations\2026_11_02_230518_create_pedidos_vendedor_table.php

```php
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

```

## database\migrations\2026_11_02_230524_create_detalles_pedido_table.php

```php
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

```

## database\migrations\2026_11_02_230540_create_historial_estados_pedido_table.php

```php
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

```

## database\migrations\2026_11_08_165350_add_remember_token_to_usuarios_table.php

```php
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
```

## database\migrations\2026_11_23_042213_agregar_plazo_respuesta_a_pedidos_vendedor_tabla.php

```php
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

```

## database\migrations\2026_11_23_042214_crear_incidencias_vendedor_tabla.php

```php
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

```

## database\migrations\2026_11_23_042216_crear_sanciones_vendedor_tabla.php

```php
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

```

## database\migrations\2026_11_23_042217_agregar_periodo_pausa_a_productos_tabla.php

```php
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

```

## app\Models\Carrito.php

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

    /*** Artículos que contiene el carrito.*/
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

## ARCHIVO NO ENCONTRADO: C:\Proyectos\TecnoMercadoLaravel\app\Models\CarritoItem.php

## app\Models\Inventario.php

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

## app\Models\Pedido.php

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
     * Comprador que realizó el pedido.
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

## app\Models\DetallePedido.php

```php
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

```

## app\Models\PedidoVendedor.php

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

## ARCHIVO NO ENCONTRADO: C:\Proyectos\TecnoMercadoLaravel\app\Models\DetallePedidoVendedor.php

## app\Models\Producto.php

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
     * Categoría a la que pertenece el producto.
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
     * Artículos de carrito que hacen referencia a este producto.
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

## app\Models\Vendedor.php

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

## app\Models\Usuario.php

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
     * Correo electrónico del usuario.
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
     * Nombre de la columna que almacena la contraseña.
     */
    public function getAuthPasswordName(): string
    {
        return 'contrasena';
    }

    /**
     * Nombre del atributo utilizado para recuperar contraseñas.
     */
    public function getEmailForPasswordReset(): string
    {
        return $this->correo;
    }

    /**
     * Dirección de correo utilizada para enviar notificaciones.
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

