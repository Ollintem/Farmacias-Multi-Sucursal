<?php

namespace App\Services\Ventas;

use App\Models\CorteCaja;
use App\Models\Pago;
use App\Models\Venta;
use App\Services\Inventarios\StockService;
use Illuminate\Support\Facades\DB;

/**
 * Registro y procesamiento de ventas del Punto de Venta.
 *
 * Encapsula el alta transaccional de una venta: genera el folio, crea el pago
 * (o los pagos en modo mixto), registra la venta y sus detalles y descuenta el
 * inventario de la sucursal por FEFO. El carrito y la validación previa de
 * stock siguen siendo responsabilidad del componente Livewire.
 */
class VentaService
{
    public function __construct(private readonly StockService $stockService) {}

    /**
     * Registra una venta completa en una única transacción.
     *
     * @param  array<int, array{producto_id: int, precio: float|string, cantidad: int, tipo_venta?: string, unidades?: int}>  $carrito
     * @param  array{efectivo: float|string, tarjeta: float|string, transferencia: float|string}  $pagoMixto
     *
     * @throws \RuntimeException Cuando el stock vigente de la sucursal no alcanza.
     * @throws \Exception Cuando no se pudo registrar el pago principal.
     */
    public function registrar(
        int $idSucursal,
        CorteCaja $corte,
        string $metodoPago,
        float $total,
        array $carrito,
        array $pagoMixto,
        string $referenciaTarjeta = ''
    ): Venta {
        $folio = $this->generarFolio();

        return DB::transaction(function () use ($idSucursal, $corte, $metodoPago, $total, $carrito, $pagoMixto, $referenciaTarjeta, $folio): Venta {
            $pagoPrincipal = $this->crearPagos($metodoPago, $total, $folio, $pagoMixto, $referenciaTarjeta);

            if ($pagoPrincipal === null) {
                throw new \Exception('No se pudo registrar el pago.');
            }

            $venta = Venta::create([
                'id_sucursal' => $idSucursal,
                'id_corte_caja' => $corte->id,
                'folio' => $folio,
                'descuento' => 0,
                'total' => $total,
                'id_pago' => $pagoPrincipal->id,
                'estado' => 'Completada',
            ]);

            foreach ($carrito as $item) {
                $venta->productos()->attach($item['producto_id'], [
                    'cantidad' => $item['cantidad'],
                    'precio_unidad' => $item['precio'],
                ]);

                $this->stockService->consumirFefo($idSucursal, (int) $item['producto_id'], $this->unidadesRequeridas($item));
            }

            return $venta;
        });
    }

    /**
     * Genera el folio de la venta con el formato V-AAAAMMDD-#####.
     */
    private function generarFolio(): string
    {
        return 'V-'.date('Ymd').'-'.str_pad((string) (Venta::count() + 1), 5, '0', STR_PAD_LEFT);
    }

    /**
     * Crea el pago principal (y los adicionales en modo mixto) de la venta.
     *
     * @param  array{efectivo: float|string, tarjeta: float|string, transferencia: float|string}  $pagoMixto
     */
    private function crearPagos(
        string $metodoPago,
        float $total,
        string $folio,
        array $pagoMixto,
        string $referenciaTarjeta
    ): ?Pago {
        $pagosAdicionales = [];

        switch ($metodoPago) {
            case 'efectivo':
                return Pago::create(['monto' => $total, 'metodo' => 'Efectivo', 'estado' => 'Completado', 'referencia' => 'EF-'.$folio]);
            case 'tarjeta':
                return Pago::create(['monto' => $total, 'metodo' => 'Tarjeta', 'estado' => 'Completado', 'referencia' => trim($referenciaTarjeta) !== '' ? trim($referenciaTarjeta) : 'TJ-'.$folio]);
            case 'transferencia':
                return Pago::create(['monto' => $total, 'metodo' => 'Transferencia', 'estado' => 'Completado', 'referencia' => 'TR-'.$folio]);
            case 'mixto':
                if ($pagoMixto['efectivo'] > 0) {
                    $pagosAdicionales[] = Pago::create(['monto' => $pagoMixto['efectivo'], 'metodo' => 'Efectivo', 'estado' => 'Completado', 'referencia' => 'EF-'.$folio]);
                }

                if ($pagoMixto['tarjeta'] > 0) {
                    $pagosAdicionales[] = Pago::create(['monto' => $pagoMixto['tarjeta'], 'metodo' => 'Tarjeta', 'estado' => 'Completado', 'referencia' => 'TJ-'.$folio]);
                }

                if ($pagoMixto['transferencia'] > 0) {
                    $pagosAdicionales[] = Pago::create(['monto' => $pagoMixto['transferencia'], 'metodo' => 'Transferencia', 'estado' => 'Completado', 'referencia' => 'TR-'.$folio]);
                }

                return $pagosAdicionales[0] ?? null;
        }

        return null;
    }

    /**
     * Unidades totales que consume un ítem del carrito en stock.
     *
     * @param  array{tipo_venta?: string, unidades?: int, cantidad: int}  $item
     */
    private function unidadesRequeridas(array $item): int
    {
        $unidades = ($item['tipo_venta'] ?? 'unidad') === 'presentacion'
            ? max(1, (int) ($item['unidades'] ?? 1))
            : 1;

        return (int) $item['cantidad'] * $unidades;
    }
}
