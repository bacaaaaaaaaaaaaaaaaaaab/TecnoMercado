<?php

use App\Models\Usuario;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;

uses(DatabaseTransactions::class);

test('un usuario puede actualizar su contraseña', function () {
    $usuario = Usuario::factory()->create([
        'contrasena' => 'password',
    ]);

    $this->actingAs($usuario);

    $respuesta = Livewire::test('pages::settings.security')
        ->set('current_password', 'password')
        ->set('password', 'nueva-contrasena')
        ->set('password_confirmation', 'nueva-contrasena')
        ->call('updatePassword');

    $respuesta->assertHasNoErrors();

    expect(
        Hash::check(
            'nueva-contrasena',
            $usuario->fresh()->contrasena
        )
    )->toBeTrue();
});

test('no se puede cambiar la contraseña con una contraseña actual incorrecta', function () {
    $usuario = Usuario::factory()->create([
        'contrasena' => 'password',
    ]);

    $this->actingAs($usuario);

    $respuesta = Livewire::test('pages::settings.security')
        ->set('current_password', 'incorrecta')
        ->set('password', 'nueva-contrasena')
        ->set('password_confirmation', 'nueva-contrasena')
        ->call('updatePassword');

    $respuesta->assertHasErrors(['current_password']);

    expect(
        Hash::check('password', $usuario->fresh()->contrasena)
    )->toBeTrue();
});
