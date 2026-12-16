<?php

namespace App\Services\Productos;

use App\Models\PresentacionProducto;
use App\Models\Producto;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Administración de productos y sus presentaciones.
 *
 * Centraliza el alta, la edición y la sincronización de presentaciones de un
 * producto, incluyendo la determinación de la presentación principal. El
 * controlador conserva la validación del request y las respuestas HTTP.
 */
class ProductoService
{
    /**
     * Crea un producto con sus presentaciones y lo vincula a la sucursal.
     *
     * @param  array{codigo_barras: string, nombre_producto: string, id_categoria: int, descripcion?: string, presentaciones: array<int|string, array<string, mixed>>}  $data
     */
    public function registrar(array $data, bool $esControlado, ?int $sucursalId): Producto
    {
        return DB::transaction(function () use ($data, $esControlado, $sucursalId): Producto {
            $producto = Producto::create([
                'codigo_barras' => $data['codigo_barras'],
                'nombre_producto' => $data['nombre_producto'],
                'id_categoria' => $data['id_categoria'],
                'descripcion' => $data['descripcion'] ?? '',
                'es_controlado' => $esControlado,
                'es_activo' => true,
            ]);

            $this->sincronizarPresentaciones($producto, array_values($data['presentaciones']));

            // El alta es en la sucursal activa: se asocia al pivot sin crear
            // filas de `inventario` (esas nacen con el primer lote).
            if ($sucursalId !== null) {
                $producto->sucursales()->syncWithoutDetaching([$sucursalId]);
            }

            return $producto;
        });
    }

    /**
     * Actualiza los datos del producto y sincroniza sus presentaciones.
     *
     * @param  array{codigo_barras: string, nombre_producto: string, id_categoria: int, descripcion?: string, presentaciones: array<int|string, array<string, mixed>>}  $data
     */
    public function actualizar(Producto $producto, array $data, bool $esControlado): void
    {
        DB::transaction(function () use ($producto, $data, $esControlado): void {
            $producto->update([
                'codigo_barras' => $data['codigo_barras'],
                'nombre_producto' => $data['nombre_producto'],
                'id_categoria' => $data['id_categoria'],
                'descripcion' => $data['descripcion'] ?? '',
                'es_controlado' => $esControlado,
            ]);

            $this->sincronizarPresentaciones($producto, array_values($data['presentaciones']));
        });
    }

    /**
     * Guarda las presentaciones del producto y garantiza una única principal.
     *
     * La principal no se toma del formulario: en el alta es «caja», en la
     * edición se conserva la actual y, al quitar las presentaciones, «unidad»
     * queda como principal. La presentación «unidad» siempre vale 1.
     *
     * @param  array<int, array<string, mixed>>  $presentaciones
     */
    private function sincronizarPresentaciones(Producto $producto, array $presentaciones): void
    {
        $catalogo = PresentacionProducto::query()
            ->whereIn('id', array_column($presentaciones, 'id_presentacion'))
            ->get()
            ->keyBy('id');

        $indicePrincipal = $this->indicePresentacionPrincipal($presentaciones, $catalogo, $producto);
        $ids = [];

        foreach ($presentaciones as $indice => $fila) {
            $idPresentacion = (int) $fila['id_presentacion'];
            $esUnidad = mb_strtolower((string) ($catalogo[$idPresentacion]->presentacion ?? '')) === 'unidad';
            $unidades = $esUnidad ? 1 : max(1, (int) $fila['unidades']);

            $producto->presentacionesPrecio()->updateOrCreate(
                ['id_presentacion' => $idPresentacion],
                [
                    'unidades' => $unidades,
                    'precio_presentacion' => $fila['precio'],
                    'stock_minimo' => $indice === $indicePrincipal
                        ? max(0, (int) ($fila['stock_minimo'] ?? 0))
                        : 0,
                    'es_principal' => $indice === $indicePrincipal,
                ]
            );

            $ids[] = $idPresentacion;
        }

        $producto->presentacionesPrecio()
            ->whereNotIn('id_presentacion', $ids)
            ->delete();
    }

    /**
     * Índice de la fila que será la presentación principal.
     *
     * No confía en `es_principal` del formulario. En una edición conserva la
     * principal actual si sigue presente; en un alta nueva usa «caja». Al
     * quitar presentaciones (solo se envía «unidad») esa pasa a ser la
     * principal. En último caso se usa la primera fila.
     *
     * @param  array<int, array<string, mixed>>  $presentaciones
     * @param  Collection<int, PresentacionProducto>  $catalogo
     */
    private function indicePresentacionPrincipal(array $presentaciones, Collection $catalogo, ?Producto $producto = null): int
    {
        $indiceCaja = null;
        $indiceUnidad = null;

        foreach ($presentaciones as $indice => $fila) {
            $nombre = mb_strtolower((string) ($catalogo[(int) $fila['id_presentacion']]->presentacion ?? ''));

            if ($nombre === 'caja' && $indiceCaja === null) {
                $indiceCaja = $indice;
            }

            if ($nombre === 'unidad' && $indiceUnidad === null) {
                $indiceUnidad = $indice;
            }
        }

        if ($producto !== null) {
            $idPrincipalActual = $producto->presentacionesPrecio()
                ->where('es_principal', true)
                ->value('id_presentacion');

            if ($idPrincipalActual !== null) {
                foreach ($presentaciones as $indice => $fila) {
                    if ((int) $fila['id_presentacion'] === (int) $idPrincipalActual) {
                        return (int) $indice;
                    }
                }
            }
        }

        if ($indiceCaja !== null) {
            return (int) $indiceCaja;
        }

        if ($indiceUnidad !== null && count($presentaciones) === 1) {
            return (int) $indiceUnidad;
        }

        return 0;
    }
}
