<?php

namespace App\Livewire\Cuenta;

use App\Models\Categoria;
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

        // Categorías activas para el selector de navegación.
        $categorias = Categoria::query()
            ->where('activa', true)
            ->orderBy('id_categoria')
            ->get();

        return view('livewire.cuenta.notificaciones', [
            'categorias' => $categorias,

            'notificaciones' => $notificacionService
                ->obtenerNotificaciones($usuario, 20),

            'noLeidas' => $notificacionService
                ->contarNoLeidas($usuario),
        ])->layout('layouts.tienda', [
            'title' => 'Notificaciones',
        ]);
    }
}
