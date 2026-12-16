<?php

namespace App\Services\Inventarios;

use App\Models\Inventario;
use App\Models\Lote;
use App\Models\Merma;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

/**
 * Administración de lotes y sus existencias.
 *
 * Centraliza la baja de unidades (merma) y la anulación de lotes, que
 * descuentan inventario y conservan el historial. El controlador conserva la
 * validación del request y las respuestas HTTP.
 */
class LoteService
{
    /**
     * Da de baja unidades de un lote en la sucursal indicada.
     *
     * Resta del inventario de la sucursal y registra el motivo en `mermas`.
     * `lote.stock_lote` queda intacto como histórico de la entrada.
     *
     * @throws ValidationException Cuando el lote no tiene existencia en la
     *                             sucursal o la cantidad supera el restante.
     */
    public function darDeBaja(int $loteId, int $sucursalId, int $unidades, string $motivo, ?string $nota, int $usuarioId): void
    {
        DB::transaction(function () use ($loteId, $sucursalId, $unidades, $motivo, $nota, $usuarioId): void {
            $fila = Inventario::query()
                ->where('id_sucursal', $sucursalId)
                ->where('id_lote', $loteId)
                ->lockForUpdate()
                ->first();

            if ($fila === null) {
                throw ValidationException::withMessages([
                    'cantidad' => 'El lote no tiene existencia registrada en esta sucursal.',
                ]);
            }

            if ($fila->stock_individual < $unidades) {
                throw ValidationException::withMessages([
                    'cantidad' => "La cantidad ({$unidades}) supera el restante ({$fila->stock_individual}) en esta sucursal.",
                ]);
            }

            $fila->ajustarUnidadesIndividuales(-$unidades);

            Merma::create([
                'id_sucursal' => $sucursalId,
                'id_lote' => $loteId,
                'cantidad' => $unidades,
                'motivo' => $motivo,
                'nota' => $nota,
                'id_usuario' => $usuarioId,
            ]);
        });
    }

    /**
     * Anula un lote que ya no tiene existencias en ninguna sucursal.
     *
     * @return array{0: bool, 1: string} Anulado y mensaje de resultado.
     */
    public function anular(Lote $lote): array
    {
        return DB::transaction(function () use ($lote): array {
            $vigente = Lote::query()->whereKey($lote->id)->lockForUpdate()->firstOrFail();

            if ($vigente->anulado_en !== null) {
                return [false, "El lote {$vigente->folio} ya está anulado."];
            }

            $existencias = (int) Inventario::where('id_lote', $vigente->id)->sum('stock_individual');

            if ($existencias > 0) {
                return [false, "No se puede anular el lote {$vigente->folio}: aún tiene {$existencias} unidades en existencia. Da de baja las unidades primero."];
            }

            $vigente->update(['anulado_en' => now()]);

            return [true, "El lote {$vigente->folio} quedó anulado."];
        });
    }
}
