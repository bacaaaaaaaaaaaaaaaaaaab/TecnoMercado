<?php

namespace App\Services;

use App\Models\PedidoVendedor;
use App\Models\Usuario;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class CodigoEntregaService
{
    public function __construct(
        private NotificacionService $notificacionService
    ) {
    }

    /**
     * Genera un código único para una tienda dentro del pedido general.
     *
     * Sólo se genera cuando:
     * - Todos los productos tienen respuesta.
     * - Existe al menos un producto aceptado.
     * - Todavía no existe un código.
     */
    public function generarSiCorresponde(
        PedidoVendedor $solicitud
    ): ?string {
        $solicitud->refresh();

        if ($solicitud->codigo_entrega !== null) {
            return null;
        }

        if ($solicitud->fecha_entrega !== null) {
            return null;
        }

        $detalles = $solicitud->detalles()
            ->get(['estado_respuesta']);

        if ($detalles->isEmpty()) {
            return null;
        }

        $hayPendientes = $detalles->contains(
            fn ($detalle) =>
                $detalle->estado_respuesta === 'pendiente'
        );

        if ($hayPendientes) {
            return null;
        }

        $hayAceptados = $detalles->contains(
            fn ($detalle) =>
                $detalle->estado_respuesta === 'aceptado'
        );

        if (! $hayAceptados) {
            return null;
        }

        $codigo = str_pad(
            (string) random_int(0, 999999),
            6,
            '0',
            STR_PAD_LEFT
        );

        $solicitud->codigo_entrega = $codigo;
        $solicitud->save();

        $solicitud->loadMissing('pedido.comprador');

        $comprador = $solicitud->pedido?->comprador;

        if ($comprador) {
            $this->notificacionService->registrar(
                $comprador,
                'codigo_entrega_generado',
                'Tu código de verificación para recibir los productos de una tienda ya está disponible.',
                $solicitud->id_pedido_vendedor
            );
        }

        return $codigo;
    }

    /**
     * Comprueba el código y confirma la entrega de una tienda.
     */
    public function confirmarEntrega(
        Usuario $usuario,
        int $idPedidoVendedor,
        string $codigo
    ): PedidoVendedor {
        $codigo = trim($codigo);

        if (! preg_match('/^\d{6}$/', $codigo)) {
            throw ValidationException::withMessages([
                'codigo' => 'El código debe contener exactamente seis dígitos.',
            ]);
        }

        return DB::transaction(function () use (
            $usuario,
            $idPedidoVendedor,
            $codigo
        ) {
            $solicitud = PedidoVendedor::query()
                ->where('id_pedido_vendedor', $idPedidoVendedor)
                ->whereHas('vendedor', function ($query) use ($usuario) {
                    $query->where('id_usuario', $usuario->id_usuario);
                })
                ->lockForUpdate()
                ->firstOrFail();

            if ($solicitud->fecha_entrega !== null) {
                throw ValidationException::withMessages([
                    'codigo' => 'Esta entrega ya fue confirmada.',
                ]);
            }

            if (! $solicitud->codigo_entrega) {
                throw ValidationException::withMessages([
                    'codigo' => 'Esta solicitud todavía no tiene un código de entrega.',
                ]);
            }

            if (! hash_equals(
                (string) $solicitud->codigo_entrega,
                $codigo
            )) {
                throw ValidationException::withMessages([
                    'codigo' => 'El código ingresado es incorrecto.',
                ]);
            }

            $hayAceptados = $solicitud->detalles()
                ->where('estado_respuesta', 'aceptado')
                ->exists();

            if (! $hayAceptados) {
                throw ValidationException::withMessages([
                    'codigo' => 'Esta solicitud no tiene productos aceptados para entregar.',
                ]);
            }

            $solicitud->fecha_entrega = now();

            $solicitud->id_usuario_confirma_entrega =
                $usuario->id_usuario;

            $solicitud->save();

            $solicitud->loadMissing('pedido.comprador');

            $comprador = $solicitud->pedido?->comprador;

            if ($comprador) {
                $this->notificacionService->registrar(
                    $comprador,
                    'entrega_confirmada',
                    'El vendedor confirmó la entrega de los productos de su tienda.',
                    $solicitud->id_pedido_vendedor
                );
            }

            return $solicitud->fresh([
                'pedido.comprador',
                'vendedor.usuario',
                'detalles.producto',
            ]);
        });
    }
}
