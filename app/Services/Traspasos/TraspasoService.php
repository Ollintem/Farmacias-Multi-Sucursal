<?php

namespace App\Services\Traspasos;

use App\Models\Inventario;
use App\Models\Lote;
use App\Models\Traspaso;
use Illuminate\Support\Facades\DB;

/**
 * Creación y administración de traspasos entre sucursales.
 *
 * Centraliza el alta del traspaso y las transiciones de existencias (salida
 * del origen, recepción en destino y devolución), de modo que el destino solo
 * incrementa su inventario al recibir la mercancía y cada transición es
 * idempotente.
 */
class TraspasoService
{
    /**
     * Registra un traspaso pendiente con sus detalles en una transacción.
     *
     * @param  array<int, array{id_lote: int, cantidad: int}>  $detalles
     */
    public function registrar(int $origenId, int $destinoId, ?string $mensaje, int $pedidoPor, array $detalles): Traspaso
    {
        return DB::transaction(function () use ($origenId, $destinoId, $mensaje, $pedidoPor, $detalles): Traspaso {
            $traspaso = Traspaso::create([
                'sucursal_a' => $origenId,
                'sucursal_b' => $destinoId,
                'mensaje' => $mensaje,
                'pedido_por' => $pedidoPor,
                'estado' => 'pendiente',
            ]);

            $traspaso->detalles()->createMany($detalles);

            return $traspaso;
        });
    }

    /**
     * Salida de mercancía: descuenta el origen cuando el traspaso se envía.
     *
     * Flujo: PENDIENTE → ENVIADO. Por cada detalle se descuenta la cantidad
     * de `inventario` (origen) y de `lotes.stock_lote`; el destino NO se
     * incrementa: la mercancía queda en tránsito.
     *
     * @throws \RuntimeException Cuando el traspaso ya fue procesado o falta stock.
     */
    public function descontarOrigen(Traspaso $traspaso): void
    {
        $this->validarTransicion($traspaso, 'pendiente', 'El traspaso ya fue procesado y no puede descontarse de nuevo.');

        DB::transaction(function () use ($traspaso): void {
            $movimientos = $this->bloquearDisponibilidad($traspaso);

            foreach ($movimientos as [$fila, $lote, $cantidad]) {
                $fila->ajustarUnidadesIndividuales(-$cantidad);
                $lote->decrement('stock_lote', $cantidad);
            }
        });
    }

    /**
     * Recepción de mercancía: incrementa el destino al recibir el traspaso.
     *
     * Flujo: ENVIADO → ACEPTADO (recibido). Por cada detalle se suma la
     * cantidad al `inventario` del destino (creando la fila si no existe) y
     * se conserva el `id_lote` original para trazabilidad.
     *
     * @throws \RuntimeException Cuando el traspaso no existe o ya fue recibido.
     */
    public function incrementarDestino(Traspaso $traspaso): void
    {
        $this->validarTransicion($traspaso, 'enviado', 'El traspaso no está en tránsito y no puede recibirse de nuevo.');

        DB::transaction(function () use ($traspaso): void {
            $destinoId = (int) $traspaso->sucursal_b;

            foreach ($traspaso->detalles as $detalle) {
                $lote = Lote::query()->whereKey($detalle->id_lote)->first();

                if ($lote === null || $lote->producto === null) {
                    throw new \RuntimeException("El lote {$detalle->id_lote} del traspaso ya no existe.");
                }

                $destino = Inventario::firstOrCreate(
                    ['id_sucursal' => $destinoId, 'id_lote' => $lote->id]
                );

                $destino->ajustarUnidadesIndividuales((int) $detalle->cantidad);

                // La recepción da de alta el producto en la sucursal receptora.
                $lote->producto->sucursales()->syncWithoutDetaching([$destinoId]);
            }
        });
    }

    /**
     * Devolución de mercancía: restaura el origen si el traspaso en tránsito
     * se rechaza o se cancela.
     *
     * @throws \RuntimeException Cuando el traspaso no existe o no está en tránsito.
     */
    public function restaurarOrigen(Traspaso $traspaso): void
    {
        $this->validarTransicion($traspaso, 'enviado', 'El traspaso no está en tránsito y su mercancía no puede devolverse.');

        DB::transaction(function () use ($traspaso): void {
            $origenId = (int) $traspaso->sucursal_a;

            foreach ($traspaso->detalles as $detalle) {
                $lote = Lote::query()->whereKey($detalle->id_lote)->lockForUpdate()->first();

                if ($lote === null) {
                    throw new \RuntimeException("El lote {$detalle->id_lote} del traspaso ya no existe.");
                }

                $origen = Inventario::firstOrCreate(
                    ['id_sucursal' => $origenId, 'id_lote' => $lote->id]
                );

                $origen->ajustarUnidadesIndividuales((int) $detalle->cantidad);

                $lote->increment('stock_lote', (int) $detalle->cantidad);
            }
        });
    }

    /**
     * Valida lo común a toda transición: existencia, detalles y estado.
     *
     * @throws \RuntimeException
     */
    private function validarTransicion(Traspaso $traspaso, string $estadoRequerido, string $mensajeEstado): void
    {
        if (! $traspaso->exists) {
            throw new \RuntimeException('El traspaso no existe.');
        }

        $traspaso->loadMissing(['detalles.lote.producto', 'sucursalOrigen', 'sucursalDestino']);

        if ($traspaso->detalles->isEmpty()) {
            throw new \RuntimeException('El traspaso no tiene detalles de mercancía.');
        }

        if (strtolower((string) $traspaso->estado) !== $estadoRequerido) {
            throw new \RuntimeException($mensajeEstado);
        }
    }

    /**
     * Bloquea y valida la disponibilidad de todos los detalles en origen.
     *
     * Revisa lote por lote (existencia del lote y de su producto, stock en
     * `lotes.stock_lote` y en `inventario` del origen) ANTES de descontar
     * nada, para que la operación se rechace completa si algo falta.
     * Debe llamarse dentro de una transacción.
     *
     * @return array<int, array{Inventario, Lote, int}>
     *
     * @throws \RuntimeException
     */
    private function bloquearDisponibilidad(Traspaso $traspaso): array
    {
        $origenId = (int) $traspaso->sucursal_a;
        $movimientos = [];

        foreach ($traspaso->detalles as $detalle) {
            $cantidad = (int) $detalle->cantidad;

            $lote = Lote::query()->whereKey($detalle->id_lote)->lockForUpdate()->first();

            if ($lote === null || $lote->producto === null) {
                throw new \RuntimeException("El lote {$detalle->id_lote} del traspaso ya no existe.");
            }

            if ((int) $lote->stock_lote < $cantidad) {
                throw new \RuntimeException("Stock insuficiente en el lote {$lote->folio}. Disponible: {$lote->stock_lote} uds, solicitado: {$cantidad} uds.");
            }

            $fila = Inventario::query()
                ->where('id_sucursal', $origenId)
                ->where('id_lote', $lote->id)
                ->lockForUpdate()
                ->first();

            $disponible = 0;

            if ($fila !== null) {
                $disponible = (int) $fila->stock_individual;
            }

            if ($fila === null || $disponible < $cantidad) {
                throw new \RuntimeException("Stock insuficiente en origen para el lote {$lote->folio}. Disponible: {$disponible} uds, solicitado: {$cantidad} uds.");
            }

            $movimientos[] = [$fila, $lote, $cantidad];
        }

        return $movimientos;
    }
}
