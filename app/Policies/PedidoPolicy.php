<?php

namespace App\Policies;

use App\Models\Pedido;
use App\Models\Usuario;

class PedidoPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->activo && $usuario->eliminado_en === null;
    }

    public function view(Usuario $usuario, Pedido $pedido): bool
    {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        return $this->esAdministrador($usuario)
            || $pedido->id_comprador === $usuario->id_usuario;
    }

    public function create(Usuario $usuario): bool
    {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        return $usuario->roles()
            ->where('roles.nombre', 'comprador')
            ->exists();
    }

    private function esAdministrador(Usuario $usuario): bool
    {
        return $usuario->roles()
            ->where('roles.nombre', 'administrador')
            ->exists();
    }
}
