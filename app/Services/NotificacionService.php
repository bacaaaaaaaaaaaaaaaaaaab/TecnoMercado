<?php

namespace App\Services;

use App\Jobs\EnviarCorreoNotificacion;
use App\Models\Notificacion;
use App\Models\Usuario;
use Illuminate\Database\Eloquent\Collection;

class NotificacionService
{
    /**
     * Registrar una notificación y programar su envío por correo.
     */
    public function registrar(
        Usuario $usuario,
        string $tipo,
        string $mensaje,
        ?int $idPedidoVendedor = null,
        ?int $idDetallePedido = null
    ): Notificacion {
        $notificacion = $usuario->notificaciones()->create([
            'id_pedido_vendedor' => $idPedidoVendedor,
            'id_detalle_pedido' => $idDetallePedido,
            'tipo' => $tipo,
            'mensaje' => $mensaje,
            'leida' => false,
        ]);

        EnviarCorreoNotificacion::dispatch(
            $notificacion->id_notificacion
        )->afterCommit();

        return $notificacion;
    }

    /**
     * Obtener las notificaciones recientes de un usuario.
     */
    public function obtenerNotificaciones(
        Usuario $usuario,
        int $limite = 20
    ): Collection {
        $limite = max(1, min($limite, 100));

        return $usuario->notificaciones()
            ->orderByDesc('created_at')
            ->orderByDesc('id_notificacion')
            ->limit($limite)
            ->get();
    }

    /**
     * Marcar una notificación propia como leída.
     */
    public function marcarComoLeida(
        Usuario $usuario,
        int $idNotificacion
    ): Notificacion {
        $notificacion = $usuario->notificaciones()
            ->whereKey($idNotificacion)
            ->firstOrFail();

        if (! $notificacion->leida) {
            $notificacion->leida = true;
            $notificacion->fecha_lectura = now();
            $notificacion->save();
        }

        return $notificacion->refresh();
    }

    /**
     * Marcar todas las notificaciones propias como leídas.
     */
    public function marcarTodasComoLeidas(Usuario $usuario): int
    {
        return $usuario->notificaciones()
            ->where('leida', false)
            ->update([
                'leida' => true,
                'fecha_lectura' => now(),
            ]);
    }

    /**
     * Contar las notificaciones pendientes de lectura.
     */
    public function contarNoLeidas(Usuario $usuario): int
    {
        return $usuario->notificaciones()
            ->where('leida', false)
            ->count();
    }
}
