<?php

namespace App\Jobs;

use App\Mail\CorreoNotificacion;
use App\Models\Notificacion;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Foundation\Bus\Dispatchable;
use Illuminate\Queue\InteractsWithQueue;
use Illuminate\Queue\SerializesModels;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;
use Throwable;

class EnviarCorreoNotificacion implements ShouldQueue
{
    use Dispatchable, InteractsWithQueue, Queueable, SerializesModels;

    public int $tries = 4;

    public array $backoff = [60, 300, 900];

    public int $timeout = 60;

    public function __construct(
        public int $idNotificacion
    ) {}

    public function handle(): void
    {
        $notificacion = Notificacion::query()
            ->with('usuario')
            ->find($this->idNotificacion);

        if (! $notificacion || ! $notificacion->usuario) {
            Log::warning('No se pudo enviar el correo de una notificación porque no existe la notificación o su usuario.', [
                'id_notificacion' => $this->idNotificacion,
            ]);

            return;
        }

        Mail::to($notificacion->usuario->correo)
            ->send(new CorreoNotificacion($notificacion));
    }

    public function failed(Throwable $exception): void
    {
        Log::error('Se agotaron los intentos de envío del correo de una notificación.', [
            'id_notificacion' => $this->idNotificacion,
            'error' => $exception->getMessage(),
        ]);
    }
}
