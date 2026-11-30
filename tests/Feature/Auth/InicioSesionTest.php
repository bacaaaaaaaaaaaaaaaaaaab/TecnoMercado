<?php

use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;

uses(DatabaseTransactions::class);

test('un usuario puede iniciar sesion con su correo y contrasena', function () {
    $usuario = Usuario::factory()->create([
        'correo' => 'login-correcto@example.com',
        'contrasena' => 'password',
        'activo' => true,
    ]);

    $respuesta = $this->post(route('login.store'), [
        'correo' => 'login-correcto@example.com',
        'password' => 'password',
    ]);

    $respuesta->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($usuario);
});

test('no permite iniciar sesion con un correo inexistente', function () {
    $respuesta = $this->post(route('login.store'), [
        'correo' => 'inexistente@example.com',
        'password' => 'password',
    ]);

    $respuesta->assertSessionHasErrors();
    $this->assertGuest();
});

test('no permite iniciar sesion con una contrasena incorrecta', function () {
    Usuario::factory()->create([
        'correo' => 'password-incorrecto@example.com',
        'contrasena' => 'password',
        'activo' => true,
    ]);

    $respuesta = $this->post(route('login.store'), [
        'correo' => 'password-incorrecto@example.com',
        'password' => 'incorrecta',
    ]);

    $respuesta->assertSessionHasErrors();
    $this->assertGuest();
});

test('no permite iniciar sesion a una cuenta inactiva', function () {
    Usuario::factory()->create([
        'correo' => 'cuenta-inactiva@example.com',
        'contrasena' => 'password',
        'activo' => false,
    ]);

    $respuesta = $this->post(route('login.store'), [
        'correo' => 'cuenta-inactiva@example.com',
        'password' => 'password',
    ]);

    $respuesta->assertSessionHasErrors();
    $this->assertGuest();
});

test('no permite iniciar sesion a una cuenta eliminada', function () {
    $usuario = Usuario::factory()->create([
        'correo' => 'cuenta-eliminada@example.com',
        'contrasena' => 'password',
        'activo' => true,
    ]);

    $usuario->forceFill([
        'eliminado_en' => now(),
    ])->save();

    $respuesta = $this->post(route('login.store'), [
        'correo' => 'cuenta-eliminada@example.com',
        'password' => 'password',
    ]);

    $respuesta->assertSessionHasErrors();
    $this->assertGuest();
});

test('un usuario autenticado puede cerrar sesion', function () {
    $usuario = Usuario::factory()->create([
        'activo' => true,
    ]);

    $this->actingAs($usuario);

    $respuesta = $this->post(route('logout'));

    $respuesta->assertRedirect();
    $this->assertGuest();
});

test('recordar sesion genera un remember token', function () {
    $usuario = Usuario::factory()->create([
        'correo' => 'recordar-sesion@example.com',
        'contrasena' => 'password',
        'activo' => true,
    ]);

    $respuesta = $this->post(route('login.store'), [
        'correo' => 'recordar-sesion@example.com',
        'password' => 'password',
        'remember' => 'on',
    ]);

    $respuesta->assertSessionHasNoErrors();
    $this->assertAuthenticatedAs($usuario);

    expect($usuario->fresh()->getRememberToken())
        ->not->toBeNull()
        ->not->toBe('');
});

test('un visitante no puede acceder al dashboard', function () {
    $respuesta = $this->get(route('dashboard'));

    $respuesta->assertRedirect(route('login'));
    $this->assertGuest();
});

test('un usuario activo autenticado puede acceder al dashboard', function () {
    $usuario = Usuario::factory()->create([
        'activo' => true,
    ]);

    $respuesta = $this->actingAs($usuario)
        ->get(route('dashboard'));

    $respuesta->assertOk();
});
