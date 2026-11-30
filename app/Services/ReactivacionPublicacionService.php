<?php

namespace App\Services;

use App\Models\Producto;
use Illuminate\Support\Facades\DB;

class ReactivacionPublicacionService
{
    public function __construct(
        private readonly NotificacionService $notificacionService
    ) {}

    public function reactivarPublicacionesVencidas(): int
    {
        $idsProductos = Producto::query()
            ->where('activo', false)
            ->whereNotNull('pausada_hasta')
            ->where('pausada_hasta', '<=', now())
            ->pluck('id_producto');

        $reactivadas = 0;

        foreach ($idsProductos as $idProducto) {
            $reactivada = DB::transaction(function () use ($idProducto) {
                $producto = Producto::query()
                    ->whereKey($idProducto)
                    ->lockForUpdate()
                    ->first();

                if (
                    ! $producto
                    || $producto->activo
                    || ! $producto->pausada_hasta
                    || $producto->pausada_hasta->isFuture()
                ) {
                    return false;
                }

                $producto->load('vendedor.usuario');

                $producto->activo = true;
                $producto->pausada_hasta = null;
                $producto->save();

                $usuarioVendedor = $producto->vendedor?->usuario;

                if ($usuarioVendedor) {
                    $this->notificacionService->registrar(
                        $usuarioVendedor,
                        'publicacion_reactivada',
                        "Tu publicación «{$producto->nombre}» se reactivó automáticamente después del periodo de pausa."
                    );
                }

                return true;
            }, 3);

            if ($reactivada) {
                $reactivadas++;
            }
        }

        return $reactivadas;
    }
}
