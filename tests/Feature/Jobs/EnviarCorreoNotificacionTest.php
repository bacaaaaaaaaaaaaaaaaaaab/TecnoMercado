<?php

use App\Jobs\EnviarCorreoNotificacion;
use App\Mail\CorreoNotificacion;
use App\Models\Usuario;
use App\Services\NotificacionService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

uses(DatabaseTransactions::class);

test('el trabajo envía el correo con el contenido de la notificación', function () {
    Mail::fake();

    $usuario = Usuario::factory()->create();

    $notificacion = app(NotificacionService::class)->registrar(
        $usuario,
        'pedido_actualizado',
        'Tu pedido fue actualizado correctamente.'
    );

    $trabajo = new EnviarCorreoNotificacion(
        $notificacion->id_notificacion
    );

    $trabajo->handle();

    Mail::assertSent(
        CorreoNotificacion::class,
        function (CorreoNotificacion $correo) use ($usuario, $notificacion) {
            return $correo->hasTo($usuario->correo)
                && $correo->notificacion->id_notificacion === $notificacion->id_notificacion
                && str_contains(
                    $correo->render(),
                    'Tu pedido fue actualizado correctamente.'
                );
        }
    );
});

test('el trabajo no envía correo cuando la notificación no existe', function () {
    Mail::fake();
    Log::spy();

    $trabajo = new EnviarCorreoNotificacion(999999999);

    $trabajo->handle();

    Mail::assertNothingOutgoing();

    Log::shouldHaveReceived('warning')->once();
});

test('el trabajo registra el error cuando se agotan los intentos', function () {
    Log::spy();

    $trabajo = new EnviarCorreoNotificacion(123);

    $trabajo->failed(
        new RuntimeException('Error de conexión con el servidor de correo.')
    );

    Log::shouldHaveReceived('error')->once();
});
