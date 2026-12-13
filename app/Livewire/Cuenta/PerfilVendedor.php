<?php

namespace App\Livewire\Cuenta;

use App\Models\Categoria;
use App\Models\DetallePedido;
use App\Models\Usuario;
use Livewire\Component;

class PerfilVendedor extends Component
{
    public string $puntoEntrega = '';

    public function mount(): void
    {
        /** @var Usuario $usuario */
        $usuario = auth()->user();

        $vendedor = $usuario->vendedor()->first();

        if (! $vendedor) {
            $this->redirectRoute('cuenta.perfil');
            return;
        }

        $this->puntoEntrega = $vendedor->punto_entrega ?? '';
    }

    public function guardarPuntoEntrega(): void
    {
        $datos = $this->validate([
            'puntoEntrega' => [
                'nullable',
                'string',
                'max:2000',
            ],
        ], [
            'puntoEntrega.max' => 'El punto de entrega no debe superar los 2000 caracteres.',
        ]);

        $vendedor = auth()->user()->vendedor()->firstOrFail();

        $vendedor->update([
            'punto_entrega' => filled($datos['puntoEntrega'])
                ? trim($datos['puntoEntrega'])
                : null,
        ]);

        $this->puntoEntrega = $vendedor->punto_entrega ?? '';

        session()->flash(
            'punto_entrega_guardado',
            'Tu punto de entrega se actualizó correctamente.'
        );
    }

    public function render()
    {
        /** @var Usuario $usuario */
        $usuario = auth()->user();

        $vendedor = $usuario->vendedor()
            ->withCount([
                'productos as productos_publicados_count' => fn ($consulta) =>
                $consulta->where('activo', true),

                'pedidosVendedor as solicitudes_pendientes_count' => fn ($consulta) =>
                $consulta->whereIn('estado', ['pendiente', 'en_proceso']),
            ])
            ->firstOrFail();

        // Ventas concretadas: pedidos que ya fueron entregados.
        $ventasConcretadas = $vendedor->pedidosVendedor()
            ->where('estado', 'entregado')
            ->count();

        // Categorías activas para el encabezado.
        $categorias = Categoria::query()
            ->where('activa', true)
            ->orderBy('id_categoria')
            ->get();

        // Productos vendidos: cantidades aceptadas de pedidos entregados.
        $productosVendidos = DetallePedido::query()
            ->whereHas('pedidoVendedor', function ($consulta) use ($vendedor) {
                $consulta->where('id_vendedor', $vendedor->id_vendedor)
                    ->where('estado', 'entregado');
            })
            ->where('estado_respuesta', 'aceptado')
            ->sum('cantidad');

        // Ingresos totales: precio de referencia por cantidad.
        $ingresosTotales = DetallePedido::query()
            ->whereHas('pedidoVendedor', function ($consulta) use ($vendedor) {
                $consulta->where('id_vendedor', $vendedor->id_vendedor)
                    ->where('estado', 'entregado');
            })
            ->where('estado_respuesta', 'aceptado')
            ->selectRaw(
                'COALESCE(SUM(cantidad * precio_unitario_referencia), 0) AS total'
            )
            ->value('total');

        $estadisticas = [
            'ventas_concretadas' => $ventasConcretadas,
            'productos_vendidos' => $productosVendidos,
            'ingresos_totales' => $ingresosTotales,
        ];

        return view('livewire.cuenta.perfil-vendedor', [
            'vendedor' => $vendedor,
            'categorias' => $categorias,
            'estadisticas' => $estadisticas,
        ])->layout('layouts.tienda', [
            'title' => 'Mi perfil de vendedor',
        ]);
    }
}
