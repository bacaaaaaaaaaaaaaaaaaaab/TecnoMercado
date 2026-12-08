<?php

namespace App\Livewire\Cuenta;

use App\Models\Usuario;
use App\Services\NotificacionService;
use Livewire\Component;

class Notificaciones extends Component
{
    public function marcarComoLeida(
        int $idNotificacion,
        NotificacionService $notificacionService
    ): void {
        /** @var Usuario $usuario */
        $usuario = auth()->user();

        $notificacionService->marcarComoLeida(
            $usuario,
            $idNotificacion
        );
    }

    public function marcarTodasComoLeidas(
        NotificacionService $notificacionService
    ): void {
        /** @var Usuario $usuario */
        $usuario = auth()->user();

        $notificacionService->marcarTodasComoLeidas($usuario);
    }

    public function render(NotificacionService $notificacionService)
    {
        /** @var Usuario $usuario */
        $usuario = auth()->user();

        return view('livewire.cuenta.notificaciones', [
            'notificaciones' => $notificacionService
                ->obtenerNotificaciones($usuario, 20),

            'noLeidas' => $notificacionService
                ->contarNoLeidas($usuario),
        ])->layout('layouts.tienda', [
            'title' => 'Notificaciones',
        ]);
    }
}
