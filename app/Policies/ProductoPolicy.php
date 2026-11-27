<?php

namespace App\Policies;

use App\Models\Producto;
use App\Models\Usuario;
use App\Models\Vendedor;

class ProductoPolicy
{
    public function viewAny(Usuario $usuario): bool
    {
        return $usuario->activo && $usuario->eliminado_en === null;
    }

    public function view(Usuario $usuario, Producto $producto): bool
    {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        return (bool) $producto->activo
            || $this->esAdministrador($usuario)
            || $producto->vendedor?->id_usuario === $usuario->id_usuario;
    }

    public function create(Usuario $usuario): bool
    {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        $vendedor = $usuario->vendedor()->first();

        return $vendedor !== null
            && $this->puedeOperarComercialmente($vendedor);
    }

    public function update(Usuario $usuario, Producto $producto): bool
    {
        if (! $usuario->activo || $usuario->eliminado_en !== null) {
            return false;
        }

        $vendedor = $producto->vendedor;

        return $vendedor !== null
            && (int) $vendedor->id_usuario === (int) $usuario->id_usuario
            && $this->puedeOperarComercialmente($vendedor);
    }

    public function delete(Usuario $usuario, Producto $producto): bool
    {
        return $this->update($usuario, $producto);
    }

    /**
     * Comprobar si el vendedor puede realizar operaciones comerciales.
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
