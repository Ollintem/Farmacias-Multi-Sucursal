<?php

namespace App\Support;

use App\Models\Producto;
use Illuminate\Support\Facades\DB;

/**
 * Stock del catálogo en todas las sucursales activas para el modal
 * «Stock global» del Punto de Venta (solo lectura: no cambia la sucursal
 * operativa ni toca el carrito).
 */
class StockGlobal
{
    /**
     * Devuelve una fila por producto × sucursal con el stock real y el texto
     * ya formateado según la presentación principal del producto:
     *
     * - Presentación principal «Caja»: línea principal «x cajas»; si quedan
     *   unidades sueltas de la caja abierta, «y unidades» en línea chica.
     * - Cualquier otra presentación (o sin presentación): «x unidades».
     *
     * Entrada: término de búsqueda opcional (nombre del medicamento, código
     * de barras, categoría o nombre de sucursal; sin distinción de mayúsculas).
     * Salida: lista de filas con datos crudos y textos formateados.
     *
     * @return list<array{producto_id: int, nombre: string, codigo_barras: string,
     *   categoria: string, sucursal_id: int, sucursal: string, stock: int,
     *   es_caja: bool, unidades_por_caja: int, cajas: int, sueltas: int,
     *   linea_uno: string, linea_dos: string|null}>
     */
    public static function buscar(?string $termino = null): array
    {
        $termino = trim($termino ?? '');
        $patron = '%'.str_replace(['%', '_'], ['\\%', '\\_'], $termino).'%';
        $hoy = now()->toDateString();

        $filas = DB::table('inventario')
            ->join('lotes', 'lotes.id', '=', 'inventario.id_lote')
            ->join('productos', 'productos.id', '=', 'lotes.id_producto')
            ->join('sucursales', 'sucursales.id', '=', 'inventario.id_sucursal')
            ->leftJoin('categorias', 'categorias.id', '=', 'productos.id_categoria')
            ->where('sucursales.es_activa', true)
            ->where('productos.es_activo', true)
            ->whereNotNull('lotes.id_producto')
            ->where(function ($query) use ($hoy) {
                $query->whereNull('lotes.fecha_de_caducidad')
                    ->whereNull('lotes.fecha_caducidad')
                    ->orWhereRaw('COALESCE(lotes.fecha_de_caducidad, lotes.fecha_caducidad) > ?', [$hoy]);
            })
            ->when($termino !== '', function ($query) use ($patron) {
                $query->where(function ($query) use ($patron) {
                    $query->whereRaw('LOWER(productos.nombre_producto) LIKE LOWER(?)', [$patron])
                        ->orWhereRaw('LOWER(productos.codigo_barras) LIKE LOWER(?)', [$patron])
                        ->orWhereRaw("LOWER(COALESCE(categorias.nombre, '')) LIKE LOWER(?)", [$patron])
                        ->orWhereRaw('LOWER(sucursales.nombre_sucursal) LIKE LOWER(?)', [$patron]);
                });
            })
            ->groupBy('inventario.id_sucursal', 'lotes.id_producto')
            ->selectRaw('inventario.id_sucursal as sucursal_id, lotes.id_producto as producto_id, COALESCE(SUM(inventario.stock_individual), 0) as stock')
            ->get();

        if ($filas->isEmpty()) {
            return [];
        }

        $productos = Producto::with(['presentacionesPrecio.presentacion', 'categoria'])
            ->findMany($filas->pluck('producto_id')->unique());

        $nombresSucursal = DB::table('sucursales')
            ->whereIn('id', $filas->pluck('sucursal_id')->unique())
            ->pluck('nombre_sucursal', 'id');

        $resultado = [];

        foreach ($filas as $fila) {
            $producto = $productos->firstWhere('id', $fila->producto_id);

            if ($producto === null) {
                continue;
            }

            $presentacion = $producto->presentacionesPrecio->firstWhere('es_principal', true)
                ?? $producto->presentacionesPrecio->first(
                    fn (object $pp): bool => strcasecmp((string) data_get($pp, 'presentacion.presentacion', ''), 'caja') === 0
                )
                ?? $producto->presentacionesPrecio->first();

            $nombrePresentacion = (string) data_get($presentacion, 'presentacion.presentacion', '');
            $esCaja = strcasecmp($nombrePresentacion, 'caja') === 0;
            $porCaja = $esCaja ? max(0, (int) data_get($presentacion, 'unidades', 0)) : 0;
            $stock = (int) $fila->stock;

            $cajas = $porCaja > 0 ? intdiv($stock, $porCaja) : 0;
            $sueltas = $porCaja > 0 ? $stock % $porCaja : 0;

            if ($cajas > 0) {
                $lineaUno = $cajas.' '.($cajas === 1 ? 'caja' : 'cajas');
                $lineaDos = $sueltas > 0 ? $sueltas.' '.($sueltas === 1 ? 'unidad' : 'unidades') : null;
            } else {
                $lineaUno = $stock.' '.($stock === 1 ? 'unidad' : 'unidades');
                $lineaDos = null;
            }

            $resultado[] = [
                'producto_id' => (int) $fila->producto_id,
                'nombre' => $producto->nombre_producto,
                'codigo_barras' => $producto->codigo_barras,
                'categoria' => (string) data_get($producto, 'categoria.nombre', 'Sin categoría'),
                'sucursal_id' => (int) $fila->sucursal_id,
                'sucursal' => (string) ($nombresSucursal[$fila->sucursal_id] ?? ''),
                'stock' => $stock,
                'es_caja' => $cajas > 0,
                'unidades_por_caja' => $porCaja,
                'cajas' => $cajas,
                'sueltas' => $sueltas,
                'linea_uno' => $lineaUno,
                'linea_dos' => $lineaDos,
            ];
        }

        usort(
            $resultado,
            fn (array $a, array $b): int => [$a['nombre'], $a['sucursal']] <=> [$b['nombre'], $b['sucursal']]
        );

        return $resultado;
    }
}
