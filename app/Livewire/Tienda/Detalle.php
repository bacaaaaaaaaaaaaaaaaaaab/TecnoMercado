<?php

namespace App\Livewire\Tienda;

use App\Models\Producto;
use App\Services\CarritoService;
use App\Services\FavoritoService;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class Detalle extends Component
{
    public Producto $producto;

    public bool $esFavorito = false;

    public function mount(int $id_producto): void
    {
        $this->producto = Producto::query()
            ->with([
                'categoria',
                'vendedor.usuario',
                'inventario',
            ])
            ->whereKey($id_producto)
            ->where('activo', true)
            ->whereHas('categoria', function (Builder $query) {
                $query->where('activa', true);
            })
            ->whereHas('vendedor', function (Builder $query) {
                $query
                    ->where('estado', 'activo')
                    ->where('inhabilitado_permanentemente', false)
                    ->where(function (Builder $consulta) {
                        $consulta
                            ->whereNull('suspendido_hasta')
                            ->orWhere('suspendido_hasta', '<=', now());
                    })
                    ->whereHas('usuario', function (Builder $usuario) {
                        $usuario
                            ->where('activo', true)
                            ->whereNull('eliminado_en');
                    });
            })
            ->firstOrFail();

        $this->actualizarEstadoFavorito();
    }

    private function actualizarEstadoFavorito(): void
    {
        if (! auth()->check()) {
            $this->esFavorito = false;
            return;
        }

        $this->esFavorito = auth()->user()
            ->productosFavoritos()
            ->whereKey($this->producto->id_producto)
            ->exists();
    }

    public function toggleFavorito()
    {
        if (! auth()->check()) {
            return redirect()->route('login');
        }

        $favoritoService = app(FavoritoService::class);

        if ($this->esFavorito) {
            $favoritoService->quitar(
                auth()->user(),
                $this->producto->id_producto
            );

            $this->esFavorito = false;

            session()->flash(
                'favorito_mensaje',
                'Producto eliminado de favoritos.'
            );
        } else {
            $favoritoService->agregar(
                auth()->user(),
                $this->producto->id_producto
            );

            $this->esFavorito = true;

            session()->flash(
                'favorito_mensaje',
                'Producto agregado a favoritos.'
            );
        }
    }

    public function agregarAlCarrito()
    {
        return $this->procesarAgregarAlCarrito();
    }

    public function comprarAhora()
    {
        return $this->procesarAgregarAlCarrito();
    }

    private function procesarAgregarAlCarrito()
    {
        if (! auth()->check()) {
            return redirect()->route('login');
        }

        app(CarritoService::class)->agregar(
            auth()->user(),
            $this->producto->id_producto,
            1
        );

        return redirect()->route('carrito.index');
    }

    public function render()
    {
        return view('livewire.tienda.detalle')
            ->layout('layouts.tienda', [
                'title' => 'Detalle del producto',
            ]);
    }
}
