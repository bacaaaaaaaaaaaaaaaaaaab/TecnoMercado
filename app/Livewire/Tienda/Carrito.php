<?php

namespace App\Livewire\Tienda;

use App\Models\Carrito as ModeloCarrito;
use App\Models\Categoria;
use App\Models\ItemCarrito;
use App\Services\CarritoService;
use App\Services\PedidoService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Carrito extends Component
{
    public string $mensaje = '';

    public ?string $modal = null;

    public bool $mostrarAvisoPedidos = false;

    public function obtenerServicio(): CarritoService
    {
        return app(CarritoService::class);
    }

    #[Computed]
    public function carrito(): ModeloCarrito
    {
        return $this->obtenerServicio()->consultar(auth()->user());
    }

    #[Computed]
    public function gruposPorVendedor(): Collection
    {
        return $this->carrito->items->groupBy(
            fn (ItemCarrito $item) => $item->producto->id_vendedor
        );
    }

    #[Computed]
    public function cantidadTotal(): int
    {
        return $this->carrito->items->sum('cantidad');
    }

    #[Computed]
    public function subtotal(): string
    {
        return $this->obtenerServicio()->calcularTotal(auth()->user());
    }

    public function aumentar(int $idProducto): void
    {
        $item = $this->buscarItem($idProducto);

        $this->obtenerServicio()->actualizarCantidad(
            auth()->user(),
            $idProducto,
            $item->cantidad + 1
        );

        $this->mensaje = 'Se actualizó la cantidad del producto.';
    }

    public function disminuir(int $idProducto): void
    {
        $item = $this->buscarItem($idProducto);

        if ($item->cantidad <= 1) {
            $this->quitar($idProducto);

            return;
        }

        $this->obtenerServicio()->actualizarCantidad(
            auth()->user(),
            $idProducto,
            $item->cantidad - 1
        );

        $this->mensaje = 'Se actualizó la cantidad del producto.';
    }

    public function quitar(int $idProducto): void
    {
        $this->obtenerServicio()->quitar(
            auth()->user(),
            $idProducto
        );

        $this->mensaje = 'El producto se quitó del carrito.';
    }

    /**
     * Abre la ventana para confirmar que se vacíe el carrito.
     */
    public function vaciar(): void
    {
        $this->modal = 'confirmar-vaciado';
    }

    /**
     * Vacía el carrito después de confirmar en la ventana.
     */
    public function confirmarVaciado(): void
    {
        $this->obtenerServicio()->vaciar(auth()->user());

        $this->mensaje = '';
        $this->modal = 'carrito-vaciado';

        unset(
            $this->carrito,
            $this->gruposPorVendedor,
            $this->cantidadTotal,
            $this->subtotal
        );
    }

    /**
     * Abre la ventana para confirmar la solicitud.
     */
    public function solicitarProductos(): void
    {
        $this->resetErrorBag();

        $this->modal = 'confirmar-solicitud';
    }

    /**
     * Procesa la solicitud después de confirmar en la ventana.
     */
    public function confirmarSolicitud(): void
    {
        $this->resetErrorBag();

        try {
            app(PedidoService::class)->generarDesdeCarrito(
                auth()->user()
            );

            $this->mensaje = '';
            $this->modal = 'solicitud-exitosa';
            $this->mostrarAvisoPedidos = true;

            unset(
                $this->carrito,
                $this->gruposPorVendedor,
                $this->cantidadTotal,
                $this->subtotal
            );

        } catch (ValidationException $exception) {
            $mensaje = collect($exception->errors())->flatten()->first();

            $this->addError(
                'solicitud',
                $mensaje ?? 'No fue posible generar la solicitud. Revisa los productos y sus existencias.'
            );

            $this->modal = null;

        } catch (AuthorizationException $exception) {
            $this->addError(
                'solicitud',
                $exception->getMessage() ?: 'No tienes autorización para realizar esta solicitud.'
            );

            $this->modal = null;
        }
    }

    private function buscarItem(int $idProducto): ItemCarrito
    {
        return $this->carrito->items
            ->firstWhere('id_producto', $idProducto)
            ?? abort(404);
    }

    public function render()
    {
        $categorias = Categoria::query()
            ->where('activa', true)
            ->orderBy('id_categoria')
            ->get();

        return view('livewire.tienda.carrito', [
            'categorias' => $categorias,
        ])->layout('layouts.tienda', [
            'title' => 'Carrito de compras',
        ]);
    }
}
