# TecnoMercado

# Reporte técnico de desarrollo del backend

**Proyecto:** TecnoMercado  
**Institución:** Instituto Tecnológico Superior de Motul  
**Carrera:** Ingeniería en Sistemas Computacionales  
**Semestre:** Séptimo  
**Grupo:** A  
**Docente:** Walter Iván Manzanilla Yuit  
**Repositorio:** https://github.com/bacaaaaaaaaaaaaaaaaaaab/TecnoMercado.git  
**Directorio local:** `C:\Proyectos\TecnoMercadoLaravel`  
**Periodo documentado:** Octubre – noviembre de 2026  
**Estado:** Backend cerrado para iniciar la integración del frontend. La validación integral queda para una etapa posterior.

---

# 1. Introducción

El presente documento reúne el trabajo realizado durante el desarrollo del backend de TecnoMercado, una plataforma de comercio electrónico de tipo marketplace multivendedor.

El propósito del backend es administrar los usuarios, roles, vendedores, productos, categorías, inventarios, carritos, pedidos, respuestas de vendedores, notificaciones, historiales y reglas de seguridad necesarias para el funcionamiento de la plataforma.

El desarrollo se realizó mediante Laravel y PHP, utilizando MySQL como sistema gestor de base de datos. Se eligió Livewire, Blade y Tailwind CSS para la futura construcción e integración de las interfaces.

Durante el desarrollo se trabajó en el diseño de la base de datos, la revisión de las relaciones, los modelos Eloquent, los servicios de negocio, la autenticación, la autorización, los procesos comerciales y la preparación de pruebas automatizadas.

Este reporte consolida los avances registrados en las conversaciones de trabajo tituladas **«Justificación tablas de relaciones»**, desde las primeras etapas de diseño hasta la conversación 80.

# 2. Tecnologías utilizadas

| Tecnología             | Función                                    |
| ---------------------- | ------------------------------------------ |
| Laravel 13.39.0        | Framework principal del backend            |
| PHP 8.5.0 NTS          | Lenguaje de programación                   |
| MySQL 8.4.11           | Sistema gestor de base de datos            |
| Composer 2.8.12        | Administración de dependencias             |
| Livewire 4.1           | Integración de lógica y vistas dinámicas   |
| Blade                  | Sistema de plantillas                      |
| Tailwind CSS           | Estilos de interfaz                        |
| Laravel Fortify 1.37.2 | Autenticación                              |
| Flux 2.13.1            | Componentes de interfaz del starter kit    |
| Git 2.45.1             | Control de versiones                       |
| GitHub                 | Repositorio remoto                         |
| PhpStorm               | Desarrollo del servidor                    |
| WebStorm               | Entorno previsto para el trabajo de vistas |

Se decidió mantener Laravel con Livewire y Blade, sin incorporar Vue como framework del frontend.

# 3. Diseño y estructura de la base de datos

## 3.1 Diseño inicial

El proyecto se planteó como un marketplace en el que diferentes vendedores pueden publicar y administrar sus propios productos.

Una característica fundamental del diseño consiste en permitir que un comprador genere un pedido general que se divide en solicitudes individuales para cada vendedor.

Esto permite que cada vendedor gestione únicamente los productos que le corresponden, sin perder la relación con el pedido original del comprador.

También se contempló la conservación de precios históricos en los detalles de los pedidos, para evitar que las modificaciones posteriores de los productos alteren la información de compras anteriores.

## 3.2 Tablas de negocio identificadas

Durante las primeras revisiones de la base de datos se identificaron las siguientes 15 tablas principales:

1. `usuarios`
2. `roles`
3. `usuario_roles`
4. `vendedores`
5. `categorias`
6. `productos`
7. `inventarios`
8. `favoritos`
9. `carritos`
10. `items_carrito`
11. `pedidos`
12. `pedidos_vendedor`
13. `detalles_pedido`
14. `notificaciones`
15. `historial_estados_pedido`

Adicionalmente, se identificaron tablas de infraestructura generadas o utilizadas por Laravel para autenticación, sesiones, caché, colas y otras funciones del framework.

En una auditoría inicial se registraron 25 tablas en la base de datos y 168 columnas. En ese momento se habían identificado 21 migraciones ejecutadas.

Estas cifras corresponden a aquella revisión inicial y no deben interpretarse como un conteo definitivo del esquema después de las ampliaciones posteriores.

