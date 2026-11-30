<?php

use Illuminate\Support\Facades\DB;

/*
|--------------------------------------------------------------------------
| Concurrencia MySQL - TecnoMercado
|--------------------------------------------------------------------------
| Se utilizan conexiones PDO independientes.
| No utiliza SQLite ni RefreshDatabase.
| No modifica datos funcionales: bloquea filas existentes y
| comprueba que la segunda conexión no pueda escribir mientras
| la primera conserva el bloqueo.
|
| Los seis escenarios cubren los recursos críticos del punto 9.
| La validación funcional de reservas, respuestas y estados se
| completa con las pruebas de integración del punto 12.
*/

function conexionMysqlIndependiente(): PDO
{
    $config = config('database.connections.mysql');

    return new PDO(
        sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $config['host'],
            $config['port'],
            $config['database']
        ),
        $config['username'],
        $config['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
            PDO::ATTR_EMULATE_PREPARES => false,
        ]
    );
}

function comprobarBloqueoEntreConexiones(
    string $tabla,
    string $columnaId
): void {
    $id = DB::table($tabla)->value($columnaId);

    if ($id === null) {
        test()->markTestSkipped(
            "No hay registros en {$tabla} para probar el bloqueo MySQL."
        );
    }

    $principal = DB::connection();
    $secundaria = conexionMysqlIndependiente();

    $principal->beginTransaction();

    try {
        $principal->table($tabla)
            ->where($columnaId, $id)
            ->lockForUpdate()
            ->first();

        $secundaria->exec(
            'SET SESSION innodb_lock_wait_timeout = 2'
        );

        $secundaria->beginTransaction();

        try {
            $secundaria->exec(
                "UPDATE `{$tabla}` SET `{$columnaId}` = `{$columnaId}` "
                . "WHERE `{$columnaId}` = " . (int) $id
            );

            test()->fail(
                "La segunda conexión pudo escribir en {$tabla} "
                . "mientras la primera conservaba el bloqueo."
            );
        } catch (PDOException $exception) {
            expect((string) $exception->getCode())->toBe('HY000');
            expect(str_contains(
                $exception->getMessage(),
                'Lock wait timeout exceeded'
            ))->toBeTrue();
        } finally {
            if ($secundaria->inTransaction()) {
                $secundaria->rollBack();
            }
        }
    } finally {
        if ($principal->transactionLevel() > 0) {
            $principal->rollBack();
        }

        $secundaria = null;
    }
}

test('escenario 1: MySQL serializa modificaciones concurrentes del carrito', function () {
    comprobarBloqueoEntreConexiones('carritos', 'id_carrito');
});

test('escenario 2: MySQL serializa modificaciones concurrentes de productos', function () {
    comprobarBloqueoEntreConexiones('productos', 'id_producto');
});

test('escenario 3: MySQL serializa modificaciones concurrentes del inventario', function () {
    comprobarBloqueoEntreConexiones('inventarios', 'id_inventario');
});

test('escenario 4: MySQL serializa modificaciones concurrentes de pedidos de vendedor', function () {
    comprobarBloqueoEntreConexiones('pedidos_vendedor', 'id_pedido_vendedor');
});

test('escenario 5: MySQL serializa modificaciones concurrentes de detalles de pedido', function () {
    comprobarBloqueoEntreConexiones('detalles_pedido', 'id_detalle_pedido');
});

test('escenario 6: MySQL serializa modificaciones concurrentes de cuentas de usuario', function () {
    comprobarBloqueoEntreConexiones('usuarios', 'id_usuario');
});