<?php

use Illuminate\Support\Facades\DB;

test('MySQL impide modificar desde otra conexión una fila bloqueada', function () {
    $conexionPrincipal = DB::connection();

    $configuracion = config('database.connections.mysql');

    $segundaConexion = new PDO(
        sprintf(
            'mysql:host=%s;port=%s;dbname=%s;charset=utf8mb4',
            $configuracion['host'],
            $configuracion['port'],
            $configuracion['database']
        ),
        $configuracion['username'],
        $configuracion['password'],
        [
            PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
            PDO::ATTR_TIMEOUT => 5,
        ]
    );

    $tabla = 'usuarios';

    $id = DB::table($tabla)->value('id_usuario');

    expect($id)->not->toBeNull();

    $conexionPrincipal->beginTransaction();

    try {
        $conexionPrincipal->table($tabla)
            ->where('id_usuario', $id)
            ->lockForUpdate()
            ->first();

        $segundaConexion->exec('SET SESSION innodb_lock_wait_timeout = 2');

        $segundaConexion->beginTransaction();

        try {
            $segundaConexion->exec(
                'UPDATE usuarios SET activo = activo WHERE id_usuario = '
                . (int) $id
            );

            $this->fail(
                'La segunda conexión modificó una fila que seguía bloqueada.'
            );
        } catch (PDOException $exception) {
            expect((string) $exception->getCode())
                ->toBe('HY000');

            expect(str_contains(
                $exception->getMessage(),
                'Lock wait timeout exceeded'
            ))->toBeTrue();
        } finally {
            if ($segundaConexion->inTransaction()) {
                $segundaConexion->rollBack();
            }
        }
    } finally {
        if ($conexionPrincipal->transactionLevel() > 0) {
            $conexionPrincipal->rollBack();
        }

        $segundaConexion = null;
    }
});
