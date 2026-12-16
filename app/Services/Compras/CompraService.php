<?php

namespace App\Services\Compras;

use App\Models\Compra;
use App\Models\Inventario;
use App\Models\Lote;
use App\Models\Producto;
use Illuminate\Support\Facades\DB;

/**
 * Registro de compras a proveedores.
 *
 * Centraliza el alta transaccional de la compra con sus lotes y la
 * incorporación del inventario de la sucursal. La cantidad se captura en la
 * presentación principal del producto y se convierte a unidades base.
 */
class CompraService
{
    /**
     * Registra una compra recibida con sus lotes e incorpora el inventario.
     *
     * @param  array<int, array{id_producto: int, cantidad: int, fecha_caducidad: string, fecha_entrada: string}>  $lotes
     */
    public function registrar(int $idProveedor, int $idSucursal, int $pedidoPor, array $lotes): Compra
    {
        return DB::transaction(function () use ($idProveedor, $idSucursal, $pedidoPor, $lotes): Compra {
            $compra = Compra::create([
                'id_proveedor' => $idProveedor,
                'id_sucursal' => $idSucursal,
                'pedido_por' => $pedidoPor,
                'recibido_por' => $pedidoPor,
                'entregado_en' => now(),
            ]);

            foreach (array_values($lotes) as $indice => $fila) {
                $producto = Producto::query()->findOrFail((int) $fila['id_producto']);
                $presentacion = $producto->presentacionParaLote();
                $idPresentacion = $presentacion?->id_presentacion;
                $unidades = $presentacion === null
                    ? 1
                    : max(1, (int) $presentacion->unidades);
                $cantidadBase = (int) $fila['cantidad'] * $unidades;

                $lote = Lote::create([
                    'folio' => sprintf('C-%d-%d', $compra->id, $indice + 1),
                    'stock_lote' => $cantidadBase,
                    'id_compra' => $compra->id,
                    'id_proveedor' => $compra->id_proveedor,
                    'id_producto' => $producto->id,
                    'id_presentacion' => $idPresentacion,
                    'entregado_en' => $fila['fecha_entrada'],
                    'fecha_caducidad' => $fila['fecha_caducidad'],
                    'fecha_de_caducidad' => $fila['fecha_caducidad'],
                ]);

                $inventario = Inventario::firstOrCreate([
                    'id_sucursal' => $idSucursal,
                    'id_lote' => $lote->id,
                ]);

                if ($inventario->wasRecentlyCreated) {
                    $inventario->fijarUnidadesIndividuales($cantidadBase);
                }

                $producto->sucursales()->syncWithoutDetaching([$idSucursal]);
            }

            return $compra;
        });
    }
}