## 3.3 Relaciones principales

Se diseñaron y revisaron las relaciones necesarias para mantener la integridad del marketplace:

- Un usuario puede tener uno o varios roles.
- Un usuario puede contar con un perfil de vendedor.
- Un vendedor puede publicar múltiples productos.
- Cada producto pertenece a una categoría y a un vendedor.
- Cada producto cuenta con un registro de inventario.
- Los usuarios pueden registrar productos como favoritos.
- Un usuario puede disponer de un carrito activo.
- El carrito contiene diferentes productos.
- Un comprador puede generar múltiples pedidos.
- Un pedido puede dividirse en múltiples solicitudes de vendedor.
- Cada solicitud de vendedor contiene sus respectivos detalles.
- Los detalles conservan la información histórica de los productos comprados.
- Las notificaciones se relacionan con sus destinatarios y, cuando corresponde, con pedidos o detalles.
- Los historiales conservan los cambios relevantes de los procesos comerciales.

También se revisaron claves primarias, claves foráneas, restricciones de eliminación, índices y relaciones compuestas.

Entre los elementos identificados se encuentran claves compuestas en `usuario_roles` y `favoritos`, así como restricciones de eliminación para proteger los registros comerciales.

## 3.4 Migraciones

Se trabajó con migraciones de Laravel para construir y ampliar el esquema.

Se mantuvo una regla importante durante todo el desarrollo:

**No reconstruir la base de datos, no ejecutar `migrate:fresh` y no modificar migraciones que ya fueron ejecutadas.**

Las ampliaciones posteriores se realizaron mediante migraciones adicionales cuando fueron necesarias.

Entre las migraciones identificadas durante el desarrollo se encuentran:

- `2026_11_02_230422_create_productos_table.php`
- `2026_11_02_230533_create_notificaciones_table.php`
- `2026_11_18_143133_add_responses_to_order_details_and_notifications.php`
- `2026_11_23_042213_agregar_plazo_respuesta_a_pedidos_vendedor_tabla.php`
- `2026_11_23_042214_crear_incidencias_vendedor_tabla.php`
- `2026_11_23_042216_crear_sanciones_vendedor_table.php`
- `2026_11_19_153300_add_eliminado_en_to_usuarios_table.php`

Los nombres anteriores se incluyen como referencias de los archivos identificados durante el trabajo. El estado de ejecución de cada migración posterior debe consultarse en la base de datos si se necesita un inventario definitivo.

# 4. Modelos y relaciones Eloquent

Se trabajó en la estructura de los modelos que representan las entidades principales del negocio.

Entre los modelos identificados están:

- `Usuario`
- `Rol`
- `Vendedor`
- `Categoria`
- `Producto`
- `Inventario`
- `Favorito`
- `Carrito`
- `ItemCarrito`
- `Pedido`
- `PedidoVendedor`
- `DetallePedido`
- `Notificacion`

También se incorporaron estructuras relacionadas con los historiales de respuesta, incidencias y sanciones de vendedores.

Se trabajaron relaciones Eloquent para permitir que los servicios consulten y administren las entidades relacionadas sin duplicar innecesariamente la lógica de acceso a datos.

En particular, el modelo `Producto` contempla relaciones con categoría, vendedor, inventario, favoritos, carrito y detalles de pedido.

También se revisaron los tipos de datos y conversiones, incluyendo el precio decimal y los campos booleanos de activación.

# 5. Autenticación y administración de usuarios

## 5.1 Autenticación

Se integró Laravel Fortify con el modelo de dominio `App\Models\Usuario`.

El sistema utiliza:

- Tabla `usuarios`.
- Clave primaria `id_usuario`.
- Campo `correo` para el inicio de sesión.
- Campo `contrasena` para almacenar la contraseña protegida mediante hash.
- Campo `activo` para controlar el estado de la cuenta.

Se adaptó el proveedor de autenticación para utilizar el modelo `Usuario`, en lugar de depender exclusivamente del modelo predeterminado `User` del starter kit.

## 5.2 Registro de usuarios

Se implementó el flujo de registro público para crear usuarios con rol de comprador.

El registro contempla la creación del carrito activo correspondiente al usuario.

La asignación de privilegios administrativos no se realiza mediante el registro público.

## 5.3 Roles

