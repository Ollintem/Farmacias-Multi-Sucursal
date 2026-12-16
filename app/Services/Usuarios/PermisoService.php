<?php

namespace App\Services\Usuarios;

use App\Models\Modulo;
use App\Models\PermisoActivado;
use App\Models\Rol;
use App\Models\RolPermiso;
use App\Models\User;
use Illuminate\Support\Facades\DB;

/**
 * Administración de permisos por módulo.
 *
 * Centraliza la escritura de permisos personalizados de usuario y de
 * permisos predeterminados de rol, que antes vivían duplicados entre
 * UsuariosController y RolPermisoController.
 */
class PermisoService
{
    /**
     * Sincroniza los permisos personalizados del usuario.
     *
     * Si el módulo trae `heredar`, se elimina la configuración individual y el
     * usuario vuelve a heredar los permisos de su rol. En caso contrario se
     * guarda una fila propia, incluso si todos los flags son falsos.
     *
     * @param  array<int|string, mixed>  $permisosInput
     */
    public function sincronizarUsuario(User $usuario, array $permisosInput): void
    {
        $modulos = Modulo::orderBy('id')->get();

        foreach ($modulos as $modulo) {
            if (! array_key_exists($modulo->id, $permisosInput)) {
                continue;
            }

            $flagsModulo = is_array($permisosInput[$modulo->id]) ? $permisosInput[$modulo->id] : [];

            if (! empty($flagsModulo['heredar'])) {
                PermisoActivado::where('id_usuario', $usuario->id)
                    ->where('id_modulo', $modulo->id)
                    ->delete();

                continue;
            }

            PermisoActivado::updateOrCreate(
                [
                    'id_usuario' => $usuario->id,
                    'id_modulo' => $modulo->id,
                ],
                [
                    'puede_ver' => ! empty($flagsModulo['ver']),
                    'puede_crear' => ! empty($flagsModulo['crear']),
                    'puede_editar' => ! empty($flagsModulo['editar']),
                    'puede_borrar' => ! empty($flagsModulo['borrar']),
                ]
            );
        }
    }

    /**
     * Sincroniza los permisos predeterminados de un rol.
     *
     * @param  array<int|string, mixed>  $permisos
     */
    public function sincronizarRol(Rol $rol, array $permisos, bool $corteCiego): void
    {
        $modulos = Modulo::query()->orderBy('id')->get();

        DB::transaction(function () use ($rol, $permisos, $corteCiego, $modulos): void {
            $rol->update([
                'corte_ciego' => $corteCiego,
            ]);

            foreach ($modulos as $modulo) {
                $flagsModulo = $permisos[$modulo->id] ?? [];

                RolPermiso::updateOrCreate(
                    [
                        'id_rol' => $rol->id,
                        'id_modulo' => $modulo->id,
                    ],
                    [
                        'puede_ver' => ! empty($flagsModulo['ver']),
                        'puede_crear' => ! empty($flagsModulo['crear']),
                        'puede_editar' => ! empty($flagsModulo['editar']),
                        'puede_borrar' => ! empty($flagsModulo['borrar']),
                    ]
                );
            }
        });
    }
}
