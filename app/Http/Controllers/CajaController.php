<?php

namespace App\Http\Controllers;

use App\Models\CorteCaja;
use App\Models\CorteCiego;
use App\Models\Sucursal;
use App\Models\User;
use App\Services\Ventas\CorteCajaService;
use App\Support\CierreCajaTurno;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class CajaController extends Controller
{
    /**
     * Turnos oficiales del sistema: solo Mañana y Tarde.
     *
     * Se persiste como Matutino/Vespertino para compatibilidad histórica.
     */
    public const TURNOS = [
        'Matutino' => 'Mañana',
        'Vespertino' => 'Tarde',
    ];

    public function __construct(private readonly CorteCajaService $corteCajaService) {}

    /**
     * Panel principal de caja: cortes abiertos y operación diaria (sin historial para aligerar).
     */
    public function index(Request $request): View
    {
        $usuario = $request->user();
        $sucursalId = (int) ($request->query('sucursal') ?? session('active_sucursal_id') ?? $usuario->id_sucursal ?? 0);
        if ($sucursalId <= 0) {
            $sucursalId = (int) (Sucursal::orderBy('nombre_sucursal')->value('id') ?? 0);
        }

        $sucursal = $sucursalId ? Sucursal::find($sucursalId) : null;
        $sucursales = Sucursal::where('es_activa', true)->orderBy('nombre_sucursal')->get();

        $cortesAbiertos = collect();
        $miCorte = null;
        $esCorteCiego = false;
        $historialCount = 0;

        if ($sucursal) {
            // Cierra de forma perezosa las cajas que ya vencieron su turno
            // (respaldo del comando programado, útil al recargar la página).
            CierreCajaTurno::procesar($sucursal->id);

            $cortesAbiertos = CorteCaja::with(['usuario', 'movimientos.usuario'])
                ->where('id_sucursal', $sucursal->id)
                ->where('estado', 'abierto')
                ->orderByDesc('fecha_inicio')
                ->get()
                ->each(fn (CorteCaja $c) => $c->setAttribute('efectivo_esperado_calculado', $c->efectivoEsperado()));

            $miCorte = $usuario
                ? $cortesAbiertos->firstWhere('id_usuario', $usuario->id)
                : null;

            $historialCount = CorteCaja::where('id_sucursal', $sucursal->id)->where('estado', 'cerrado')->count();
            $esCorteCiego = $usuario ? (bool) CorteCiego::where('id_usuarios', $usuario->id)->value('corte_ciego') : false;
        }

        // Resumen del día para la sucursal
        $resumenHoy = $sucursal ? $this->corteCajaService->resumenDelDia($sucursal->id) : null;

        return view('pages.caja.index', compact('sucursal', 'sucursales', 'cortesAbiertos', 'miCorte', 'esCorteCiego', 'resumenHoy', 'sucursalId', 'historialCount'));
    }

    /**
     * Ventana dedicada de historial y auditoría (filtros + resumen + trazabilidad completa).
     */
    public function auditoria(Request $request): View
    {
        $usuario = $request->user();
        $sucursalId = (int) ($request->query('sucursal') ?? session('active_sucursal_id') ?? $usuario->id_sucursal ?? 0);
        if ($sucursalId <= 0) {
            $sucursalId = (int) (Sucursal::orderBy('nombre_sucursal')->value('id') ?? 0);
        }

        $sucursal = $sucursalId ? Sucursal::find($sucursalId) : null;
        $sucursales = Sucursal::where('es_activa', true)->orderBy('nombre_sucursal')->get();

        $historial = collect();
        $audFiltros = [
            'aud_desde' => trim((string) $request->query('aud_desde', '')),
            'aud_hasta' => trim((string) $request->query('aud_hasta', '')),
            'aud_turno' => trim((string) $request->query('aud_turno', '')),
            'aud_caja' => trim((string) $request->query('aud_caja', '')),
            'aud_usuario' => trim((string) $request->query('aud_usuario', '')),
            'aud_estado' => trim((string) $request->query('aud_estado', '')),
        ];
        $auditoriaResumen = null;
        $usuariosFiltro = collect();

        if ($sucursal) {
            $historialQuery = CorteCaja::with(['usuario', 'movimientos.usuario', 'ventas.pago'])
                ->where('id_sucursal', $sucursal->id)
                ->where('estado', 'cerrado');

            if ($audFiltros['aud_desde'] !== '') {
                $historialQuery->whereDate('fecha_cierre', '>=', $audFiltros['aud_desde']);
            }
            if ($audFiltros['aud_hasta'] !== '') {
                $historialQuery->whereDate('fecha_cierre', '<=', $audFiltros['aud_hasta']);
            }
            if (in_array($audFiltros['aud_turno'], array_keys(self::TURNOS), true)) {
                $historialQuery->where('turno', $audFiltros['aud_turno']);
            }
            if ($audFiltros['aud_caja'] !== '') {
                $historialQuery->where('caja', $audFiltros['aud_caja']);
            }
            if ($audFiltros['aud_usuario'] !== '' && ctype_digit($audFiltros['aud_usuario'])) {
                $historialQuery->where('id_usuario', (int) $audFiltros['aud_usuario']);
            }
            if (in_array($audFiltros['aud_estado'], ['cuadrado', 'faltante', 'sobrante'], true)) {
                $estadoFiltro = $audFiltros['aud_estado'];

                if ($estadoFiltro === 'cuadrado') {
                    $historialQuery->where('diferencia', 0);
                } elseif ($estadoFiltro === 'faltante') {
                    $historialQuery->where('diferencia', '<', 0);
                } else {
                    $historialQuery->where('diferencia', '>', 0);
                }
            }

            $historial = $historialQuery->orderByDesc('fecha_cierre')->limit(100)->get();

            $totalCierres = $historial->count();
            $cuadrados = $historial->filter(fn (CorteCaja $c) => (float) $c->diferencia === 0.0)->count();
            $faltantes = $historial->filter(fn (CorteCaja $c) => (float) $c->diferencia < 0)->count();
            $sobrantes = $historial->filter(fn (CorteCaja $c) => (float) $c->diferencia > 0)->count();
            $sumDiferencia = round($historial->sum(fn (CorteCaja $c) => (float) $c->diferencia), 2);
            $sumEsperado = round($historial->sum(fn (CorteCaja $c) => (float) $c->efectivo_esperado), 2);
            $sumDeclarado = round($historial->sum(fn (CorteCaja $c) => (float) $c->efectivo_declarado), 2);
            $auditoriaResumen = compact('totalCierres', 'cuadrados', 'faltantes', 'sobrantes', 'sumDiferencia', 'sumEsperado', 'sumDeclarado');

            $usuariosFiltro = User::whereIn('id', $historial->pluck('id_usuario')->unique()->filter())
                ->orWhere('id_sucursal', $sucursal->id)
                ->orderBy('nombre')->limit(50)->get(['id', 'nombre', 'apellido']);
        }

        return view('pages.caja.auditoria', compact('sucursal', 'sucursales', 'historial', 'audFiltros', 'auditoriaResumen', 'usuariosFiltro', 'sucursalId'));
    }

    /**
     * Abre una caja (corte) para la sucursal activa.
     */
    public function abrir(Request $request): RedirectResponse
    {
        $data = $request->validate([
            'id_sucursal' => ['required', 'integer', 'exists:sucursales,id'],
            'caja' => ['required', 'string', 'max:30'],
            'turno' => ['required', 'string', 'in:Matutino,Vespertino'],
            'efectivo_inicial' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'redirect_to' => ['nullable', 'string', 'in:punto-venta,caja'],
        ]);

        $sucursal = Sucursal::query()->findOrFail((int) $data['id_sucursal']);

        if (! $sucursal->es_activa) {
            return back()->with('error', 'La sucursal seleccionada está inactiva.');
        }

        // Solo una caja abierta por usuario y sucursal: se permite tener cajas abiertas en distintas sucursales.
        $yaTieneAbierta = CorteCaja::where('id_usuario', $request->user()->id)
            ->where('id_sucursal', $sucursal->id)
            ->where('estado', 'abierto')
            ->exists();

        if ($yaTieneAbierta) {
            return back()->with('error', 'Ya tienes una caja abierta en esta sucursal. Cierra tu caja actual antes de abrir otra.');
        }

        // Multi-caja: se permite más de un abierto por sucursal, pero no duplicar misma caja+turno abierta.
        $duplicado = CorteCaja::where('id_sucursal', $sucursal->id)
            ->where('caja', $data['caja'])
            ->where('turno', $data['turno'])
            ->where('estado', 'abierto')
            ->exists();

        if ($duplicado) {
            return back()->with('error', "Ya existe una caja abierta «{$data['caja']}» en turno {$data['turno']} para {$sucursal->nombre_sucursal}. Cierra ese corte antes de abrir otro igual.");
        }

        $corte = $this->corteCajaService->abrir(
            $sucursal,
            $request->user()->id,
            $data['caja'],
            $data['turno'],
            (float) $data['efectivo_inicial'],
        );

        $mensaje = "Caja «{$data['caja']}» abierta en {$sucursal->nombre_sucursal} — turno {$data['turno']} con $".number_format((float) $data['efectivo_inicial'], 2).' inicial.';

        // Abrir la caja desde el Punto de Venta devuelve al usuario a su venta
        // en curso (el carrito vive en sesión y se conserva) y reabre el cobro.
        if (($data['redirect_to'] ?? null) === 'punto-venta') {
            return redirect()->route('punto-venta.index', ['cobrar' => 1])->with('success', $mensaje);
        }

        return redirect()->route('caja.index', ['sucursal' => $sucursal->id])->with('success', $mensaje);
    }

    /**
     * Registra un movimiento (ingreso/retiro) sobre un corte abierto.
     */
    public function movimiento(Request $request, CorteCaja $corte): RedirectResponse
    {
        if ($corte->estado !== 'abierto') {
            return back()->with('error', 'Solo se pueden registrar movimientos en cajas abiertas.');
        }

        $data = $request->validate([
            'tipo' => ['required', 'in:ingreso,retiro'],
            'monto' => ['required', 'numeric', 'min:0.01', 'max:9999999'],
            'motivo' => ['nullable', 'string', 'max:255'],
        ]);

        $this->corteCajaService->registrarMovimiento(
            $corte,
            $request->user()->id,
            $data['tipo'],
            (float) $data['monto'],
            $data['motivo'] ?? null,
        );

        $etiqueta = $data['tipo'] === 'ingreso' ? 'Ingreso' : 'Retiro';

        return back()->with('success', "{$etiqueta} de $".number_format((float) $data['monto'], 2).' registrado en '.$corte->caja.' — '.$corte->turno.'.');
    }

    /**
     * Cierra un corte de caja calculando el esperado real.
     */
    public function cerrar(Request $request, CorteCaja $corte): RedirectResponse
    {
        if ($corte->estado !== 'abierto') {
            return back()->with('error', 'Este corte ya está cerrado.');
        }

        $data = $request->validate([
            'efectivo_declarado' => ['required', 'numeric', 'min:0', 'max:9999999'],
            'redirect_to' => ['nullable', 'string', 'in:punto-venta,caja'],
        ]);

        $resultado = $this->corteCajaService->cerrar($corte, (float) $data['efectivo_declarado']);
        $esperado = $resultado['esperado'];
        $declarado = $resultado['declarado'];
        $diferencia = $resultado['diferencia'];

        $mensaje = $diferencia === 0.0
            ? "Caja «{$corte->caja}» cerrada sin diferencia. Esperado y declarado: $".number_format($esperado, 2).'.'
            : "Caja «{$corte->caja}» cerrada. Esperado $".number_format($esperado, 2).', declarado $'.number_format($declarado, 2).' — diferencia $'.number_format($diferencia, 2).'.';

        // Cerrar la caja desde el Punto de Venta devuelve al usuario a su
        // operación (el carrito vive en sesión y se conserva).
        if (($data['redirect_to'] ?? null) === 'punto-venta') {
            return redirect()->route('punto-venta.index')->with('success', $mensaje);
        }

        return back()->with('success', $mensaje);
    }
}