Se trabajó con los roles del sistema:

- Comprador.
- Vendedor.
- Administrador.

El modelo permite que un usuario conserve su condición de comprador al convertirse en vendedor.

La creación de administradores se mantiene como una operación controlada y no como una opción de registro público.

Se estableció como criterio del proyecto contar con un máximo previsto de tres administradores.

## 5.4 Seguridad de cuentas

Se incorporó el campo `eliminado_en` para distinguir una cuenta eliminada de una cuenta simplemente inactiva.

También se trabajó en:

- Bloqueo del acceso de cuentas inactivas.
- Exclusión de cuentas eliminadas.
- Protección de operaciones según el estado de la cuenta.
- Eliminación segura de usuarios.
- Conservación del historial comercial.
- Anonimización cuando existen registros comerciales que deben conservarse.

La política de eliminación contempla dos posibilidades:

1. Eliminación física cuando no existe historial comercial que deba conservarse.
2. Anonimización cuando existen relaciones comerciales o registros históricos.

La cuenta anonimizada utiliza la identificación `Usuario eliminado` y conserva el registro necesario para mantener la integridad de las operaciones anteriores.

# 6. Roles, permisos y autorización

Se trabajó en la separación entre autenticación y autorización.

La autenticación identifica al usuario que inicia sesión. La autorización determina qué operaciones puede realizar.

Se incorporaron mecanismos basados en:

- Policies.
- Middleware.
- Validación de roles.
- Estado de la cuenta.
- Estado del perfil de vendedor.
- Propiedad de los recursos.

Entre los componentes identificados se encuentran los mecanismos `cuenta.activa` y `rol`.

Se contempló que un vendedor suspendido o inhabilitado pierda sus facultades para operar como vendedor, pero conserve la posibilidad de utilizar las funciones de comprador cuando su cuenta siga activa.

También se trabajó para evitar que un vendedor acceda o modifique productos, solicitudes y recursos pertenecientes a otros vendedores.

# 7. Módulo de vendedores

El módulo de vendedores contempla la relación entre el usuario y su perfil comercial.

Se trabajó con los estados del perfil:

- Activo.
- Inactivo.

La conversión de comprador a vendedor se realiza mediante el flujo `convertirEnVendedor()`, conservando el rol de comprador.

Se implementaron mecanismos para comprobar:

- Que el usuario esté activo.
- Que tenga un perfil de vendedor.
- Que el perfil se encuentre activo.
- Que el vendedor tenga autorización sobre la operación solicitada.

También se incorporaron reglas relacionadas con suspensiones, incidencias y pérdida definitiva de las facultades comerciales.

# 8. Módulo de categorías

Se implementó el servicio `CategoriaService` para gestionar las categorías del catálogo.

Se trabajó en la lógica de administración de categorías y sus relaciones con los productos.

Durante la etapa de desarrollo se registró el resultado siguiente:

**`CategoriaServiceTest.php`: 10 pruebas aprobadas y 16 aserciones.**

Esta actividad quedó registrada como completada dentro de la etapa correspondiente al servicio de categorías.

# 9. Módulo de productos

Se trabajó con el modelo `Producto` y su estructura de almacenamiento.

La migración identificada `2026_11_02_230422_create_productos_table.php` contempla:

- Clave primaria `id_producto`.
- Referencia al vendedor.
- Referencia a la categoría.
- Precio decimal.
- Estado de activación.
- Imagen principal.
- Imágenes adicionales.
- Video opcional.

Se contemplaron siete espacios de imagen y un campo para video.

Los medios son opcionales, de manera que la publicación no depende obligatoriamente de que el vendedor cargue todos los archivos disponibles.

Se trabajó con las relaciones del producto hacia vendedor, categoría, inventario, favoritos, carrito y detalles de pedido.

También se desarrolló `ProductoService` para centralizar las operaciones comerciales sobre los productos.

Entre las reglas consideradas están:

- Validar el vendedor responsable.
- Validar la categoría.
- Controlar el precio.
- Crear el inventario asociado al producto.
- Evitar eliminaciones que comprometan el historial comercial.
- Controlar la publicación y su estado.
- Conservar la relación entre productos y pedidos históricos.

# 10. Módulo de inventario

Se implementó el manejo del inventario mediante el servicio `InventarioService`.

Una de las reglas principales del proyecto es separar el stock físico del stock reservado.

