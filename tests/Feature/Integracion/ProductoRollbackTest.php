<?php

use App\Models\Categoria;
use App\Models\Producto;
use App\Models\Usuario;
use App\Services\ProductoService;
use App\Services\UsuarioService;
use Illuminate\Foundation\Testing\DatabaseTransactions;
use Illuminate\Support\Facades\DB;

uses(DatabaseTransactions::class);

test('la creación revierte el producto si falla la creación de su inventario', function () {
    $vendedor = Usuario::factory()->create();

    app(UsuarioService::class)->convertirEnVendedor(
        $vendedor,
        'Tienda para prueba de rollback'
    );

    $categoria = Categoria::create([
        'nombre' => fake()->unique()->word(),
        'descripcion' => 'Categoría para prueba de rollback',
        'activa' => true,
    ]);

    $datos = [
        'id_categoria' => $categoria->id_categoria,
        'nombre' => 'Producto para probar rollback',
        'descripcion' => 'Se provocará un fallo al crear su inventario',
        'precio' => 150.00,
        'stock_fisico' => 10,
    ];

    $productosAntes = Producto::count();
    $inventariosAntes = DB::table('inventarios')->count();

    $fallarInsercionInventario = true;

    DB::connection()->beforeExecuting(
        function (string $query) use (&$fallarInsercionInventario): void {
            $consulta = strtolower($query);

            if (
                $fallarInsercionInventario
                && str_contains($consulta, 'insert into `inventarios`')
            ) {
                $fallarInsercionInventario = false;

                throw new RuntimeException(
                    'Fallo controlado durante la creación del inventario.'
                );
            }
        }
    );

    expect(fn () => app(ProductoService::class)->crear(
        $vendedor,
        $datos
    ))->toThrow(RuntimeException::class);

    expect(Producto::count())->toBe($productosAntes)
        ->and(DB::table('inventarios')->count())->toBe($inventariosAntes);
});
