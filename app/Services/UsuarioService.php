<?php

namespace App\Services;

use App\Models\Rol;
use App\Models\Usuario;
use App\Models\Vendedor;
use Illuminate\Auth\Access\AuthorizationException;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

class UsuarioService
{
    /**
     * Asignar un rol permitido sin eliminar los existentes.
     * El rol vendedor solamente se asigna mediante convertirEnVendedor().
     */
    public function asignarRol(Usuario $usuario, string $nombreRol): void
    {
        if ($nombreRol === 'administrador' || $nombreRol === 'vendedor') {
            throw new AuthorizationException(
                'Este rol requiere una operación de autorización específica.'
            );
        }

        if ($nombreRol !== 'comprador') {
            throw new \InvalidArgumentException('El rol indicado no es válido.');
        }

        $rol = $this->obtenerRol($nombreRol);

        $usuario->roles()->syncWithoutDetaching([$rol->id_rol]);
    }

    /**
     * Convertir una cuenta activa en vendedor.
     * Conserva el rol comprador y crea un perfil comercial activo.
     */
    public function convertirEnVendedor(
        Usuario $usuario,
        string $nombreComercial,
        ?string $descripcion = null,
        ?string $telefonoContacto = null
    ): Vendedor {
        if (! $this->estaActivo($usuario)) {
            throw new AuthorizationException(
                'No puedes convertir una cuenta inactiva en vendedor.'
            );
        }

        if (trim($nombreComercial) === '') {
            throw new \InvalidArgumentException(
                'El nombre comercial es obligatorio.'
            );
        }

        return DB::transaction(function () use (
            $usuario,
            $nombreComercial,
            $descripcion,
            $telefonoContacto
        ) {
            $vendedorExistente = $usuario->vendedor()
                ->lockForUpdate()
                ->first();

            if ($vendedorExistente) {
                if ($vendedorExistente->inhabilitado_permanentemente) {
                    throw new AuthorizationException(
                        'Esta cuenta tiene una inhabilitación comercial permanente.'
                    );
                }

                throw new AuthorizationException(
                    'Ya existe un perfil comercial para esta cuenta. '
                    . 'Utiliza la opción de reactivación si está inactivo.'
                );
            }

            $vendedor = $usuario->vendedor()->create([
                'nombre_comercial' => $nombreComercial,
                'descripcion' => $descripcion,
                'telefono_contacto' => $telefonoContacto,
                'estado' => 'activo',
            ]);

            $rolComprador = $this->obtenerRol('comprador');
            $rolVendedor = $this->obtenerRol('vendedor');

            $usuario->roles()->syncWithoutDetaching([
                $rolComprador->id_rol,
                $rolVendedor->id_rol,
            ]);
            return $vendedor;
        });
    }

    /**
     * Desactivar el perfil comercial sin eliminar información.
     * El usuario conserva sus roles y puede seguir comprando.
     */
    public function desactivarPerfilVendedor(Usuario $usuario): Vendedor
    {
        return DB::transaction(function () use ($usuario) {
            $vendedor = $usuario->vendedor()->first();

            if (! $vendedor) {
                throw (new ModelNotFoundException())
                    ->setModel(Vendedor::class);
            }

            $vendedor->estado = 'inactivo';
            $vendedor->save();

            return $vendedor;
        });
    }

    /**
     * Reactivar un perfil comercial existente.
     */
    public function reactivarPerfilVendedor(Usuario $usuario): Vendedor
    {
        if (! $this->estaActivo($usuario)) {
            throw new AuthorizationException(
                'No puedes reactivar el perfil de una cuenta inactiva.'
            );
        }

        return DB::transaction(function () use ($usuario) {
            $vendedor = $usuario->vendedor()->first();

            if (! $vendedor) {
                throw (new ModelNotFoundException())
                    ->setModel(Vendedor::class);
            }

            if ($vendedor->inhabilitado_permanentemente) {
                throw new AuthorizationException(
                    'Tu perfil comercial está inhabilitado permanentemente.'
                );
            }

            if (
                $vendedor->suspendido_hasta !== null
                && $vendedor->suspendido_hasta->isFuture()
            ) {
                throw new AuthorizationException(
                    'No puedes reactivar tu perfil comercial mientras esté vigente la suspensión.'
                );
            }

            $rolComprador = $this->obtenerRol('comprador');
            $rolVendedor = $this->obtenerRol('vendedor');

            $usuario->roles()->syncWithoutDetaching([
                $rolComprador->id_rol,
                $rolVendedor->id_rol,
            ]);

            $vendedor->estado = 'activo';
            $vendedor->save();

            return $vendedor;
        });
    }

