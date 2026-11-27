<?php

namespace App\Policies;

use App\Models\PedidoVendedor;
use App\Models\Usuario;
use App\Models\Vendedor;

class PedidoVendedorPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        return $this->esAdministrador($usuario)
            || $usuario->vendedor()->exists();
    }

    public function view(
        Usuario $usuario,
        PedidoVendedor $pedidoVendedor
    ): bool {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        return $this->esAdministrador($usuario)
            || $pedidoVendedor->vendedor?->id_usuario === $usuario->id_usuario;
    }

    public function update(
        Usuario $usuario,
        PedidoVendedor $pedidoVendedor
    ): bool {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        $vendedor = $pedidoVendedor->vendedor;

        return $vendedor !== null
            && (int) $vendedor->id_usuario === (int) $usuario->id_usuario
            && $this->puedeOperarComercialmente($vendedor);
    }

    /**
     * Comprobar si el vendedor puede responder solicitudes.
     */
    private function puedeOperarComercialmente(Vendedor $vendedor): bool
    {
        return $vendedor->estado === 'activo'
            && ! $vendedor->inhabilitado_permanentemente
            && (
                $vendedor->suspendido_hasta === null
                || ! $vendedor->suspendido_hasta->isFuture()
            );
    }

    private function esAdministrador(Usuario $usuario): bool
    {
        return $usuario->roles()
            ->where('roles.nombre', 'administrador')
            ->exists();
    }
}
