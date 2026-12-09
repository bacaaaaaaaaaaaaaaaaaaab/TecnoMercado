<?php

namespace App\Livewire\Cuenta;

use App\Models\Categoria;
use App\Models\PedidoVendedor;
use App\Models\Usuario;
use App\Services\RespuestaVendedorService;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Validation\ValidationException;
use Livewire\Component;
use LogicException;
use Illuminate\Support\Facades\Log;
use Throwable;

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

        // Al volver a indicar que está disponible,
        // restablecer la respuesta a aceptar.
        $this->respuestas[$idDetalle]['estado_respuesta'] = 'aceptado';

        $this->respuestas[$idDetalle]['motivo_respuesta'] = '';
        $this->respuestas[$idDetalle]['accion_publicacion'] = '';
        $this->respuestas[$idDetalle]['justificacion_publicacion'] = '';
    }



    public function responder(
        int $idDetallePedido,
        RespuestaVendedorService $servicio
    ): void {
        $this->resetValidation();

        Log::info('SOLICITUDES: inició responder()', [
            'id_detalle_pedido' => $idDetallePedido,
            'id_usuario' => auth()->id(),
        ]);

        $datos = array_merge([
            'estado_respuesta' => 'aceptado',
            'disponibilidad_producto' => '1',
            'motivo_respuesta' => '',
            'accion_publicacion' => '',
            'justificacion_publicacion' => '',
        ], $this->respuestas[$idDetallePedido] ?? []);

        $datos['disponibilidad_producto'] =
            (bool) ((int) $datos['disponibilidad_producto']);
        // Normalizar campos opcionales vacíos.
        $datos['accion_publicacion'] =
            filled($datos['accion_publicacion'] ?? null)
                ? $datos['accion_publicacion']
                : null;

        $datos['justificacion_publicacion'] =
            filled($datos['justificacion_publicacion'] ?? null)
                ? $datos['justificacion_publicacion']
                : null;

        $datos['motivo_respuesta'] =
            filled($datos['motivo_respuesta'] ?? null)
                ? $datos['motivo_respuesta']
                : null;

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

            Log::info('SOLICITUDES: respuesta registrada correctamente', [
                'id_detalle_pedido' => $idDetallePedido,
                'estado_respuesta' => $datos['estado_respuesta'],
            ]);

        } catch (ValidationException $exception) {
            foreach ($exception->errors() as $campo => $mensajes) {
                $this->addError(
                    "respuestas.{$idDetallePedido}.{$campo}",
                    $mensajes[0]
                );
            }

            Log::warning('SOLICITUDES: error de validación', [
                'id_detalle_pedido' => $idDetallePedido,
                'errores' => $exception->errors(),
            ]);

        } catch (AuthorizationException | LogicException $exception) {
            session()->flash('mensaje_error', $exception->getMessage());

            Log::warning('SOLICITUDES: respuesta no autorizada o no permitida', [
                'id_detalle_pedido' => $idDetallePedido,
                'error' => $exception->getMessage(),
            ]);

        } catch (Throwable $exception) {
            Log::error('SOLICITUDES: error inesperado al responder', [
                'id_detalle_pedido' => $idDetallePedido,
                'tipo_error' => get_class($exception),
                'mensaje' => $exception->getMessage(),
                'archivo' => $exception->getFile(),
                'linea' => $exception->getLine(),
                'traza' => $exception->getTraceAsString(),
            ]);

            session()->flash(
                'mensaje_error',
                'No fue posible registrar la respuesta. Revisa el registro de errores.'
            );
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

        // Categorías activas para el encabezado de KUBI.
        $categorias = Categoria::query()
            ->where('activa', true)
            ->orderBy('id_categoria')
            ->get();

        return view('livewire.cuenta.solicitudes-vendedor', [
            'solicitudes' => $solicitudes,
            'categorias' => $categorias,
        ])->layout('layouts.tienda', [
            'title' => 'Solicitudes recibidas',
        ]);
    }
}