    /**
     * Comprobar si el usuario tiene un rol determinado.
     */
    public function tieneRol(Usuario $usuario, string $nombreRol): bool
    {
        return $usuario->roles()
            ->where('roles.nombre', $nombreRol)
            ->exists();
    }

    /**
     * Comprobar si la cuenta está activa.
     */
    public function estaActivo(Usuario $usuario): bool
    {
        return (bool) $usuario->activo
            && $usuario->eliminado_en === null;
    }


    /**
     * Obtener un rol existente por su nombre.
     */
    private function obtenerRol(string $nombreRol): Rol
    {
        $rol = Rol::query()
            ->where('nombre', $nombreRol)
            ->first();

        if (! $rol) {
            throw (new ModelNotFoundException())
                ->setModel(Rol::class, [$nombreRol]);
        }

        return $rol;
    }

    /**
     * Suspender temporalmente una cuenta.
     */
    public function suspenderCuenta(Usuario $usuario): void
    {
        DB::transaction(function () use ($usuario) {
            $cuenta = Usuario::query()
                ->lockForUpdate()
                ->findOrFail($usuario->getKey());

            if ($cuenta->eliminado_en !== null) {
                throw new AuthorizationException(
                    'Una cuenta eliminada no puede suspenderse.'
                );
            }

            $cuenta->activo = false;
            $cuenta->remember_token = null;
            $cuenta->save();
        });
    }

    /**
     * Reactivar una cuenta suspendida.
     */
    public function reactivarCuenta(Usuario $usuario): void
    {
        DB::transaction(function () use ($usuario) {
            $cuenta = Usuario::query()
                ->lockForUpdate()
                ->findOrFail($usuario->getKey());

            if ($cuenta->eliminado_en !== null) {
                throw new AuthorizationException(
                    'Una cuenta eliminada no puede reactivarse.'
                );
            }

            $cuenta->activo = true;
            $cuenta->save();
        });
    }

    /**
     * Eliminar una cuenta respetando su historial comercial.
     *
     * Devuelve true si se eliminó físicamente y false si se anonimizaron
     * sus datos para conservar las relaciones históricas.
     */
    public function eliminarCuenta(Usuario $usuario): bool
    {
        return DB::transaction(function () use ($usuario) {
            $cuenta = Usuario::query()
                ->lockForUpdate()
                ->findOrFail($usuario->getKey());

            if ($cuenta->eliminado_en !== null) {
                throw new AuthorizationException(
                    'Esta cuenta ya fue eliminada.'
                );
            }

            $idUsuario = $cuenta->id_usuario;

            $vendedor = $cuenta->vendedor()
                ->lockForUpdate()
                ->first();

            $tienePedidosComoComprador = DB::table('pedidos')
                ->where('id_comprador', $idUsuario)
                ->exists();

            $tieneHistorialDeEstados = DB::table('historial_estados_pedido')
                ->where('id_usuario_responsable', $idUsuario)
                ->exists();

            $tieneHistorialDeRespuestas = DB::table('historial_respuestas_producto')
                ->where('id_usuario_responsable', $idUsuario)
                ->exists();

            $tieneNotificaciones = DB::table('notificaciones')
                ->where('id_usuario', $idUsuario)
                ->exists();

            $tieneHistorialComercialVendedor = false;

            if ($vendedor) {
                $tieneProductos = DB::table('productos')
                    ->where('id_vendedor', $vendedor->id_vendedor)
                    ->exists();

                $tienePedidosVendedor = DB::table('pedidos_vendedor')
                    ->where('id_vendedor', $vendedor->id_vendedor)
                    ->exists();

                $tieneHistorialComercialVendedor =
                    $tieneProductos || $tienePedidosVendedor;
            }

            $conservarHistorial =
                $tienePedidosComoComprador
                || $tieneHistorialDeEstados
                || $tieneHistorialDeRespuestas
                || $tieneNotificaciones
                || $tieneHistorialComercialVendedor;

            if (! $conservarHistorial) {
                $cuenta->delete();

                return true;
            }

            $cuenta->forceFill([
                'nombre' => 'Usuario eliminado',
                'apellidos' => 'Cuenta #' . $idUsuario,
                'correo' => 'eliminado+' . $idUsuario . '@tecnomercado.invalid',
                'contrasena' => Str::random(64),
                'correo_verificado_en' => null,
                'activo' => false,
                'eliminado_en' => now(),
                'remember_token' => null,
            ])->save();

            if ($vendedor) {
                $vendedor->forceFill([
                    'nombre_comercial' => 'Tienda eliminada #' . $vendedor->id_vendedor,
                    'descripcion' => null,
                    'telefono_contacto' => null,
                    'estado' => 'inactivo',
                ])->save();

                $vendedor->productos()->update([
                    'activo' => false,
                ]);
            }

            return false;
        });
    }

}
