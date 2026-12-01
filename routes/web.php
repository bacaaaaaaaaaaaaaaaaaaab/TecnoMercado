<?php

use App\Livewire\Cuenta\ConvertirseVendedor;
use App\Livewire\Cuenta\Perfil;
use App\Livewire\Tienda\Detalle;
use App\Livewire\Tienda\Inicio;
use Illuminate\Support\Facades\Route;
use App\Livewire\Cuenta\PerfilVendedor;


Route::get('/', Inicio::class)->name('home');

Route::get('/producto/{id_producto}', Detalle::class)
    ->whereNumber('id_producto')
    ->name('productos.detalle');

Route::middleware(['auth', 'cuenta.activa', 'verified'])->group(function () {

    Route::get('/mi-perfil', Perfil::class)
        ->name('cuenta.perfil');

    Route::get('/convertirme-en-vendedor', ConvertirseVendedor::class)
        ->name('vendedor.convertirse');

    Route::view('dashboard', 'dashboard')
        ->name('dashboard');

    Route::get('/mi-perfil-vendedor', PerfilVendedor::class)
        ->name('vendedor.perfil');
});

require __DIR__.'/settings.php';
