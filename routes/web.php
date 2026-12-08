<?php

use App\Livewire\Cuenta\ConvertirseVendedor;
use App\Livewire\Cuenta\Perfil;
use App\Livewire\Cuenta\PerfilVendedor;
use App\Livewire\Cuenta\ProductosVendedor;
use App\Livewire\Cuenta\SolicitudesVendedor;
use App\Livewire\Tienda\Detalle;
use App\Livewire\Tienda\Inicio;
use Illuminate\Support\Facades\Route;
use App\Livewire\Tienda\Carrito;
use App\Livewire\Cuenta\MisPedidos;
use App\Livewire\Cuenta\Notificaciones;
use App\Livewire\Cuenta\Favoritos;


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

    Route::get('/productos-vendedor', ProductosVendedor::class)
        ->name('vendedor.productos');

    Route::get('/solicitudes-vendedor', SolicitudesVendedor::class)
        ->name('vendedor.solicitudes');

    Route::get('/carrito', Carrito::class)
        ->name('carrito.index');

    Route::get('/mis-pedidos', MisPedidos::class)
        ->name('cuenta.pedidos');

    Route::get('/notificaciones', Notificaciones::class)
        ->name('cuenta.notificaciones');

    Route::get('/notificaciones', Notificaciones::class)
        ->name('cuenta.notificaciones');

    Route::get('/favoritos', Favoritos::class)
        ->name('cuenta.favoritos');
});

require __DIR__.'/settings.php';