La disponibilidad se calcula mediante:

`stock_disponible = stock_fisico - stock_reservado`

Esto permite distinguir los productos físicamente existentes de aquellos comprometidos en pedidos que todavía están pendientes de resolución.

Se trabajaron las siguientes reglas:

- El inventario se crea al registrar el producto.
- El stock reservado inicia en cero.
- No se permite reservar más unidades de las disponibles.
- No se permite reducir el stock físico por debajo de las unidades reservadas.
- Las reservas se liberan cuando una solicitud es rechazada o vence.
- Las reservas se descuentan del stock físico cuando se acepta la solicitud correspondiente.

Se incorporaron transacciones y bloqueos de registros para proteger las operaciones que modifican el inventario.

# 11. Módulo de favoritos

Se contempló la relación entre usuarios y productos favoritos.

La estructura `favoritos` permite relacionar usuarios con productos y evitar duplicaciones mediante su estructura de claves.

El módulo forma parte de la funcionalidad de usuario y del catálogo.

# 12. Módulo de carrito de compras

Se implementó `CarritoService` para administrar las operaciones del carrito.

El carrito se maneja como un recurso permanente del comprador y conserva su relación con el usuario.

Se trabajaron las operaciones de:

- Agregar productos.
- Actualizar cantidades.
- Quitar productos.
- Vaciar el carrito.
- Consultar los productos agregados.

Se establecieron las siguientes reglas:

1. El servicio no crea automáticamente un carrito cuando no existe.
2. Se detectan productos inexistentes.
3. Se controla la existencia de elementos duplicados.
4. Se valida la disponibilidad del inventario.
5. Se comprueba que la cantidad solicitada sea válida.
6. Las operaciones del carrito no reservan inventario.

La reserva se realiza al generar el pedido, no al agregar un producto al carrito.

Durante el cierre del punto 9 se corrigió el cierre de la transacción de `CarritoService::agregar()` para utilizar tres intentos:

`DB::transaction(..., 3)`

La sintaxis de este archivo fue comprobada posteriormente con PHP.

# 13. Módulo de pedidos multivendedor

Uno de los componentes centrales del backend es `PedidoService`.

El sistema permite que un comprador genere un pedido general con productos de distintos vendedores.

El servicio organiza los productos por vendedor y crea las solicitudes comerciales correspondientes.

La estructura contempla:

- Un pedido general.
- Una o varias solicitudes de vendedor.
- Los detalles correspondientes a cada solicitud.

Al generar el pedido se realizan las operaciones necesarias para:

1. Recuperar el carrito del comprador.
2. Validar los productos y cantidades.
3. Comprobar la disponibilidad.
4. Agrupar los productos por vendedor.
5. Crear el pedido general.
6. Crear las solicitudes individuales de vendedores.
7. Crear los detalles de cada solicitud.
8. Reservar el inventario correspondiente.
9. Vaciar el carrito.
10. Registrar las notificaciones iniciales contempladas por el flujo.

El estado inicial de las solicitudes se maneja como pendiente.

Las operaciones comerciales se organizan mediante transacciones para evitar que una generación parcial deje pedidos e inventarios en estados contradictorios.

También se contempló que las solicitudes de diferentes vendedores puedan resolverse de manera independiente.

# 14. Respuestas de vendedores

Se implementó `RespuestaVendedorService` para gestionar la respuesta de los vendedores ante las solicitudes de pedido.

El vendedor puede aceptar o rechazar los productos solicitados, según las reglas del negocio.

Se incorporaron campos relacionados con:

- Estado de respuesta.
- Disponibilidad del producto.
- Motivo de respuesta.
- Acción sobre la publicación.
- Justificación de la acción.
- Fecha de respuesta.

Cuando un vendedor indica que el producto no está disponible, debe especificar qué hacer con su publicación:

- `mantener`
- `pausar`
- `retirar`

Las reglas de publicación contemplan:

**Mantener:** conservar la publicación activa.

**Pausar:** desactivar temporalmente la publicación y establecer una fecha de reactivación de siete días.

**Retirar:** desactivar la publicación sin establecer una fecha automática de reactivación.

El servicio también registra las decisiones en el historial de respuestas.

Se trabajó con bloqueos de registros para evitar que una solicitud sea respondida más de una vez.

