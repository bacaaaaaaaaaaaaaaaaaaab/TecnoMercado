<?php

namespace App\Livewire\Cuenta;

use App\Models\Categoria;
use App\Models\Pedido;
use Livewire\Component;
use Livewire\WithPagination;

class MisPedidos extends Component
{
    use WithPagination;

    public ?int $pedidoSeleccionadoId = null;

    public function verPedido(int $idPedido): void
    {
        $existe = Pedido::query()
            ->where('id_pedido', $idPedido)
            ->where('id_comprador', auth()->user()->id_usuario)
            ->exists();

        abort_unless($existe, 404);

        $this->pedidoSeleccionadoId = $idPedido;
    }

    public function updatingPage(): void
    {
        $this->pedidoSeleccionadoId = null;
    }

    public function render()
    {
        // Consultar categorías activas para la navegación.
        $categorias = Categoria::query()
            ->where('activa', true)
            ->orderBy('id_categoria')
            ->get();

        // Solo consulta tres pedidos por página.
        $pedidos = Pedido::query()
            ->where('id_comprador', auth()->user()->id_usuario)
            ->withCount('pedidosVendedor')
            ->orderByDesc('fecha_solicitud')
            ->orderByDesc('id_pedido')
            ->paginate(3);

        // Los detalles completos se cargan únicamente al seleccionar un pedido.
        $pedidoSeleccionado = null;

        if ($this->pedidoSeleccionadoId !== null) {
            $pedidoSeleccionado = $pedidos->getCollection()
                ->firstWhere('id_pedido', $this->pedidoSeleccionadoId);

            if ($pedidoSeleccionado) {
                $pedidoSeleccionado->load([
                    'pedidosVendedor.vendedor.usuario',
                    'pedidosVendedor.detalles.producto',
                    'pedidosVendedor.detalles.historialRespuestas',
                    'pedidosVendedor.historialEstados',
                ]);
            }
        }

        return view('livewire.cuenta.mis-pedidos', [
            'categorias' => $categorias,
            'pedidos' => $pedidos,
            'pedidoActivo' => $pedidoSeleccionado,
        ])->layout('layouts.tienda', [
            'title' => 'Mis pedidos',
        ]);
    }
}
