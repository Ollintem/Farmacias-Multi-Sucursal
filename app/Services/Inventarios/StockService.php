<?php

namespace App\Services\Inventarios;

use App\Models\Inventario;
use Illuminate\Database\Eloquent\Builder;

/**
 * Disponibilidad y movimientos de stock por sucursal.
 *
 * Centraliza las reglas de existencia vigente (excluyendo lotes caducados) y
 * el consumo FEFO que comparten el Punto de Venta y el registro de ventas,
 * evitando duplicar la regla de caducidad entre componentes y servicios.
 */
class StockService
{
    /**
     * Expresión SQL de la fecha efectiva de un lote: `fecha_de_caducidad` con
     * respaldo a `fecha_caducidad` (misma regla que Lote::estaCaducado()).
     */
    private const FECHA_EFECTIVA_LOTE = 'COALESCE(lotes.fecha_de_caducidad, lotes.fecha_caducidad)';

    /**
     * Unidades vigentes (lotes no caducados) de un producto en una sucursal.
     */
    public function stockDisponible(int $sucursalId, int $productoId): int
    {
        if ($sucursalId <= 0) {
            return 0;
        }

        $query = Inventario::forSucursal($sucursalId)
            ->join('lotes', 'lotes.id', '=', 'inventario.id_lote')
            ->where('lotes.id_producto', $productoId);

        $this->excluirLotesCaducados($query);

        return (int) $query->sum('inventario.stock_individual');
    }

    /**
     * Consume inventario de la sucursal por FEFO entre lotes no caducados:
     * primero el lote vigente más cercano a caducar. Debe ejecutarse dentro de
     * una transacción.
     *
     * @throws \RuntimeException Cuando el stock vigente no alcanza.
     */
    public function consumirFefo(int $sucursalId, int $productoId, int $unidades): void
    {
        $query = Inventario::query()
            ->join('lotes', 'lotes.id', '=', 'inventario.id_lote')
            ->where('inventario.id_sucursal', $sucursalId)
            ->where('lotes.id_producto', $productoId)
            ->where('inventario.stock_individual', '>', 0);

        $this->excluirLotesCaducados($query);

        $filas = $query
            ->orderByRaw(self::FECHA_EFECTIVA_LOTE.' ASC')
            ->select('inventario.*')
            ->lockForUpdate()
            ->get();

        $disponible = (int) $filas->sum('stock_individual');

        if ($disponible < $unidades) {
            throw new \RuntimeException("Stock insuficiente en la sucursal. Disponible: {$disponible} uds, solicitado: {$unidades} uds.");
        }

        $restante = $unidades;

        foreach ($filas as $fila) {
            if ($restante <= 0) {
                break;
            }

            $tomar = min((int) $fila->stock_individual, $restante);
            $fila->ajustarUnidadesIndividuales(-$tomar);
            $restante -= $tomar;
        }
    }

    /**
     * Unidades que quedaron sin vender por estar en lotes caducados, para los
     * productos indicados.
     *
     * @param  array<int, int>  $productoIds
     */
    public function unidadesCaducadasIgnoradas(int $sucursalId, array $productoIds): int
    {
        if ($sucursalId <= 0 || $productoIds === []) {
            return 0;
        }

        return (int) Inventario::forSucursal($sucursalId)
            ->join('lotes', 'lotes.id', '=', 'inventario.id_lote')
            ->whereIn('lotes.id_producto', $productoIds)
            ->where('inventario.stock_individual', '>', 0)
            ->whereRaw(self::FECHA_EFECTIVA_LOTE.' IS NOT NULL')
            ->whereRaw(self::FECHA_EFECTIVA_LOTE.' <= ?', [now()->toDateString()])
            ->sum('inventario.stock_individual');
    }

    /**
     * Indica si el producto aún tiene inventario en la sucursal pero todo su
     * stock está en lotes ya caducados.
     */
    public function hayLotesCaducadosConStock(int $sucursalId, int $productoId): bool
    {
        if ($sucursalId <= 0) {
            return false;
        }

        return Inventario::forSucursal($sucursalId)
            ->join('lotes', 'lotes.id', '=', 'inventario.id_lote')
            ->where('lotes.id_producto', $productoId)
            ->where('inventario.stock_individual', '>', 0)
            ->whereRaw(self::FECHA_EFECTIVA_LOTE.' IS NOT NULL')
            ->whereRaw(self::FECHA_EFECTIVA_LOTE.' <= ?', [now()->toDateString()])
            ->exists();
    }

    /**
     * Excluye los lotes caducados con la regla de Lote::estaCaducado(): la
     * fecha efectiva pasada cuenta como caducada —el propio día de caducidad
     * ya se considera caducado— y un lote sin fecha no se excluye.
     *
     * @param  Builder<Inventario>  $query
     */
    private function excluirLotesCaducados(Builder $query): void
    {
        $hoy = now()->toDateString();

        $query->where(function (Builder $sub) use ($hoy) {
            $sub->whereNull('lotes.fecha_de_caducidad')
                ->whereNull('lotes.fecha_caducidad')
                ->orWhereRaw(self::FECHA_EFECTIVA_LOTE.' > ?', [$hoy]);
        });
    }
}
