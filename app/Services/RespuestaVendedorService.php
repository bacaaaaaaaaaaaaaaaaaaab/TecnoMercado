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
    ) {}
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

            if (
                (int) $detalle->id_pedido_vendedor
                !== (int) $solicitud->id_pedido_vendedor
            ) {
                throw new LogicException(
                    'El detalle no pertenece a la solicitud bloqueada.'
                );
            }

            if (! in_array($solicitud->estado, ['pendiente', 'en_proceso'], true)) {
                throw new LogicException(
                    'La solicitud ya fue cerrada y no admite nuevas respuestas.'
                );
            }

            if (
                $solicitud->fecha_limite_respuesta
                && ! $solicitud->fecha_limite_respuesta->isFuture()
            ) {
                throw new LogicException(
                    'El plazo de respuesta ha vencido.'
                );
            }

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
                ."{$detalle->nombre_producto}.";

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

            app(\App\Services\CodigoEntregaService::class)
                ->generarSiCorresponde($solicitud);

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