Durante el cierre del punto 9 se confirmó que la transacción de `RespuestaVendedorService` ya utiliza tres intentos:

`DB::transaction(..., 3)`

El archivo pasó la comprobación de sintaxis PHP.

# 15. Historial de respuestas y estados

Se trabajó en la conservación de información histórica de las operaciones comerciales.

El historial permite registrar quién realizó una respuesta y qué cambios se produjeron.

Entre los datos contemplados están:

- Estado anterior.
- Estado nuevo.
- Usuario responsable.
- Disponibilidad.
- Motivo.
- Acción sobre la publicación.
- Justificación.
- Fecha de respuesta.

La finalidad es evitar que las decisiones comerciales se pierdan al actualizar el estado actual de un pedido o producto.

# 16. Vencimientos de solicitudes de vendedores

Se implementó `VencimientoPedidoService` para procesar solicitudes de vendedor que no reciben respuesta dentro del plazo establecido.

Se definió un plazo independiente de 24 horas para cada solicitud de vendedor.

El servicio contempla:

1. Identificar solicitudes vencidas.
2. Bloquear la solicitud correspondiente.
3. Comprobar que todavía se encuentre en un estado susceptible de vencimiento.
4. Rechazar los detalles que continúen pendientes.
5. Liberar las reservas de inventario.
6. Actualizar el estado de la solicitud.
7. Registrar el historial correspondiente.
8. Registrar la incidencia del vendedor.
9. Notificar al comprador.
10. Aplicar la sanción que corresponda.

El procesamiento se realiza mediante el comando:

`pedidos:procesar-vencidos`

Se registró su programación para ejecutarse cada minuto, utilizando `withoutOverlapping()` para evitar ejecuciones simultáneas superpuestas.

# 17. Sistema de incidencias y sanciones

Se desarrolló una estructura de incidencias y sanciones para controlar el incumplimiento de los plazos de respuesta de los vendedores.

Se definió un esquema de tres ciclos de nueve incidencias, para un total de 27 incidencias.

La distribución es:

| Ciclo         | Incidencias | Consecuencia                    |
| ------------- | ----------: | ------------------------------- |
| Primer ciclo  |       1 a 9 | Tres amonestaciones progresivas |
| Segundo ciclo |     10 a 18 | Tres amonestaciones progresivas |
| Tercer ciclo  |     19 a 27 | Tres amonestaciones progresivas |

Las incidencias 3, 6 y 9 de cada ciclo representan los niveles de amonestación.

En el noveno incidente del primer ciclo se contempla una suspensión de 15 días.

En el noveno incidente del segundo ciclo se contempla nuevamente una suspensión de 15 días.

En el noveno incidente del tercer ciclo se contempla la inhabilitación permanente para vender.

La inhabilitación permanente no elimina la cuenta de comprador. El usuario conserva sus funciones de comprador mientras su cuenta permanezca activa.

También se trabajó para evitar el registro duplicado de incidencias para una misma situación de vencimiento.

# 18. Notificaciones

Se trabajó con el modelo `Notificacion` y la tabla correspondiente.

Se contemplaron notificaciones para informar a los usuarios de cambios relevantes en los pedidos y respuestas de vendedores.

Entre los tipos identificados durante la implementación están:

- `pedido_generado`
- `nueva_solicitud_pedido`
- `producto_aceptado`
- `producto_rechazado`
- `solicitud_vendedor_vencida`

Las notificaciones se integraron directamente en los servicios que ejecutan las operaciones comerciales.

Se contempló notificar al comprador cuando se genera el pedido y cuando un vendedor acepta, rechaza o deja vencer una solicitud.

También se trabajó en el uso de un servicio centralizado para registrar notificaciones y en el envío de correos mediante trabajos en cola, después de confirmar la transacción.

**Alcance documentado:** existen notificaciones registradas desde servicios de negocio. No se debe asumir que un centro visual de notificaciones, componentes Livewire, bandeja de lectura o todas las plantillas de correo quedaron terminados, porque no existe evidencia suficiente de su cierre integral en los antecedentes recuperados.

# 19. Seguridad y protección de operaciones comerciales

Se trabajó en la protección de los servicios para impedir operaciones no autorizadas.

Las validaciones contemplan:

