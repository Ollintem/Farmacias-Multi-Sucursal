<?php

use App\Livewire\PuntoDeVenta;
use App\Models\Categoria;
use App\Models\CorteCaja;
use App\Models\Inventario;
use App\Models\Lote;
use App\Models\PresentacionProducto;
use App\Models\Producto;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\User;
use App\Support\StockGlobal;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;

uses(RefreshDatabase::class);

function contextoStockGlobalPos(object $test): array
{
    $centro = Sucursal::create([
        'nombre_sucursal' => 'Sucursal Centro',
        'direccion' => 'Av. Centro 100',
        'hora_apertura' => '08:00',
        'hora_cierre' => '20:00',
        'es_activa' => true,
    ]);

    $norte = Sucursal::create([
        'nombre_sucursal' => 'Sucursal Norte',
        'direccion' => 'Av. Norte 200',
        'hora_apertura' => '08:00',
        'hora_cierre' => '20:00',
        'es_activa' => true,
    ]);

    $cerrada = Sucursal::create([
        'nombre_sucursal' => 'Sucursal Cerrada',
        'direccion' => 'Av. Cerrada 300',
        'hora_apertura' => '08:00',
        'hora_cierre' => '20:00',
        'es_activa' => false,
    ]);

    $rol = Rol::firstOrCreate(
        ['tipo_rol' => 'SuperAdmin'],
        ['descripcion' => 'Acceso total']
    );

    $user = User::factory()->create([
        'id_sucursal' => $centro->id,
        'id_rol' => $rol->id,
    ]);

    $test->actingAs($user);
    session(['active_sucursal_id' => $centro->id]);

    CorteCaja::create([
        'id_sucursal' => $centro->id,
        'id_usuario' => $user->id,
        'caja' => 'Caja 1',
        'turno' => 'Matutino',
        'efectivo_inicial' => 0,
        'efectivo_declarado' => 0,
        'efectivo_esperado' => 0,
        'diferencia' => 0,
        'fecha_inicio' => now(),
        'estado' => 'abierto',
    ]);

    $categoria = Categoria::create(['nombre' => 'Analgésicos']);
    $caja = PresentacionProducto::create(['presentacion' => 'Caja', 'descripcion' => '']);

    return [$centro, $norte, $cerrada, $categoria, $caja];
}

function productoStockGlobalPos(
    Sucursal $sucursal,
    Categoria $categoria,
    PresentacionProducto $presentacion,
    string $nombre,
    string $codigoBarras,
    int $stock,
    ?string $fechaCaducidad = '2028-12-31',
): void {
    $producto = Producto::create([
        'codigo_barras' => $codigoBarras,
        'nombre_producto' => $nombre,
        'descripcion' => '',
        'id_categoria' => $categoria->id,
        'es_controlado' => false,
        'es_activo' => true,
    ]);

    $producto->presentacionesPrecio()->create([
        'id_presentacion' => $presentacion->id,
        'unidades' => 24,
        'es_principal' => true,
        'precio_presentacion' => 25.0,
    ]);

    $lote = Lote::create([
        'folio' => uniqid('L-SG-'),
        'stock_lote' => $stock,
        'id_producto' => $producto->id,
        'entregado_en' => now(),
        'fecha_caducidad' => $fechaCaducidad,
    ]);

    Inventario::create([
        'id_sucursal' => $sucursal->id,
        'id_lote' => $lote->id,
        'stock_individual' => $stock,
    ]);
}

test('el boton stock global esta en la barra de presentaciones y abre el modal', function () {
    [$centro, $norte, $cerrada, $categoria, $caja] = contextoStockGlobalPos($this);
    productoStockGlobalPos($centro, $categoria, $caja, 'Paracetamol 500mg', '7501000000001', 53);

    $component = Livewire::test(PuntoDeVenta::class);

    $component->assertSee('Stock global')
        ->assertDontSee('Stock disponible');

    $component->call('toggleStockGlobal')
        ->assertSet('abrirStockGlobal', true)
        ->assertSee('Stock disponible')
        ->assertSee('Medicamento')
        ->assertSee('Sucursal');
});

test('el modal muestra cajas y unidades sueltas de todas las sucursales activas', function () {
    [$centro, $norte, $cerrada, $categoria, $caja] = contextoStockGlobalPos($this);
    productoStockGlobalPos($centro, $categoria, $caja, 'Paracetamol 500mg', '7501000000001', 53);
    productoStockGlobalPos($norte, $categoria, $caja, 'Paracetamol 500mg', '7501000000001', 24);
    productoStockGlobalPos($cerrada, $categoria, $caja, 'Paracetamol 500mg', '7501000000001', 999);

    $html = Livewire::test(PuntoDeVenta::class)
        ->call('toggleStockGlobal')
        ->assertSee('2 cajas')
        ->assertSee('y 5 unidades')
        ->assertSee('1 caja')
        ->assertSee('Sucursal Centro')
        ->assertSee('Sucursal Norte')
        ->assertDontSee('Sucursal Cerrada')
        ->html();

    expect($html)->not->toContain('999 unidades')
        ->and($html)->not->toContain('1 caja y');
});

test('el buscador filtra por medicamento codigo categoria y sucursal', function () {
    [$centro, $norte, $cerrada, $categoria, $caja] = contextoStockGlobalPos($this);
    productoStockGlobalPos($centro, $categoria, $caja, 'Paracetamol 500mg', '7501000000001', 53);
    productoStockGlobalPos($norte, $categoria, $caja, 'Ibuprofeno 400mg', '7501000000002', 10);

    $nombres = fn (string $termino): array => array_column(StockGlobal::buscar($termino), 'nombre');

    expect($nombres('paracetamol'))->toBe(['Paracetamol 500mg'])
        ->and($nombres('7501000000002'))->toBe(['Ibuprofeno 400mg'])
        ->and($nombres('Analgésicos'))->toHaveCount(2)
        ->and($nombres('Norte'))->toBe(['Ibuprofeno 400mg']);

    Livewire::test(PuntoDeVenta::class)
        ->call('toggleStockGlobal')
        ->set('buscarStockGlobal', 'Norte')
        ->assertSet('buscarStockGlobal', 'Norte')
        ->assertSee('Ibuprofeno 400mg')
        ->assertSee('1 resultado');
});

test('abrir el modal no cambia la sucursal activa ni el carrito', function () {
    [$centro, $norte, $cerrada, $categoria, $caja] = contextoStockGlobalPos($this);
    productoStockGlobalPos($centro, $categoria, $caja, 'Paracetamol 500mg', '7501000000001', 53);

    $sucursalActiva = session('active_sucursal_id');

    $component = Livewire::test(PuntoDeVenta::class)
        ->call('toggleStockGlobal')
        ->set('buscarStockGlobal', 'Norte');

    expect(session('active_sucursal_id'))->toBe($sucursalActiva);
    $component->assertSet('carrito', []);

    $component->call('cerrarStockGlobal')
        ->assertSet('abrirStockGlobal', false)
        ->assertDontSee('Stock disponible');
});
