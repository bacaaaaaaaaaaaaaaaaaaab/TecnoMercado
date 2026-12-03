<?php

namespace App\Livewire\Cuenta;

use App\Models\PedidoVendedor;
use App\Models\Usuario;
use App\Services\RespuestaVendedorService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use LogicException;

class SolicitudesVendedor extends Component
{
    public int $idVendedor = 0;

    public array $respuestas = [];

    public function mount(): void
    {
        /** @var Usuario $usuario */
        $usuario = auth()->user();

        $vendedor = $usuario->vendedor()->first();

        if (! $vendedor) {
            $this->redirectRoute('cuenta.perfil');

            return;
        }

        $this->idVendedor = (int) $vendedor->id_vendedor;

        $solicitudes = PedidoVendedor::query()
            ->where('id_vendedor', $this->idVendedor)
            ->whereIn('estado', ['pendiente', 'en_proceso'])
            ->with('detalles')
            ->get();

        foreach ($solicitudes as $solicitud) {
            foreach ($solicitud->detalles as $detalle) {
                if ($detalle->estado_respuesta !== 'pendiente') {
                    continue;
                }

                $this->respuestas[$detalle->id_detalle_pedido] = [
                    'estado_respuesta' => 'aceptado',
                    'disponibilidad_producto' => '1',
                    'motivo_respuesta' => '',
                    'accion_publicacion' => '',
                    'justificacion_publicacion' => '',
                ];
            }
        }
    }

    public function updatedRespuestas($valor, string $clave): void
    {
        if (! str_ends_with($clave, '.disponibilidad_producto')) {
            return;
        }

        $idDetalle = (int) explode('.', $clave)[0];

        if ((string) $valor === '0') {
            $this->respuestas[$idDetalle]['estado_respuesta'] = 'rechazado';

            return;
        }

        $this->respuestas[$idDetalle]['accion_publicacion'] = '';
        $this->respuestas[$idDetalle]['justificacion_publicacion'] = '';
    }

    public function responder(
        int $idDetallePedido,
        RespuestaVendedorService $servicio
    ): void {
        $this->resetValidation();

        $datos = array_merge([
            'estado_respuesta' => 'aceptado',
            'disponibilidad_producto' => '1',
            'motivo_respuesta' => '',
            'accion_publicacion' => '',
            'justificacion_publicacion' => '',
        ], $this->respuestas[$idDetallePedido] ?? []);

        $datos['disponibilidad_producto'] =
            (bool) ((int) $datos['disponibilidad_producto']);

        try {
            $servicio->responderProducto(
                auth()->user(),
                $idDetallePedido,
                $datos
            );

            unset($this->respuestas[$idDetallePedido]);

            session()->flash(
                'mensaje_exito',
                $datos['estado_respuesta'] === 'aceptado'
                    ? 'Producto aceptado correctamente.'
                    : 'Producto rechazado correctamente.'
            );
        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $campo => $mensajes) {
                $this->addError(
                    "respuestas.{$idDetallePedido}.{$campo}",
                    $mensajes[0]
                );
            }
        } catch (AuthorizationException|LogicException $exception) {
            session()->flash('mensaje_error', $exception->getMessage());
        }
    }

    public function render()
    {
        $solicitudes = PedidoVendedor::query()
            ->where('id_vendedor', $this->idVendedor)
            ->whereIn('estado', ['pendiente', 'en_proceso'])
            ->whereHas('detalles', function ($consulta) {
                $consulta->where('estado_respuesta', 'pendiente');
            })
            ->with([
                'pedido.comprador',
                'detalles.producto',
            ])
            ->latest('created_at')
            ->get();

        return view('livewire.cuenta.solicitudes-vendedor', [
            'solicitudes' => $solicitudes,
        ])->layout('layouts.tienda', [
            'title' => 'Solicitudes recibidas',
        ]);
    }
}