- Usuario autenticado.
- Cuenta activa.
- Cuenta no eliminada.
- Rol correspondiente.
- Perfil de vendedor existente.
- Perfil de vendedor activo.
- Propiedad del producto.
- Propiedad de la solicitud.
- Estado válido del pedido.
- Estado válido del detalle.
- Disponibilidad del inventario.

También se contempló que un usuario no pueda modificar recursos que pertenecen a otro vendedor.

Las reglas de negocio se encuentran centralizadas en servicios y mecanismos de autorización para evitar depender exclusivamente de las vistas.

# 20. Transacciones, bloqueos y concurrencia

Se trabajó en el uso de transacciones de base de datos para proteger operaciones que modifican varios registros relacionados.

Entre los mecanismos utilizados están:

- `DB::transaction()`
- `lockForUpdate()`
- Reintentos de transacciones.
- Validaciones antes de modificar inventarios.
- Bloqueos sobre pedidos, solicitudes, detalles, productos e inventarios.

Se mantuvo como criterio conservar tres intentos de transacción en los servicios correspondientes.

Durante el cierre del trabajo se corrigió `CarritoService::agregar()` y se confirmó que `RespuestaVendedorService` ya utilizaba tres intentos.

También se trabajó en la coordinación del orden de bloqueos entre los servicios comerciales.

**Estado de validación:** la implementación de transacciones y bloqueos está presente en el backend, pero no existe evidencia de que los seis escenarios funcionales de concurrencia con conexiones MySQL independientes hayan sido completados y ejecutados. Esta validación se conserva como trabajo posterior y no se declara aprobada.

# 21. Pruebas automatizadas

Durante el desarrollo se crearon y utilizaron pruebas automatizadas para distintos componentes.

Entre las pruebas y archivos identificados están:

- `CategoriaServiceTest.php`
- `NotificacionServiceTest.php`
- `PedidoServiceTest.php`
- `ReactivacionPublicacionServiceTest.php`
- `VencimientoPedidoServiceTest.php`
- `AutorizacionPoliciesTest.php`
- `InicioSesionTest.php`
- `ProductoRollbackTest.php`
- `ConcurrenciaMySQLTest.php`

Se trabajó en pruebas para:

- Categorías.
- Servicios de notificaciones.
- Generación de pedidos.
- Reactivación de publicaciones.
- Vencimiento de solicitudes.
- Sanciones.
- Autorización.
- Inicio de sesión.
- Protección de transacciones.
- Integridad de operaciones.

En la etapa correspondiente a categorías se registraron diez pruebas aprobadas y dieciséis aserciones.

En la etapa de autenticación se registraron resultados de pruebas aprobadas y pruebas omitidas relacionadas con funciones de verificación de correo y autenticación de dos factores que se encontraban deshabilitadas o pendientes de integración.

En una ejecución posterior de la suite completa se identificó un fallo relacionado con `DashboardTest`, por lo que no debe afirmarse que toda la suite quedó aprobada.

Las pruebas de rollback se conservaron como parte de la protección de operaciones transaccionales.

La ejecución integral de pruebas, incluidos los escenarios de concurrencia y los flujos de integración, se deja para la etapa de validación posterior al desarrollo del frontend.

# 22. Control de versiones y documentación

Se utilizó Git para mantener el historial del proyecto.

Entre los hitos registrados se encuentran:

**Commit `7112aa3`**

Mensaje: `Implementa servicios y flujos del backend`

Registró una etapa de implementación de servicios y operaciones comerciales, con 34 archivos modificados.

**Commit `8a4cb7b`**

Mensaje: `Completa flujos de seguridad y backend comercial`

Registró una etapa de seguridad y flujos comerciales, con 45 archivos modificados, 2,275 inserciones y 56 eliminaciones.

También se trabajó en reportes Markdown de avance y documentación por etapas, incluyendo:

- `Reporte_avance_TecnoMercado.md`
- `Reporte_Etapa_8_Autenticacion_Autorizacion.md`

Se utilizó la documentación técnica para registrar los avances, decisiones y actividades realizadas durante el desarrollo.

# 23. Reglas técnicas que se conservaron durante el desarrollo

Las siguientes decisiones fueron importantes para evitar modificaciones destructivas:

