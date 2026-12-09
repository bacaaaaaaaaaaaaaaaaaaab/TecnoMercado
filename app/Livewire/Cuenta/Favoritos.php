<?php

namespace App\Livewire\Cuenta;

use App\Models\Categoria;
use App\Services\CarritoService;
use App\Services\FavoritoService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Validation\ValidationException;
use Livewire\Attributes\Computed;
use Livewire\Component;

class Favoritos extends Component
{
    #[Computed]
    public function favoritos()
    {
        return app(FavoritoService::class)->listar(auth()->user());
    }

    public function agregarAlCarrito(int $idProducto): void
    {
        try {
            // Verificar que el producto pertenezca a los favoritos
            // del usuario que inició sesión.
            $producto = auth()->user()
                ->productosFavoritos()
                ->whereKey($idProducto)
                ->firstOrFail();

            app(CarritoService::class)->agregar(
                auth()->user(),
                $producto->id_producto,
                1
            );

            session()->flash(
                'favoritos_mensaje',
                'Producto agregado al carrito correctamente.'
            );

        } catch (ValidationException $e) {
            $this->addError(
                'carrito',
                collect($e->errors())->flatten()->first()
                ?? 'No fue posible agregar el producto al carrito.'
            );

        } catch (ModelNotFoundException $e) {
            $this->addError(
                'carrito',
                'El producto ya no está disponible en tus favoritos.'
            );

        } catch (AuthorizationException $e) {
            $this->addError('carrito', $e->getMessage());
        }
    }

    public function eliminarFavorito(int $idProducto): void
    {
        app(FavoritoService::class)->quitar(
            auth()->user(),
            $idProducto
        );

        unset($this->favoritos);

        session()->flash(
            'favoritos_mensaje',
            'Producto eliminado de favoritos.'
        );
    }

    public function render()
    {
        $categorias = Categoria::query()
            ->where('activa', true)
            ->orderBy('id_categoria')
            ->get();

        return view('livewire.cuenta.favoritos', [
            'categorias' => $categorias,
        ])->layout('layouts.tienda', [
            'title' => 'Mis favoritos',
        ]);
    }
}
