<?php

namespace App\Services;

use App\Models\DetallePedido;
use App\Models\HistorialEstadoPedido;
use App\Models\HistorialRespuestaProducto;
use App\Models\Inventario;
use App\Models\Notificacion;
use App\Models\Pedido;
use App\Models\PedidoVendedor;
use App\Models\Rol;
use App\Models\Usuario;
use App\Models\Vendedor;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class VencimientoPedidoService
{
    public function __construct(
        private readonly NotificacionService $notificacionService
    ) {}

    /**
     * Procesar todas las solicitudes de vendedor cuyo plazo terminó.
     */
    public function procesarSolicitudesVencidas(): int
    {
        $idsSolicitudes = PedidoVendedor::query()
            ->whereIn('estado', ['pendiente', 'en_proceso'])
            ->whereNotNull('fecha_limite_respuesta')
            ->where('fecha_limite_respuesta', '<=', now())
            ->orderBy('fecha_limite_respuesta')
            ->pluck('id_pedido_vendedor');

        $procesadas = 0;

        foreach ($idsSolicitudes as $idSolicitud) {
            $procesada = DB::transaction(function () use ($idSolicitud) {
                $solicitud = PedidoVendedor::query()
                    ->whereKey($idSolicitud)
                    ->lockForUpdate()
                    ->first();

                if (
                    ! $solicitud
                    || ! in_array(
                        $solicitud->estado,
                        ['pendiente', 'en_proceso'],
                        true
                    )
                    || ! $solicitud->fecha_limite_respuesta
                    || $solicitud->fecha_limite_respuesta->isFuture()
                ) {
                    return false;
                }

                $detalles = $solicitud->detalles()
                    ->orderBy('id_detalle_pedido')
                    ->lockForUpdate()
                    ->get();

                $detallesPendientes = $detalles
                    ->where('estado_respuesta', 'pendiente');

                if ($detallesPendientes->isEmpty()) {
                    return false;
                }

                // Bloqueo por lotes para respetar el orden global:
                // productos ascendentes -> inventarios ascendentes.
                $idsProductos = $detallesPendientes
                    ->pluck('id_producto')
                    ->unique()
                    ->sort()
                    ->values();

                $productosBloqueados = DB::table('productos')
                    ->whereIn('id_producto', $idsProductos)
                    ->orderBy('id_producto')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id_producto');

                if ($productosBloqueados->count() !== $idsProductos->count()) {
                    throw new ModelNotFoundException;
                }

                $inventariosBloqueados = Inventario::query()
                    ->whereIn('id_producto', $idsProductos)
                    ->orderBy('id_producto')
                    ->lockForUpdate()
                    ->get()
                    ->keyBy('id_producto');

                if ($inventariosBloqueados->count() !== $idsProductos->count()) {
                    throw new ModelNotFoundException;
                }

                foreach ($detallesPendientes as $detalle) {
                    $this->rechazarDetallePorVencimiento(
                        $detalle,
                        $inventariosBloqueados->get($detalle->id_producto)
                    );
                }

                $this->actualizarEstadoSolicitud($solicitud);

                app(\App\Services\CodigoEntregaService::class)
                    ->generarSiCorresponde($solicitud);

                $this->registrarIncidencia($solicitud);

                $this->notificarComprador($solicitud);

                $this->actualizarEstadoPedidoGeneral(
                    $solicitud->id_pedido
                );

                return true;
            }, 3);

            if ($procesada) {
                $procesadas++;
            }
        }

        return $procesadas;
    }

    /**
     * Rechazar un detalle pendiente y liberar su reserva.
     */
    private function rechazarDetallePorVencimiento(
        DetallePedido $detalle,
        ?Inventario $inventario
    ): void {
        if (! $inventario) {
            throw new ModelNotFoundException;
        }

        $cantidad = (int) $detalle->cantidad;

        if (
            $cantidad < 1
            || $inventario->stock_reservado < $cantidad
            || $inventario->stock_fisico < $inventario->stock_reservado
        ) {
            throw ValidationException::withMessages([
                'inventario' => 'No se puede liberar la reserva porque el inventario presenta inconsistencias.',
            ]);
        }

        $inventario->stock_reservado -= $cantidad;
        $inventario->save();

        $estadoAnterior = $detalle->estado_respuesta;

        $detalle->estado_respuesta = 'rechazado';
        $detalle->disponibilidad_producto = false;
        $detalle->motivo_respuesta =
            'El vendedor no respondió dentro del plazo de 24 horas.';
        $detalle->fecha_respuesta = now();
        $detalle->save();

        HistorialRespuestaProducto::query()->create([
            'id_detalle_pedido' => $detalle->id_detalle_pedido,
            'id_usuario_responsable' => null,
            'estado_anterior' => $estadoAnterior,
            'estado_nuevo' => 'rechazado',
            'disponibilidad_producto' => false,
            'motivo_respuesta' => $detalle->motivo_respuesta,
            'dar_de_baja_publicacion' => null,
            'justificacion_publicacion' => null,
            'fecha_respuesta' => now(),
        ]);
    }

    /**
     * Actualizar el estado de la solicitud del vendedor.
     */
    private function actualizarEstadoSolicitud(
        PedidoVendedor $solicitud
    ): void {
        $detalles = $solicitud->detalles()->get();

        $total = $detalles->count();

        $aceptados = $detalles
            ->where('estado_respuesta', 'aceptado')
            ->count();

        $rechazados = $detalles
            ->where('estado_respuesta', 'rechazado')
            ->count();

        if ($total > 0 && $aceptados === $total) {
            $nuevoEstado = 'aceptado';
        } elseif ($total > 0 && $rechazados === $total) {
            $nuevoEstado = 'rechazado';
        } elseif ($aceptados > 0 && $rechazados > 0) {
            $nuevoEstado = 'parcial';
        } else {
            $nuevoEstado = 'rechazado';
        }

        $estadoAnterior = $solicitud->estado;

        $solicitud->estado = $nuevoEstado;
        $solicitud->fecha_respuesta = now();
        $solicitud->save();

        if ($estadoAnterior !== $nuevoEstado) {
            HistorialEstadoPedido::query()->create([
                'id_pedido_vendedor' => $solicitud->id_pedido_vendedor,
                'estado' => $nuevoEstado,
                'comentario' => 'La solicitud fue rechazada automáticamente porque venció el plazo de respuesta de 24 horas.',
                'fecha_cambio' => now(),
                'id_usuario_responsable' => null,
            ]);
        }
    }

    /**
     * Registrar una única incidencia por solicitud vencida.
     */
    private function registrarIncidencia(
        PedidoVendedor $solicitud
    ): void {
        // Orden compartido: vendedor -> usuario vendedor.
        $vendedor = Vendedor::query()
            ->whereKey($solicitud->id_vendedor)
            ->lockForUpdate()
            ->firstOrFail();

        Usuario::query()
            ->whereKey($vendedor->id_usuario)
            ->lockForUpdate()
            ->firstOrFail();

        $incidenciaExistente = DB::table('incidencias_vendedor')
            ->where('id_pedido_vendedor', $solicitud->id_pedido_vendedor)
            ->exists();

        if ($incidenciaExistente) {
            return;
        }

        $ultimoNumero = DB::table('incidencias_vendedor')
            ->where('id_vendedor', $vendedor->id_vendedor)
            ->max('numero_incidente_total');

        $numeroTotal = ((int) $ultimoNumero) + 1;

        // El sistema contempla un máximo de tres ciclos de nueve incidentes.
        if ($numeroTotal > 27) {
            return;
        }

        $ciclo = intdiv($numeroTotal - 1, 9) + 1;
        $numeroCiclo = (($numeroTotal - 1) % 9) + 1;

        DB::table('incidencias_vendedor')->insert([
            'id_vendedor' => $vendedor->id_vendedor,
            'id_pedido_vendedor' => $solicitud->id_pedido_vendedor,
            'numero_incidente_total' => $numeroTotal,
            'ciclo' => $ciclo,
            'numero_incidente_ciclo' => $numeroCiclo,
            'fecha_incidente' => now(),
            'created_at' => now(),

        ]);
        $this->aplicarSancionPorIncidencia(
            $vendedor,
            $solicitud,
            $ciclo,
            $numeroCiclo
        );
    }

    /**
     * Notificar al comprador sobre el vencimiento.
     */
    private function notificarComprador(
        PedidoVendedor $solicitud
    ): void {
        $pedido = Pedido::query()
            ->whereKey($solicitud->id_pedido)
            ->firstOrFail();

        $yaNotificado = Notificacion::query()
            ->where('id_pedido_vendedor', $solicitud->id_pedido_vendedor)
            ->where('tipo', 'solicitud_vendedor_vencida')
            ->exists();

        if ($yaNotificado) {
            return;
        }

        $this->notificacionService->registrar(
            Usuario::query()->findOrFail($pedido->id_comprador),
            'solicitud_vendedor_vencida',
            'El vendedor no respondió tu solicitud dentro de las 24 horas. Los productos pendientes fueron rechazados y sus reservas de inventario liberadas.',
            $solicitud->id_pedido_vendedor
        );
    }

    /**
     * Actualizar el estado agregado del pedido general.
     */
    private function actualizarEstadoPedidoGeneral(
        int $idPedido
    ): void {
        $pedido = Pedido::query()
            ->whereKey($idPedido)
            ->lockForUpdate()
            ->firstOrFail();

        $estados = $pedido->pedidosVendedor()
            ->pluck('estado');

        $total = $estados->count();

        $pendientes = $estados->filter(
            fn ($estado) => $estado === 'pendiente'
        )->count();

        $enProceso = $estados->filter(
            fn ($estado) => $estado === 'en_proceso'
        )->count();

        $aceptados = $estados->filter(
            fn ($estado) => $estado === 'aceptado'
        )->count();

        $rechazados = $estados->filter(
            fn ($estado) => $estado === 'rechazado'
        )->count();

        if ($total > 0 && $aceptados === $total) {
            $nuevoEstado = 'aceptado';
        } elseif ($total > 0 && $rechazados === $total) {
            $nuevoEstado = 'rechazado';
        } elseif ($pendientes > 0 || $enProceso > 0) {
            $nuevoEstado = 'en_proceso';
        } elseif ($aceptados > 0 && $rechazados > 0) {
            $nuevoEstado = 'parcial';
        } else {
            $nuevoEstado = 'parcial';
        }

        $pedido->estado_general = $nuevoEstado;
        $pedido->save();
    }

    /**
     * Aplicar las amonestaciones y sanciones según el ciclo.
     */
    private function aplicarSancionPorIncidencia(
        Vendedor $vendedor,
        PedidoVendedor $solicitud,
        int $ciclo,
        int $numeroCiclo
    ): void {
        $tipoAmonestacion = match ($numeroCiclo) {
            3 => 'amonestacion_primera',
            6 => 'amonestacion_segunda',
            9 => 'amonestacion_tercera',
            default => null,
        };

        if ($tipoAmonestacion !== null) {
            DB::table('sanciones_vendedor')->insertOrIgnore([
                'id_vendedor' => $vendedor->id_vendedor,
                'ciclo' => $ciclo,
                'incidente_umbral' => $numeroCiclo,
                'tipo' => $tipoAmonestacion,
                'aplicada_en' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $mensajesAmonestacion = [
                'amonestacion_primera' => 'Has recibido tu primera amonestación del ciclo '.$ciclo.' por incumplir el plazo de respuesta de una solicitud.',
                'amonestacion_segunda' => 'Has recibido tu segunda amonestación del ciclo '.$ciclo.'. Si continúan los incumplimientos, se aplicarán sanciones adicionales.',
                'amonestacion_tercera' => 'Has recibido tu tercera amonestación del ciclo '.$ciclo.'. Has alcanzado el umbral de amonestaciones correspondiente.',
            ];

            $this->notificarVendedor(
                $vendedor,
                $solicitud,
                $tipoAmonestacion,
                $mensajesAmonestacion[$tipoAmonestacion]
            );
        }

        if ($numeroCiclo !== 9) {
            return;
        }

        if (in_array($ciclo, [1, 2], true)) {
            $fechaInicio = now();
            $fechaFin = $fechaInicio->copy()->addDays(15);

            $vendedor->suspendido_hasta = $fechaFin;
            $vendedor->save();

            DB::table('sanciones_vendedor')->insertOrIgnore([
                'id_vendedor' => $vendedor->id_vendedor,
                'ciclo' => $ciclo,
                'incidente_umbral' => 9,
                'tipo' => 'suspension_15_dias',
                'fecha_inicio' => $fechaInicio,
                'fecha_fin' => $fechaFin,
                'aplicada_en' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->notificarVendedor(
                $vendedor,
                $solicitud,
                'suspension_vendedor_15_dias',
                'Tu capacidad de vender ha sido suspendida durante 15 días al completar el ciclo '.$ciclo.' de incumplimientos. Tu cuenta de comprador permanece activa.'
            );

            return;
        }

        if ($ciclo === 3) {
            $usuario = Usuario::query()
                ->whereKey($vendedor->id_usuario)
                ->lockForUpdate()
                ->firstOrFail();

            $rolVendedor = Rol::query()
                ->where('nombre', 'vendedor')
                ->firstOrFail();

            // Retirar únicamente la capacidad de vender.
            $usuario->roles()->detach($rolVendedor->id_rol);

            $vendedor->inhabilitado_permanentemente = true;
            $vendedor->save();

            DB::table('sanciones_vendedor')->insertOrIgnore([
                'id_vendedor' => $vendedor->id_vendedor,
                'ciclo' => 3,
                'incidente_umbral' => 9,
                'tipo' => 'inhabilitacion_permanente',
                'aplicada_en' => now(),
                'created_at' => now(),
                'updated_at' => now(),
            ]);

            $this->notificarVendedor(
                $vendedor,
                $solicitud,
                'inhabilitacion_permanente_vendedor',
                'Tu perfil de vendedor ha sido inhabilitado permanentemente al completar el tercer ciclo de incumplimientos. Se ha retirado tu capacidad de vender, pero puedes continuar utilizando tu cuenta como comprador.'
            );
        }
    }

    /**
     * Registrar una notificación al vendedor sin duplicarla por solicitud.
     */
    private function notificarVendedor(
        Vendedor $vendedor,
        PedidoVendedor $solicitud,
        string $tipo,
        string $mensaje
    ): void {
        $yaNotificado = Notificacion::query()
            ->where('id_pedido_vendedor', $solicitud->id_pedido_vendedor)
            ->where('tipo', $tipo)
            ->exists();

        if ($yaNotificado) {
            return;
        }

        $usuario = Usuario::query()
            ->whereKey($vendedor->id_usuario)
            ->firstOrFail();

        $this->notificacionService->registrar(
            $usuario,
            $tipo,
            $mensaje,
            $solicitud->id_pedido_vendedor
        );
    }
}