1. No ejecutar `migrate:fresh`.
2. No eliminar tablas de negocio.
3. No reconstruir la base de datos.
4. No modificar migraciones que ya fueron ejecutadas.
5. No eliminar historiales comerciales.
6. No permitir reservas superiores al inventario disponible.
7. No permitir que los vendedores modifiquen recursos ajenos.
8. No asignar administradores mediante el registro público.
9. No convertir el carrito en un mecanismo de reserva de inventario.
10. Conservar los tres intentos de transacción donde corresponda.
11. Mantener la separación entre comprador y vendedor.
12. Conservar la capacidad de compra de un usuario suspendido para vender.
13. Mantener el historial de operaciones comerciales.
14. Evitar que la eliminación de usuarios rompa relaciones históricas.

# 24. Estado de cierre del backend

El backend cuenta con una base importante de funcionalidades implementadas para permitir iniciar el desarrollo e integración del frontend.

| Área                               | Estado documentado                            |
| ---------------------------------- | --------------------------------------------- |
| Diseño de base de datos            | Implementado y revisado                       |
| Migraciones y estructura           | Construidas y ampliadas durante el desarrollo |
| Modelos y relaciones               | Implementados y revisados                     |
| Autenticación                      | Implementada                                  |
| Roles y autorización               | Implementados                                 |
| Administración de usuarios         | Implementada                                  |
| Categorías                         | Servicio implementado                         |
| Productos                          | Servicio y reglas comerciales implementados   |
| Inventario                         | Servicio y reglas de reservas implementados   |
| Favoritos                          | Estructura y relaciones contempladas          |
| Carrito                            | Servicio implementado                         |
| Pedidos multivendedor              | Servicio implementado                         |
| Respuestas de vendedores           | Servicio implementado                         |
| Historiales comerciales            | Implementados en los flujos identificados     |
| Vencimientos                       | Servicio y programación implementados         |
| Incidencias y sanciones            | Lógica de negocio implementada                |
| Notificaciones de negocio          | Integradas en servicios                       |
| Centro visual de notificaciones    | Pendiente de integración con frontend         |
| Concurrencia avanzada              | Pendiente de validación integral              |
| Integración completa de interfaces | Pendiente del frontend                        |
| Suite integral de pruebas          | Pendiente de ejecución final                  |

# 25. Decisión de cierre y transición al frontend

Después del trabajo realizado, se establece el cierre de la etapa de desarrollo del backend para avanzar con la construcción del frontend de TecnoMercado.

La decisión responde a la necesidad de comenzar la integración de las vistas y comprobar el funcionamiento del sistema mediante el uso real de los flujos desde la interfaz.

A partir de esta etapa, el desarrollo continuará de la siguiente manera:

1. Construcción de las interfaces con Livewire y Blade.
2. Integración de las vistas con los servicios existentes.
3. Conexión de formularios con validaciones y operaciones del backend.
4. Integración de los módulos de compradores.
5. Integración de los módulos de vendedores.
6. Integración de las funciones administrativas.
7. Corrección de errores que se identifiquen durante la conexión.
8. Ejecución de pruebas integrales.
9. Validación de permisos, inventario, pedidos, notificaciones y concurrencia.
10. Preparación de la entrega final.

El backend se considera cerrado para avanzar al frontend, sin que esto implique afirmar que todas las pruebas de integración y concurrencia hayan sido ejecutadas y aprobadas.

# 26. Conclusión

El desarrollo del backend de TecnoMercado representó un proceso de construcción progresiva de la estructura de datos, las reglas de negocio y los servicios necesarios para un marketplace multivendedor.

Se trabajó desde el diseño de las entidades y relaciones hasta la implementación de autenticación, autorización, productos, inventario, carritos, pedidos, respuestas de vendedores, vencimientos, sanciones, notificaciones e historiales.

Uno de los aspectos más importantes fue la implementación de reglas comerciales que permiten controlar las reservas de inventario y la separación de pedidos entre vendedores, manteniendo la integridad de la operación.

También se incorporaron medidas de seguridad para proteger las cuentas y los recursos comerciales, así como mecanismos transaccionales para reducir el riesgo de operaciones incompletas.

Con esta etapa se dispone de una base de backend sobre la cual continuar el desarrollo de las interfaces de usuario.

**La siguiente fase del proyecto será el frontend con Livewire, Blade y Tailwind CSS, utilizando los servicios y modelos desarrollados durante esta etapa.**

---

**Fin del reporte técnico de desarrollo del backend de TecnoMercado.**
