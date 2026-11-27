<?php

use App\Models\Notificacion;
use App\Models\Usuario;
use App\Services\NotificacionService;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

test('registra y consulta notificaciones únicamente del usuario correspondiente', function () {
    $servicio = app(NotificacionService::class);

    $usuario = Usuario::factory()->create();
    $otroUsuario = Usuario::factory()->create();

    $primera = $servicio->registrar(
        $usuario,
        'pedido_actualizado',
        'Tu pedido fue actualizado.'
    );

    $segunda = $servicio->registrar(
        $usuario,
        'producto_rechazado',
        'Un producto fue rechazado.'
    );

    $servicio->registrar(
        $otroUsuario,
        'pedido_actualizado',
        'Notificación de otro usuario.'
    );

    $notificaciones = $servicio->obtenerNotificaciones($usuario);

    expect($primera->id_usuario)->toBe($usuario->id_usuario)
        ->and($primera->leida)->toBeFalse()
        ->and($notificaciones)->toHaveCount(2)
        ->and($notificaciones->pluck('id_notificacion')->all())
        ->toContain($primera->id_notificacion, $segunda->id_notificacion)
        ->and($servicio->contarNoLeidas($usuario))->toBe(2)
        ->and($servicio->obtenerNotificaciones($otroUsuario))->toHaveCount(1);
});

test('limita la cantidad de notificaciones consultadas', function () {
    $servicio = app(NotificacionService::class);
    $usuario = Usuario::factory()->create();

    for ($i = 1; $i <= 5; $i++) {
        $servicio->registrar(
            $usuario,
            'prueba',
            'Notificación '.$i
        );
    }

    expect($servicio->obtenerNotificaciones($usuario, 2))->toHaveCount(2)
        ->and($servicio->obtenerNotificaciones($usuario, 0))->toHaveCount(1)
        ->and($servicio->obtenerNotificaciones($usuario, 150))->toHaveCount(5);
});

test('marca una notificación propia como leída sin modificar las demás', function () {
    $servicio = app(NotificacionService::class);

    $usuario = Usuario::factory()->create();
    $otroUsuario = Usuario::factory()->create();

    $notificacion = $servicio->registrar(
        $usuario,
        'pedido_actualizado',
        'Tu pedido fue actualizado.'
    );

    $notificacionAjena = $servicio->registrar(
        $otroUsuario,
        'pedido_actualizado',
        'Notificación privada.'
    );

    $resultado = $servicio->marcarComoLeida(
        $usuario,
        $notificacion->id_notificacion
    );

    expect($resultado->leida)->toBeTrue()
        ->and($resultado->fecha_lectura)->not->toBeNull()
        ->and($servicio->contarNoLeidas($usuario))->toBe(0)
        ->and($notificacionAjena->fresh()->leida)->toBeFalse();

    expect(fn () => $servicio->marcarComoLeida(
        $usuario,
        $notificacionAjena->id_notificacion
    ))->toThrow(ModelNotFoundException::class);
});

test('marca todas las notificaciones propias como leídas', function () {
    $servicio = app(NotificacionService::class);

    $usuario = Usuario::factory()->create();
    $otroUsuario = Usuario::factory()->create();

    for ($i = 1; $i <= 3; $i++) {
        $servicio->registrar(
            $usuario,
            'prueba',
            'Notificación '.$i
        );
    }

    $notificacionAjena = $servicio->registrar(
        $otroUsuario,
        'prueba',
        'Notificación ajena.'
    );

    expect($servicio->marcarTodasComoLeidas($usuario))->toBe(3)
        ->and($servicio->contarNoLeidas($usuario))->toBe(0)
        ->and($notificacionAjena->fresh()->leida)->toBeFalse()
        ->and($servicio->marcarTodasComoLeidas($usuario))->toBe(0);
});