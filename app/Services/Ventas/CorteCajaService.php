<?php

namespace App\Services\Ventas;

use App\Models\Alerta;
use App\Models\CorteCaja;
use App\Models\MovimientoCaja;
use App\Models\Sucursal;
use App\Models\TipoAlerta;
use App\Models\Venta;
use Illuminate\Database\Eloquent\Collection;

/**
 * Procesamiento y cálculo de cortes de caja.
 *
 * Centraliza el alta y cierre de cortes, el registro de movimientos y el
 * resumen de ventas del día por método de pago. El controlador conserva la
 * validación y las respuestas HTTP; aquí vive la escritura y el cálculo.
 */
class CorteCajaService
{
    /**
     * Abre un corte de caja para la sucursal y notifica la caja activa.
     *
     * La notificación es de mejor esfuerzo: si falla no bloquea la apertura.
     */
    public function abrir(Sucursal $sucursal, int $idUsuario, string $caja, string $turno, float $efectivoInicial): CorteCaja
    {
        $corte = CorteCaja::create([
            'id_sucursal' => $sucursal->id,
            'id_usuario' => $idUsuario,
            'caja' => $caja,
            'turno' => $turno,
            'efectivo_inicial' => $efectivoInicial,
            'efectivo_declarado' => 0,
            'efectivo_esperado' => $efectivoInicial,
            'diferencia' => 0,
            'fecha_inicio' => now(),
            'estado' => 'abierto',
        ]);

        $this->notificarCajaActiva($corte, $sucursal->id);

        return $corte;
    }

    /**
     * Registra un movimiento (ingreso/retiro) sobre un corte abierto.
     */
    public function registrarMovimiento(CorteCaja $corte, int $idUsuario, string $tipo, float $monto, ?string $motivo): MovimientoCaja
    {
        return MovimientoCaja::create([
            'id_corte_caja' => $corte->id,
            'id_usuario' => $idUsuario,
            'tipo' => $tipo,
            'monto' => $monto,
            'motivo' => $motivo,
        ]);
    }

    /**
     * Cierra un corte calculando el esperado real y la diferencia.
     *
     * @return array{esperado: float, declarado: float, diferencia: float}
     */
    public function cerrar(CorteCaja $corte, float $declarado): array
    {
        $esperado = $corte->efectivoEsperado();
        $diferencia = round($declarado - $esperado, 2);

        $corte->update([
            'efectivo_declarado' => $declarado,
            'efectivo_esperado' => $esperado,
            'diferencia' => $diferencia,
            'fecha_cierre' => now(),
            'estado' => 'cerrado',
            'cierre_automatico' => false,
        ]);

        return [
            'esperado' => $esperado,
            'declarado' => $declarado,
            'diferencia' => $diferencia,
        ];
    }

    /**
     * Resumen de ventas del día en la sucursal, desglosado por método de pago.
     *
     * @return array{ventasHoy: Collection<int, Venta>, totalHoy: float, efectivoHoy: float, tarjetaHoy: float, transferenciaHoy: float}
     */
    public function resumenDelDia(int $idSucursal): array
    {
        $hoyInicio = now()->startOfDay();
        $ventasHoy = Venta::where('id_sucursal', $idSucursal)->where('creado_en', '>=', $hoyInicio)->with('pago')->get();
        $totalHoy = (float) $ventasHoy->sum('total');
        $efectivoHoy = (float) $ventasHoy->filter(fn (Venta $v) => strcasecmp($v->pago->metodo, 'Efectivo') === 0)->sum('total');
        $tarjetaHoy = (float) $ventasHoy->filter(fn (Venta $v) => strcasecmp($v->pago->metodo, 'Tarjeta') === 0)->sum('total');
        $transferenciaHoy = (float) $ventasHoy->filter(fn (Venta $v) => strcasecmp($v->pago->metodo, 'Transferencia') === 0)->sum('total');

        return compact('ventasHoy', 'totalHoy', 'efectivoHoy', 'tarjetaHoy', 'transferenciaHoy');
    }

    /**
     * Notifica la activación de una caja sin bloquear el flujo si falla.
     */
    private function notificarCajaActiva(CorteCaja $corte, int $idSucursal): void
    {
        try {
            $tipoCaja = TipoAlerta::where('nombre', 'CIERRE_CAJA')->first();

            if ($tipoCaja) {
                Alerta::create([
                    'id_tipo_alerta' => $tipoCaja->id,
                    'id_sucursal' => $idSucursal,
                    'entidad_tipo' => 'corte_caja',
                    'entidad_id' => $corte->id,
                    'estado' => Alerta::ESTADO_ACTIVA,
                ]);
            }
        } catch (\Throwable $e) {
            // No bloquear el flujo si falla la notificación
        }
    }
}
