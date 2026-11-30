# TecnoMercado - Punto 9: concurrencia y transacciones

- Fecha: 2026-11-28 16:22:53
- Proyecto: `C:\Proyectos\TecnoMercadoLaravel`
- Base de datos configurada: MySQL
- Pruebas ejecutadas en este proceso: **No**
- Migraciones modificadas: **No**
- Esquema de base de datos modificado: **No**

## Respaldo

`.\storage\app\respaldo_punto9_20261128_162249`

## Servicios críticos

| Servicio | Transacciones | lockForUpdate | Reintentos detectados |
|---|---:|---:|---:|
| `app\Services\CarritoService.php` | 4 | 6 | 4 |
| `app\Services\InventarioService.php` | 3 | 2 | 3 |
| `app\Services\PedidoService.php` | 1 | 7 | 1 |
| `app\Services\RespuestaVendedorService.php` | 1 | 6 | 1 |
| `app\Services\VencimientoPedidoService.php` | 1 | 7 | 1 |
| `app\Services\ProductoService.php` | 3 | 1 | 3 |

## Concurrencia MySQL

Se creó:

`tests\Feature\Integracion\ConcurrenciaMySQLTest.php`

Escenarios preparados con conexiones PDO independientes:

1. Bloqueo concurrente del carrito.
2. Bloqueo concurrente de productos.
3. Bloqueo concurrente de inventarios.
4. Bloqueo concurrente de solicitudes de vendedor.
5. Bloqueo concurrente de detalles de pedido.
6. Bloqueo concurrente de cuentas de usuario.

Estos escenarios verifican la serialización de escrituras mediante bloqueos MySQL.
La validación funcional de reservas duplicadas, stock negativo, respuestas dobles
y estados inconsistentes debe completarse con los escenarios funcionales de
integración durante el punto 12. No se declara aprobada antes de ejecutarlos.

## Pruebas de rollback conservadas

| Archivo | Conservado |
|---|---|
| `tests\Feature\Integracion\ProductoRollbackTest.php` | True |
| `tests\Feature\Services\PedidoServiceTest.php` | True |

## Prueba previa de bloqueos

- `tests\Feature\Integracion\BloqueosMySQLTest.php`: True

## Resultado de esta ejecución

- Cambios de orden de bloqueo aplicados en los servicios indicados.
- Transacciones y reintentos existentes conservados.
- Prueba de concurrencia de seis escenarios creada.
- Pruebas de rollback existentes conservadas.
- No se ejecutaron pruebas automatizadas.
- La aprobación funcional del punto 9 queda pendiente de ejecución y
  comprobación durante el punto 12.