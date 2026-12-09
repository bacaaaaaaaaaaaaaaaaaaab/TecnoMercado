<?php

namespace App\Livewire\Cuenta;

use App\Models\Categoria;
use App\Models\Usuario;
use Livewire\Component;

class Perfil extends Component
{
    public function render()
    {
        /** @var Usuario $usuario */
        $usuario = auth()->user();

        $categorias = Categoria::query()
            ->where('activa', true)
            ->orderBy('id_categoria')
            ->get();

        return view('livewire.cuenta.perfil', [
            'usuario' => $usuario,
            'vendedor' => $usuario->vendedor,
            'categorias' => $categorias,
        ])->layout('layouts.tienda', [
            'title' => 'Mi perfil',
        ]);
    }
}
