<?php

namespace App\Livewire\Tienda;

use App\Models\Categoria;
use App\Models\Producto;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Attributes\Computed;
use Livewire\Component;
use Livewire\WithPagination;

class Inicio extends Component
{
    use WithPagination;

    public string $busqueda = '';

    public ?int $categoriaSeleccionada = null;

    public function updatingBusqueda(): void
    {
        $this->resetPage();
    }

    public function seleccionarCategoria(?int $idCategoria): void
    {
        $this->categoriaSeleccionada = $idCategoria;
        $this->resetPage();
    }

    #[Computed]
    public function categorias()
    {
        return Categoria::query()
            ->where('activa', true)
            ->orderBy('id_categoria')
            ->get();
    }

    #[Computed]
    public function productos()
    {
        return Producto::query()
            ->with([
                'categoria',
                'vendedor.usuario',
                'inventario',
            ])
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
            ->whereHas('inventario', function (Builder $query) {
                $query->whereColumn(
                    'stock_fisico',
                    '>',
                    'stock_reservado'
                );
            })
            ->when(
                $this->categoriaSeleccionada,
                fn (Builder $query) => $query->where(
                    'id_categoria',
                    $this->categoriaSeleccionada
                )
            )
            ->when(
                trim($this->busqueda) !== '',
                function (Builder $query) {
                    $termino = trim($this->busqueda);

                    $query->where(function (Builder $consulta) use ($termino) {
                        $consulta
                            ->where('nombre', 'like', "%{$termino}%")
                            ->orWhere('descripcion', 'like', "%{$termino}%");
                    });
                }
            )
            ->latest()
            ->paginate(12);
    }

    public function render()
    {
        return view('livewire.tienda.inicio')
            ->layout('layouts.tienda', [
                'title' => 'Inicio',
            ]);
    }

    public function updatedCategoriaSeleccionada(): void
    {
        $this->resetPage();
    }
}
