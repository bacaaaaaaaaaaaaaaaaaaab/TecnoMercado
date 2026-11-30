# Etapa 8. Autenticación y autorización

## 1. Objetivo

Consolidar la autenticación y autorización del backend de TecnoMercado, verificando que cada usuario pueda realizar únicamente las operaciones permitidas por su cuenta, sus roles y la propiedad de los recursos.

Se priorizó la protección en los servicios existentes y las Policies de Laravel, sin anticipar la creación de controladores ni rutas comerciales que corresponden a etapas posteriores.

## 2. Autenticación con el modelo Usuario

Se verificó la configuración de autenticación personalizada del proyecto:

- El modelo autenticable es `App\Models\Usuario`.
- El inicio de sesión utiliza el campo `correo`.
- La contraseña se verifica contra el atributo `contrasena` mediante `Hash::check`.
- Se rechaza el acceso de cuentas inexistentes, inactivas o eliminadas.
- Se conserva el mecanismo de recordar sesión mediante `remember_token`.
- Se mantiene la limitación de intentos de inicio de sesión.
- El registro público asigna el rol comprador y no permite asignar el rol administrador.

Se verificó también el funcionamiento del cierre de sesión, la protección del dashboard y la configuración de Fortify.

La verificación de correo electrónico y la autenticación de dos factores permanecen deshabilitadas en la configuración actual.

## 3. Middleware y protección de cuentas

Se revisaron los mecanismos de protección de rutas y sesiones:

- `VerificarCuentaActiva` comprueba que la cuenta autenticada continúe activa y no haya sido eliminada.
- Cuando una cuenta deja de cumplir estas condiciones, se cierra su sesión y se invalida el estado correspondiente.
- `VerificarRol` permite restringir el acceso de acuerdo con los roles autorizados.
- Los alias de middleware se encuentran registrados en `bootstrap/app.php`.

Las pruebas confirmaron que las cuentas inactivas y eliminadas no pueden utilizar las operaciones protegidas.

## 4. Policies de autorización

Se revisaron y validaron las siguientes Policies:

**PedidoPolicy**

- Permite consultar los pedidos de acuerdo con la propiedad del comprador y los permisos administrativos de consulta.
- Restringe la creación de pedidos a usuarios activos con rol comprador.

**PedidoVendedorPolicy**

- Restringe la consulta de solicitudes de acuerdo con el rol y la propiedad del vendedor.
- Permite modificar solicitudes únicamente al vendedor propietario que pueda operar comercialmente.
- Bloquea las operaciones de vendedores suspendidos, perfiles inactivos e inhabilitados permanentemente.

**ProductoPolicy**

- Restringe la administración de productos al vendedor propietario.
- Comprueba que el perfil comercial pueda operar.
- Permite las consultas administrativas previstas sin conceder automáticamente permisos de modificación.

Se verificó el registro y reconocimiento de las Policies mediante el sistema de autorización de Laravel.

## 5. Integración de autorización en los servicios

Se confirmó que `PedidoService` aplica `PedidoPolicy` al generar pedidos.

También se verificó que `ProductoService` aplica `ProductoPolicy` en las operaciones de creación, actualización, desactivación, reactivación y eliminación.

Se corrigió `RespuestaVendedorService`, que anteriormente comprobaba manualmente la propiedad y el estado de la cuenta, pero no aplicaba `PedidoVendedorPolicy`.

La integración utiliza el usuario recuperado de la base de datos y el vendedor bloqueado dentro de la transacción. Se establece la relación del vendedor en la solicitud y se ejecuta la autorización de la operación `update`.

Con ello, la respuesta de solicitudes queda protegida también frente a vendedores suspendidos e inhabilitados permanentemente, conservando las comprobaciones existentes y el procesamiento transaccional.

## 6. Alcance de la autorización en los demás servicios

Se revisaron los servicios existentes para determinar si requerían cambios adicionales:

- `CarritoService` y `FavoritoService` operan sobre las relaciones del usuario y comprueban el estado activo de la cuenta.
- `InventarioService` limita las operaciones a productos del propio vendedor y perfiles activos. No se agregó una restricción por suspensión comercial porque no existe una regla de negocio que prohíba el mantenimiento del inventario durante ese periodo.
- `CategoriaService` no recibe actualmente un usuario responsable. Su autorización administrativa se integrará cuando se implementen los endpoints o componentes que permitan acceder a esas operaciones.
- Los procesos automáticos de vencimiento y reactivación no representan acciones iniciadas directamente por usuarios.

La inspección confirmó que las rutas comerciales y los controladores comerciales propios todavía no están implementados. Por tanto, las Policies de consulta se conectarán a sus respectivos endpoints o componentes cuando se desarrollen esas funcionalidades.

No se crearon rutas ni controladores anticipadamente.

## 7. Pruebas de autenticación y autorización

Se incorporaron pruebas para comprobar el comportamiento de autenticación y los permisos de cada tipo de usuario.

Entre los escenarios validados se encuentran:

- Inicio de sesión correcto e incorrecto.
- Rechazo de cuentas inexistentes, inactivas o eliminadas.
- Cierre de sesión y recordar sesión.
- Protección del dashboard.
- Registro público con rol comprador.
- Restricciones de acceso por propiedad y rol.
- Restricciones para vendedores suspendidos.
- Restricciones para perfiles comerciales inactivos.
- Restricciones para vendedores inhabilitados permanentemente.
- Permisos administrativos de consulta sin autorización automática para modificar recursos.

Se agregaron dos pruebas específicas para verificar que un vendedor suspendido o inhabilitado permanentemente no pueda actualizar solicitudes propias.

## 8. Resultado de validación

Las validaciones focalizadas de la integración final fueron:

| Prueba | Resultado |
|---|---:|
| `AutorizacionPoliciesTest` | 11 aprobadas |
| `RespuestaVendedorServiceTest` | 7 aprobadas |
| Total focalizado | 18 aprobadas |
| Aserciones focalizadas | 62 |
| Errores | 0 |

Posteriormente se ejecutó la suite integral del proyecto:

| Resultado integral | Cantidad |
|---|---:|
| Pruebas aprobadas | 165 |
| Pruebas omitidas | 13 |
| Pruebas fallidas | 0 |
| Aserciones | 434 |
| Duración | 13.04 segundos |

Las 13 pruebas omitidas corresponden a funcionalidades de verificación de correo electrónico y autenticación de dos factores que no están habilitadas en la configuración actual de Fortify.

La suite integral finalizó correctamente, sin pruebas fallidas.

## 9. Conclusión

La Etapa 8 queda validada técnicamente. El backend cuenta con autenticación personalizada mediante el modelo `Usuario`, protección de cuentas, middleware de roles, Policies para pedidos, solicitudes y productos, e integración de las reglas de autorización en los servicios comerciales existentes.

También se corrigió la falta de aplicación de `PedidoVendedorPolicy` en `RespuestaVendedorService`, y se verificaron las restricciones para vendedores suspendidos e inhabilitados permanentemente.

La suite integral terminó con 165 pruebas aprobadas, 13 omitidas, ninguna fallida y 434 aserciones.

**Estado: Etapa 8 terminada y validada técnicamente.** La siguiente etapa queda pendiente de confirmación antes de comenzar su implementación.
