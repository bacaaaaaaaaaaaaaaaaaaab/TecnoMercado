<?php

namespace App\Livewire\Cuenta;

use App\Models\Usuario;
use Livewire\Component;

class PerfilVendedor extends Component
{
    public function mount(): void
    {
        /** @var Usuario $usuario */
        $usuario = auth()->user();

        if (! $usuario->vendedor()->exists()) {
            $this->redirectRoute('cuenta.perfil');
        }
    }

    public function render()
    {
        /** @var Usuario $usuario */
        $usuario = auth()->user();

        $vendedor = $usuario->vendedor()
            ->withCount(['productos', 'pedidosVendedor'])
            ->firstOrFail();

        return view('livewire.cuenta.perfil-vendedor', [
            'usuario' => $usuario,
            'vendedor' => $vendedor,
        ])->layout('layouts.tienda', [
            'title' => 'Panel del vendedor',
        ]);
    }
}
