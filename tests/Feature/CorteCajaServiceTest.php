<?php

use App\Models\CorteCaja;
use App\Models\Pago;
use App\Models\Rol;
use App\Models\Sucursal;
use App\Models\User;
use App\Models\Venta;
use App\Services\Ventas\CorteCajaService;

/**
 * Crea una sucursal y un usuario SuperAdmin para los tests del servicio.
 *
 * @return array{sucursal: Sucursal, usuario: User}
 */
function contextoCorteCajaService(): array
{
    $sucursal = Sucursal::create([
        'nombre_sucursal' => 'Servicio Caja',
        'direccion' => 'Calle Caja 1',
        'hora_apertura' => '08:00',
        'hora_cierre' => '20:00',
    ]);

    $rol = Rol::firstOrCreate(['tipo_rol' => 'SuperAdmin'], ['descripcion' => 'Acceso total']);
    $usuario = User::factory()->create(['id_rol' => $rol->id, 'id_sucursal' => $sucursal->id]);

    return compact('sucursal', 'usuario');
}

/**
 * Registra una venta completada con su pago en la sucursal.
 */
function ventaCajaService(Sucursal $sucursal, string $metodo, float $total): Venta
{
    $pago = Pago::create([
        'monto' => $total,
        'metodo' => $metodo,
        'estado' => 'Completado',
        'referencia' => 'REF-'.strtoupper($metodo),
    ]);

    return Venta::create([
        'id_sucursal' => $sucursal->id,
        'folio' => 'V-CAJA-'.rand(1000, 9999),
        'descuento' => 0,
        'total' => $total,
        'id_pago' => $pago->id,
        'estado' => 'Completada',
    ]);
}

test('resume las ventas del día desglosadas por método de pago', function () {
    $ctx = contextoCorteCajaService();

    ventaCajaService($ctx['sucursal'], 'Efectivo', 100.0);
    ventaCajaService($ctx['sucursal'], 'Efectivo', 50.0);
    ventaCajaService($ctx['sucursal'], 'Tarjeta', 30.0);
    ventaCajaService($ctx['sucursal'], 'Transferencia', 20.0);

    $resumen = app(CorteCajaService::class)->resumenDelDia($ctx['sucursal']->id);

    expect($resumen['totalHoy'])->toBe(200.0)
        ->and($resumen['efectivoHoy'])->toBe(150.0)
        ->and($resumen['tarjetaHoy'])->toBe(30.0)
        ->and($resumen['transferenciaHoy'])->toBe(20.0)
        ->and($resumen['ventasHoy'])->toHaveCount(4);
});

test('cerrar calcula el esperado y la diferencia del corte', function () {
    $ctx = contextoCorteCajaService();

    $corte = CorteCaja::create([
        'id_sucursal' => $ctx['sucursal']->id,
        'id_usuario' => $ctx['usuario']->id,
        'caja' => 'Caja 1',
        'turno' => 'Matutino',
        'efectivo_inicial' => 100,
        'efectivo_declarado' => 0,
        'efectivo_esperado' => 100,
        'diferencia' => 0,
        'fecha_inicio' => now(),
        'estado' => 'abierto',
    ]);

    $resultado = app(CorteCajaService::class)->cerrar($corte, 500.0);

    expect($resultado['esperado'])->toBe(100.0)
        ->and($resultado['declarado'])->toBe(500.0)
        ->and($resultado['diferencia'])->toBe(400.0)
        ->and($corte->fresh()->estado)->toBe('cerrado')
        ->and((float) $corte->fresh()->efectivo_declarado)->toBe(500.0);
});
