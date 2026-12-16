<?php

use App\Models\Modulo;
use App\Models\PermisoActivado;
use App\Models\Rol;
use App\Models\RolPermiso;
use App\Models\User;
use App\Services\Usuarios\PermisoService;

/**
 * Crea un usuario con su rol y un módulo para los tests del servicio.
 *
 * @return array{usuario: User, rol: Rol, modulo: Modulo}
 */
function contextoPermisoService(): array
{
    $rol = Rol::firstOrCreate(['tipo_rol' => 'Cajero'], ['descripcion' => 'Ventas']);
    $usuario = User::factory()->create(['id_rol' => $rol->id]);
    $modulo = Modulo::firstOrCreate(['nombre_modulo' => 'Modulo Permiso Servicio']);

    return compact('usuario', 'rol', 'modulo');
}

test('guarda un override individual y lo elimina al heredar', function () {
    $ctx = contextoPermisoService();

    app(PermisoService::class)->sincronizarUsuario($ctx['usuario'], [
        $ctx['modulo']->id => ['ver' => true, 'crear' => false, 'editar' => false, 'borrar' => false],
    ]);

    $fila = PermisoActivado::where('id_usuario', $ctx['usuario']->id)
        ->where('id_modulo', $ctx['modulo']->id)
        ->first();

    expect($fila)->not->toBeNull()
        ->and((bool) $fila->puede_ver)->toBeTrue()
        ->and((bool) $fila->puede_crear)->toBeFalse();

    app(PermisoService::class)->sincronizarUsuario($ctx['usuario'], [
        $ctx['modulo']->id => ['heredar' => true],
    ]);

    expect(PermisoActivado::where('id_usuario', $ctx['usuario']->id)
        ->where('id_modulo', $ctx['modulo']->id)
        ->exists())->toBeFalse();
});

test('escribe los permisos predeterminados y el corte ciego del rol', function () {
    $ctx = contextoPermisoService();

    app(PermisoService::class)->sincronizarRol($ctx['rol'], [
        $ctx['modulo']->id => ['ver' => true, 'crear' => true, 'editar' => false, 'borrar' => false],
    ], true);

    $fila = RolPermiso::where('id_rol', $ctx['rol']->id)
        ->where('id_modulo', $ctx['modulo']->id)
        ->first();

    expect($fila)->not->toBeNull()
        ->and((bool) $fila->puede_ver)->toBeTrue()
        ->and((bool) $fila->puede_crear)->toBeTrue()
        ->and((bool) $fila->puede_editar)->toBeFalse()
        ->and((bool) $fila->puede_borrar)->toBeFalse()
        ->and((bool) $ctx['rol']->fresh()->corte_ciego)->toBeTrue();
});
