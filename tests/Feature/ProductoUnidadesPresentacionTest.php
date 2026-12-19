<?php

use App\Models\Categoria;
use App\Models\PresentacionProducto;
use App\Models\Producto;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\User;

function crearUsuarioUnidades(Sucursal $sucursal): User
{
    $rol = Rol::firstOrCreate(
        ['tipo_rol' => 'SuperAdmin'],
        ['descripcion' => 'Acceso total']
    );

    return User::factory()->create([
        'id_sucursal' => $sucursal->id,
        'id_rol' => $rol->id,
    ]);
}

function crearSucursalUnidades(): Sucursal
{
    return Sucursal::create([
        'nombre_sucursal' => 'Sucursal Unidades',
        'direccion' => 'Av. Unidades 1',
        'hora_apertura' => '08:00',
        'hora_cierre' => '20:00',
    ]);
}

function datosProductoUnidades(Categoria $categoria): array
{
    return [
        'codigo_barras' => '7509998887770',
        'nombre_producto' => 'Paracetamol 100mg',
        'id_categoria' => $categoria->id,
        'descripcion' => 'Prueba de unidades por presentación',
        'es_controlado' => '0',
    ];
}

test('rechaza una presentacion distinta de unidad con 1 sola unidad', function () {
    $sucursal = crearSucursalUnidades();
    $categoria = Categoria::create(['nombre' => 'Analgésicos']);
    $caja = PresentacionProducto::create(['presentacion' => 'Caja', 'descripcion' => '']);
    PresentacionProducto::create(['presentacion' => 'unidad', 'descripcion' => '']);

    $this->actingAs(crearUsuarioUnidades($sucursal));

    $response = $this->withSession(['active_sucursal_id' => $sucursal->id])
        ->post(route('inventario.store'), datosProductoUnidades($categoria) + [
            'presentaciones' => [
                ['id_presentacion' => $caja->id, 'unidades' => 1, 'precio' => 20, 'stock_minimo' => 2, 'es_principal' => 1],
            ],
        ]);

    $response->assertSessionHasErrors('presentaciones');
    expect(Producto::where('codigo_barras', '7509998887770')->exists())->toBeFalse();
});

test('acepta la unidad en 1 y una caja en 2 unidades', function () {
    $sucursal = crearSucursalUnidades();
    $categoria = Categoria::create(['nombre' => 'Analgésicos']);
    $caja = PresentacionProducto::create(['presentacion' => 'Caja', 'descripcion' => '']);
    $unidad = presentacionUnidad();

    $this->actingAs(crearUsuarioUnidades($sucursal));

    $response = $this->withSession(['active_sucursal_id' => $sucursal->id])
        ->post(route('inventario.store'), datosProductoUnidades($categoria) + [
            'presentaciones' => [
                ['id_presentacion' => $caja->id, 'unidades' => 2, 'precio' => 40, 'stock_minimo' => 2, 'es_principal' => 1],
                ['id_presentacion' => $unidad->id, 'unidades' => 1, 'precio' => 5, 'stock_minimo' => 0, 'es_principal' => 0],
            ],
        ]);

    $response->assertRedirect(route('inventario.productos', ['sucursal' => $sucursal->id]));

    $producto = Producto::where('codigo_barras', '7509998887770')->firstOrFail();

    $this->assertDatabaseHas('presentacion_producto', [
        'producto' => $producto->id,
        'id_presentacion' => $caja->id,
        'unidades' => 2,
    ]);

    $this->assertDatabaseHas('presentacion_producto', [
        'producto' => $producto->id,
        'id_presentacion' => $unidad->id,
        'unidades' => 1,
    ]);
});
