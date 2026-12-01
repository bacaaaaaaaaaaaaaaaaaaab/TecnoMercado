<?php

namespace App\Livewire\Tienda;

use App\Models\Producto;
use Illuminate\Database\Eloquent\Builder;
use Livewire\Component;

class Detalle extends Component
{
    public Producto $producto;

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
    }

    public function render()
    {
        return view('livewire.tienda.detalle')
            ->layout('layouts.tienda', [
                'title' => 'Detalle del producto',
            ]);
    }
}
