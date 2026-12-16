<?php

use App\Models\CorteCaja;
use App\Models\Inventario;
use App\Models\Lote;
use App\Models\Pago;
use App\Models\Producto;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\User;
use App\Models\Venta;
use App\Services\Ventas\VentaService;

/**
 * Contexto mínimo de venta: sucursal, cajero, corte abierto y producto con
 * stock vigente en un lote de la sucursal.
 *
 * @return array{sucursal: Sucursal, usuario: User, corte: CorteCaja, producto: Producto}
 */
function contextoVentaService(): array
{
    $sucursal = Sucursal::create([
        'nombre_sucursal' => 'Servicio Ventas',
        'direccion' => 'Calle Ventas 1',
        'hora_apertura' => '08:00',
        'hora_cierre' => '20:00',
    ]);

    $rol = Rol::firstOrCreate(['tipo_rol' => 'SuperAdmin'], ['descripcion' => 'Acceso total']);
    $usuario = User::factory()->create(['id_rol' => $rol->id, 'id_sucursal' => $sucursal->id]);

    $corte = CorteCaja::create([
        'id_sucursal' => $sucursal->id,
        'id_usuario' => $usuario->id,
        'caja' => 'Caja 1',
        'turno' => 'Matutino',
        'efectivo_inicial' => 0,
        'efectivo_declarado' => 0,
        'efectivo_esperado' => 0,
        'diferencia' => 0,
        'fecha_inicio' => now(),
        'estado' => 'abierto',
    ]);

    $producto = Producto::create([
        'codigo_barras' => '7500000000601',
        'nombre_producto' => 'Producto Servicio Ventas',
        'descripcion' => '',
        'es_controlado' => false,
        'es_activo' => true,
    ]);

    return compact('sucursal', 'usuario', 'corte', 'producto');
}

/**
 * Crea un lote con inventario vigente en la sucursal.
 */
function stockVentaService(Sucursal $sucursal, Producto $producto, int $unidades): Lote
{
    $lote = Lote::create([
        'folio' => 'L-VENTA-SERV',
        'stock_lote' => $unidades,
        'id_producto' => $producto->id,
        'fecha_caducidad' => now()->addDays(60)->toDateString(),
    ]);

    Inventario::create([
        'id_sucursal' => $sucursal->id,
        'id_lote' => $lote->id,
        'stock_individual' => $unidades,
    ]);

    return $lote;
}

/**
 * @return array{producto_id: int, precio: float, cantidad: int}
 */
function itemVentaService(Producto $producto, float $precio, int $cantidad): array
{
    return [
        'producto_id' => $producto->id,
        'precio' => $precio,
        'cantidad' => $cantidad,
    ];
}

test('registra la venta, su pago y sus detalles y descuenta el stock', function () {
    $ctx = contextoVentaService();
    stockVentaService($ctx['sucursal'], $ctx['producto'], 20);

    $venta = app(VentaService::class)->registrar(
        $ctx['sucursal']->id,
        $ctx['corte'],
        'efectivo',
        10.0,
        [itemVentaService($ctx['producto'], 10.0, 1)],
        ['efectivo' => '', 'tarjeta' => '', 'transferencia' => ''],
        '',
    );

    expect($venta->estado)->toBe('Completada')
        ->and((float) $venta->total)->toBe(10.0)
        ->and((int) $venta->id_corte_caja)->toBe($ctx['corte']->id)
        ->and($venta->productos()->count())->toBe(1)
        ->and($venta->pago->metodo)->toBe('Efectivo')
        ->and(Inventario::where('id_sucursal', $ctx['sucursal']->id)->sum('stock_individual'))->toBe(19);
});

test('el pago mixto registra un pago por cada método usado', function () {
    $ctx = contextoVentaService();
    stockVentaService($ctx['sucursal'], $ctx['producto'], 20);

    $venta = app(VentaService::class)->registrar(
        $ctx['sucursal']->id,
        $ctx['corte'],
        'mixto',
        10.0,
        [itemVentaService($ctx['producto'], 10.0, 1)],
        ['efectivo' => 6, 'tarjeta' => 4, 'transferencia' => 0],
        '',
    );

    expect(Pago::count())->toBe(2)
        ->and($venta->pago->metodo)->toBe('Efectivo')
        ->and(Pago::where('metodo', 'Efectivo')->count())->toBe(1)
        ->and(Pago::where('metodo', 'Tarjeta')->count())->toBe(1);
});

test('revierte toda la transacción cuando el stock no alcanza', function () {
    $ctx = contextoVentaService();
    stockVentaService($ctx['sucursal'], $ctx['producto'], 5);

    expect(fn () => app(VentaService::class)->registrar(
        $ctx['sucursal']->id,
        $ctx['corte'],
        'efectivo',
        100.0,
        [itemVentaService($ctx['producto'], 10.0, 10)],
        ['efectivo' => '', 'tarjeta' => '', 'transferencia' => ''],
        '',
    ))->toThrow(RuntimeException::class);

    expect(Venta::count())->toBe(0)
        ->and(Pago::count())->toBe(0)
        ->and(Inventario::where('id_sucursal', $ctx['sucursal']->id)->sum('stock_individual'))->toBe(5);
});
