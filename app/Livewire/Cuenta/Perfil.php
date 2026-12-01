<?php

namespace App\Livewire\Cuenta;

use App\Models\Usuario;
use Livewire\Component;

class Perfil extends Component
{
    public function render()
    {
        /** @var Usuario $usuario */
        $usuario = auth()->user();

        return view('livewire.cuenta.perfil', [
            'usuario' => $usuario,
            'vendedor' => $usuario->vendedor,
        ])->layout('layouts.tienda', [
            'title' => 'Mi perfil',
        ]);
    }
}
