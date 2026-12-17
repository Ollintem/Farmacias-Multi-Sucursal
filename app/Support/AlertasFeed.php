<?php

namespace App\Support;

use App\Models\Alerta;
use App\Models\AlertaUsuario;
use App\Models\CorteCaja;
use App\Models\Lote;
use App\Models\Modulo;
use App\Models\Producto;
use App\Models\TipoAlerta;
use App\Models\Traspaso;
use App\Models\Venta;
use App\Services\Inventarios\InventarioService;
use Carbon\Carbon;
use Carbon\CarbonImmutable;
use Carbon\CarbonInterface;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;

/**
 * Arma el listado único de notificaciones estilo Facebook.
 *
 * Cada aviso trae: id estable, tipo, título, detalle, url, fecha y prioridad.
 * Lo leído se persiste en alertas/alertas_usuarios (fecha_leido + estado).
 *
 * @phpstan-type FechaAviso Carbon|CarbonImmutable
 * @phpstan-type Aviso array{id: string, tipo: string, titulo: string, detalle: string, url: string, fecha: FechaAviso|null, prioridad: string, icono: string, mensaje?: string|null, avatar?: string, nivel?: string, destino_url?: string, destino_etiqueta?: string, traspaso_id?: int, grupo?: string, subtipo?: string, alerta_id?: int, leida?: bool, tiempo?: string, fecha_texto?: string|null, usuario_id?: int|null, corte_id?: int}
 */
class AlertasFeed
{
    public const GRUPO_STOCK = 'stock';

    public const GRUPO_CADUCIDAD = 'caducidad';

    public const GRUPO_TRASPASOS = 'traspasos';

    public const GRUPO_VENTAS = 'ventas';

    public const GRUPO_CAJA = 'caja';

    /**
     * Clasificación de cada tipo de alerta en su grupo del centro de alertas.
     *
     * Stock agrupa STOCK_BAJO; Caducidad agrupa CADUCIDAD_PROXIMA y
     * PRODUCTO_CADUCADO; Traspasos agrupa PENDIENTE, RECIBIDO y RECHAZADO.
     */
    private const TIPOS_POR_GRUPO = [
        'STOCK_BAJO' => self::GRUPO_STOCK,
        'CADUCIDAD_PROXIMA' => self::GRUPO_CADUCIDAD,
        'PRODUCTO_CADUCADO' => self::GRUPO_CADUCIDAD,
        'TRASPASO_PENDIENTE' => self::GRUPO_TRASPASOS,
        'TRASPASO_RECIBIDO' => self::GRUPO_TRASPASOS,
        'TRASPASO_RECHAZADO' => self::GRUPO_TRASPASOS,
        'VENTAS_RESUMEN' => self::GRUPO_VENTAS,
        'CIERRE_CAJA' => self::GRUPO_CAJA,
    ];

    /**
     * Grupo del centro de alertas al que pertenece un tipo.
     */
    public static function grupoDeTipo(string $nombreTipo): string
    {
        return self::TIPOS_POR_GRUPO[$nombreTipo] ?? self::GRUPO_VENTAS;
    }

    /**
     * Construye todos los avisos de la sucursal, nuevos primero.
     *
     * @return array<int, Aviso>
     */
    public static function items(?int $sucursalId): array
    {
        if (! $sucursalId) {
            return [];
        }

        $avisos = [];

        $pendientes = Traspaso::query()
            ->with(['sucursalOrigen', 'sucursalDestino', 'detalles.lote.producto', 'solicitadoPor'])
            ->where(function ($query) use ($sucursalId): void {
                $query->where('sucursal_a', $sucursalId)
                    ->orWhere('sucursal_b', $sucursalId);
            })
            ->whereIn('estado', ['pendiente', 'enviado'])
            ->orderByDesc('id')
            ->limit(30)
            ->get();

        foreach ($pendientes as $traspaso) {
            $totalUnidades = (int) $traspaso->detalles->sum('cantidad');
            $nombreProducto = $traspaso->detalles->first()?->lote->producto->nombre_producto
                ?? ($traspaso->detalles->count() > 1 ? $traspaso->detalles->count().' lotes' : 'Lotes solicitados');

            $esOrigen = (int) $traspaso->sucursal_a === (int) $sucursalId;
            $estado = strtolower((string) $traspaso->estado);
            $accion = $estado === 'pendiente'
                ? ($esOrigen ? 'Por enviar' : 'En espera de envío')
                : ($esOrigen ? 'En tránsito' : 'Por aceptar');

            $avisos[] = [
                'id' => "traspaso:{$traspaso->id}",
                'tipo' => 'traspasos',
                'traspaso_id' => $traspaso->id,
                'titulo' => "Traspaso T-{$traspaso->id}: {$nombreProducto}",
                'detalle' => "{$accion} · {$totalUnidades} uds. desde {$traspaso->sucursalOrigen->nombre_sucursal} hacia {$traspaso->sucursalDestino->nombre_sucursal} · pidió {$traspaso->solicitadoPor->name}",
                'mensaje' => $traspaso->mensaje,
                'avatar' => mb_strtoupper(mb_substr($traspaso->sucursalOrigen->nombre_sucursal, 0, 1)),
                'url' => route('alertas.index', ['sucursal' => $sucursalId, 'filtro' => 'traspasos']),
                'destino_url' => route('entradas-de-almacen.index', ['sucursal' => $sucursalId, 'tipo' => 'traspasos']),
                'destino_etiqueta' => 'Ir a traspasos',
                'fecha' => $traspaso->creado_en,
                'prioridad' => 'alta',
                'icono' => '⇄',
            ];
        }

        foreach (self::stockBajoDeSucursal($sucursalId) as $fila) {
            $producto = $fila['producto'];

            $avisos[] = [
                'id' => "stock:{$producto->id}",
                'tipo' => 'stock',
                'titulo' => "Stock bajo: {$producto->nombre_producto}",
                'detalle' => "Quedan {$fila['stock']} uds. · mínimo configurado {$fila['minimo']}",
                'mensaje' => null,
                'avatar' => mb_strtoupper(mb_substr($producto->nombre_producto, 0, 1)),
                'nivel' => 'rojo',
                'url' => route('alertas.index', ['sucursal' => $sucursalId, 'filtro' => 'stock']),
                'destino_url' => route('inventario.index', ['sucursal' => $sucursalId]),
                'destino_etiqueta' => 'Ir a inventario',
                'fecha' => null,
                'prioridad' => 'alta',
                'icono' => '⚠',
            ];
        }

        $proximos = self::lotesPorCaducarQuery($sucursalId)
            ->with(['producto', 'inventarios.sucursal'])
            ->orderByRaw('COALESCE(fecha_de_caducidad, fecha_caducidad) ASC')
            ->limit(60)
            ->get();

        foreach ($proximos as $lote) {
            $fechaRaw = $lote->fecha_de_caducidad ?? $lote->fecha_caducidad;
            $fecha = $fechaRaw ? Carbon::parse($fechaRaw) : null;
            $productoLote = $lote->producto;
            $nombre = $productoLote !== null ? $productoLote->nombre_producto : 'Producto sin nombre';
            $hoy = Carbon::today();

            if ($fecha && $fecha->lt($hoy)) {
                $etiqueta = 'Caducado';
                $prioridad = 'alta';
                $nivel = 'rojo';
            } elseif ($fecha && (int) $hoy->diffInDays($fecha) <= 30) {
                $dias = (int) $hoy->diffInDays($fecha);
                $etiqueta = "Caduca en {$dias} días · {$fecha->format('Y-m-d')}";
                $prioridad = 'alta';
                $nivel = 'rojo';
            } elseif ($fecha && (int) $hoy->diffInDays($fecha) <= 90) {
                $dias = (int) $hoy->diffInDays($fecha);
                $etiqueta = "Media vida · {$dias} días · {$fecha->format('Y-m-d')}";
                $prioridad = 'media';
                $nivel = 'amarillo';
            } elseif ($fecha) {
                $dias = (int) $hoy->diffInDays($fecha);
                $etiqueta = "Vigente · {$dias} días · {$fecha->format('Y-m-d')}";
                $prioridad = 'baja';
                $nivel = 'verde';
            } else {
                $etiqueta = 'Sin fecha de caducidad';
                $prioridad = 'media';
                $nivel = 'amarillo';
            }

            $avisos[] = [
                'id' => "caducidad:{$lote->id}",
                'tipo' => 'caducidades',
                'titulo' => "Por caducar: {$nombre}",
                'detalle' => "Lote {$lote->folio} · {$etiqueta}",
                'mensaje' => null,
                'avatar' => mb_strtoupper(mb_substr($nombre, 0, 1)),
                'nivel' => $nivel,
                'url' => route('alertas.index', ['sucursal' => $sucursalId, 'filtro' => 'caducidad']),
                'destino_url' => route('lotes.index', ['sucursal' => $sucursalId]),
                'destino_etiqueta' => 'Ir a lotes y caducidades',
                'fecha' => $fecha,
                'prioridad' => $prioridad,
                'icono' => '●',
            ];
        }

        $resumenVentas = self::resumenVentasHoy($sucursalId);

        if ($resumenVentas['total_ventas'] > 0) {
            $ultimaVenta = $resumenVentas['ultima_venta'];

            $avisos[] = [
                'id' => "ventas:{$sucursalId}:".Carbon::today()->format('Y-m-d'),
                'tipo' => 'ventas',
                'titulo' => "Hoy: {$resumenVentas['total_ventas']} ventas · $".number_format($resumenVentas['monto_total'], 2),
                'detalle' => 'Ticket promedio $'.number_format($resumenVentas['ticket_promedio'], 2).' · '.($ultimaVenta !== null ? $ultimaVenta->folio : 'sin folio'),
                'mensaje' => null,
                'avatar' => '$',
                'url' => route('alertas.index', ['sucursal' => $sucursalId, 'filtro' => 'ventas']),
                'destino_url' => route('punto-venta.index'),
                'destino_etiqueta' => 'Ir a punto de venta',
                'fecha' => $ultimaVenta !== null ? $ultimaVenta->creado_en : Carbon::today(),
                'prioridad' => 'baja',
                'icono' => '▣',
            ];
        }

        $avisos = array_merge($avisos, self::avisosCaja($sucursalId));

        usort($avisos, function (array $a, array $b): int {
            $orden = ['alta' => 0, 'media' => 1, 'baja' => 2];

            if ($orden[$a['prioridad']] !== $orden[$b['prioridad']]) {
                return $orden[$a['prioridad']] <=> $orden[$b['prioridad']];
            }

            $fechaA = $a['fecha'] instanceof CarbonInterface ? $a['fecha']->getTimestamp() : 0;
            $fechaB = $b['fecha'] instanceof CarbonInterface ? $b['fecha']->getTimestamp() : 0;

            return $fechaB <=> $fechaA;
        });

        return $avisos;
    }

    /**
     * Avisos de cierre de caja para los cortes cuyo turno está por terminar
     * o ya venció. Cada aviso identifica a su dueño para que solo él lo vea.
     *
     * @return array<int, Aviso>
     */
    private static function avisosCaja(int $sucursalId): array
    {
        return CorteCaja::query()
            ->where('id_sucursal', $sucursalId)
            ->where('estado', 'abierto')
            ->get()
            ->filter(fn (CorteCaja $corte): bool => $corte->estaPorTerminarTurno() || $corte->turnoVencido())
            ->map(function (CorteCaja $corte) use ($sucursalId): array {
                $fin = $corte->finDeTurno();
                $minutos = (int) $corte->minutosParaFinDeTurno();
                $horario = CorteCaja::HORARIOS[$corte->claveTurno()] ?? [];
                $turno = $horario['etiqueta'] ?? ucfirst($corte->claveTurno());
                $finTexto = $fin?->format('H:i') ?? '—';

                if ($minutos > 0) {
                    $titulo = 'Cierra tu caja: turno por terminar';
                    $detalle = "{$corte->caja} · turno {$turno} termina a las {$finTexto}. Te quedan {$minutos} min.";
                    $prioridad = 'media';
                } else {
                    $restantes = max(0, CorteCaja::TOLERANCIA_CIERRE_MINUTOS + $minutos);
                    $cierreAuto = $fin?->copy()->addMinutes(CorteCaja::TOLERANCIA_CIERRE_MINUTOS)->format('H:i') ?? '—';
                    $titulo = 'Cierra tu caja: turno terminado';
                    $detalle = "{$corte->caja} · tolerancia de {$restantes} min. El sistema la cerrará automáticamente a las {$cierreAuto}.";
                    $prioridad = 'alta';
                }

                return [
                    'id' => "caja:{$corte->id}",
                    'tipo' => self::GRUPO_CAJA,
                    'titulo' => $titulo,
                    'detalle' => $detalle,
                    'mensaje' => null,
                    'avatar' => mb_strtoupper(mb_substr($corte->caja, 0, 1)),
                    'url' => route('caja.index', ['sucursal' => $sucursalId]),
                    'destino_url' => route('caja.index', ['sucursal' => $sucursalId]),
                    'destino_etiqueta' => 'Ir a caja',
                    'fecha' => $fin ?? now(),
                    'prioridad' => $prioridad,
                    'icono' => '⏱',
                    'usuario_id' => (int) $corte->id_usuario,
                    'corte_id' => (int) $corte->id,
                ];
            })
            ->values()
            ->all();
    }

    /**
     * Marca un solo aviso como leído (menú ••• de cada fila). Persiste en BD.
     */
    public static function marcarUna(int $sucursalId, string $id, ?int $usuarioId): void
    {
        if (! $usuarioId || trim($id) === '') {
            return;
        }

        $alerta = self::asegurarAlerta($sucursalId, trim($id));

        if (! $alerta) {
            return;
        }

        self::marcarLectura($alerta, $usuarioId);
    }

    /**
     * Marca una alerta como leída por su id de la tabla alertas.
     */
    public static function marcarLeidaPorAlerta(int $alertaId, ?int $usuarioId): void
    {
        if (! $usuarioId) {
            return;
        }

        $alerta = Alerta::find($alertaId);

        if (! $alerta) {
            return;
        }

        self::marcarLectura($alerta, $usuarioId);
    }

    /**
     * Crea o actualiza la fila de alertas_usuarios como LEIDA con fecha_leido.
     */
    private static function marcarLectura(Alerta $alerta, int $usuarioId): void
    {
        $lectura = AlertaUsuario::firstOrCreate(
            ['id_alerta' => $alerta->id, 'id_usuario' => $usuarioId],
            ['estado' => AlertaUsuario::ESTADO_PENDIENTE]
        );

        if ($lectura->estado !== AlertaUsuario::ESTADO_LEIDA || $lectura->fecha_leido === null) {
            $lectura->estado = AlertaUsuario::ESTADO_LEIDA;
            $lectura->fecha_leido = now()->toImmutable();
            $lectura->save();
        }

        self::olvidarConteo((int) $alerta->id_sucursal, $usuarioId);
    }

    /**
     * Desmarca un aviso (lo regresa a no leído) borrando su registro en alertas_usuarios.
     */
    public static function desmarcarUna(int $sucursalId, string $id, ?int $usuarioId): void
    {
        if (! $usuarioId || trim($id) === '') {
            return;
        }

        $id = trim($id);

        if (ctype_digit($id)) {
            AlertaUsuario::query()
                ->where('id_alerta', (int) $id)
                ->where('id_usuario', $usuarioId)
                ->delete();

            self::olvidarConteo($sucursalId, $usuarioId);

            return;
        }

        $origen = self::resolverAviso($id);

        if (! $origen) {
            return;
        }

        $alertasIds = Alerta::query()
            ->where('id_sucursal', $sucursalId)
            ->where('entidad_tipo', $origen['entidad_tipo'])
            ->where('entidad_id', $origen['entidad_id'])
            ->pluck('id');

        if ($alertasIds->isEmpty()) {
            return;
        }

        AlertaUsuario::query()
            ->whereIn('id_alerta', $alertasIds)
            ->where('id_usuario', $usuarioId)
            ->delete();

        self::olvidarConteo($sucursalId, $usuarioId);
    }

    /**
     * Busca un aviso por su id estable y le agrega estado de lectura.
     *
     * @return Aviso|null
     */
    public static function encontrar(int $sucursalId, string $id, ?int $usuarioId): ?array
    {
        $id = trim($id);

        if ($sucursalId <= 0 || $id === '') {
            return null;
        }

        foreach (self::items($sucursalId) as $aviso) {
            if ($aviso['id'] === $id) {
                // Los avisos de cierre de caja son privados de su dueño.
                if (isset($aviso['usuario_id'])
                    && $usuarioId !== null
                    && (int) $aviso['usuario_id'] !== (int) $usuarioId) {
                    return null;
                }

                $aviso['leida'] = in_array($id, self::leidas($sucursalId, $usuarioId), true);
                $aviso['tiempo'] = self::tiempoCorto($aviso['fecha'] ?? null);
                $aviso['fecha_texto'] = $aviso['fecha'] !== null
                    ? $aviso['fecha']->format('Y-m-d H:i')
                    : null;

                return $aviso;
            }
        }

        return null;
    }

    /**
     * Serializa un aviso para el feed y el modal de detalle.
     *
     * @param  Aviso  $aviso
     * @return array<string, mixed>
     */
    public static function serializar(array $aviso, bool $leida): array
    {
        return [
            'id' => $aviso['id'],
            'tipo' => $aviso['tipo'],
            'titulo' => $aviso['titulo'],
            'detalle' => $aviso['detalle'],
            'mensaje' => $aviso['mensaje'] ?? null,
            'avatar' => $aviso['avatar'] ?? '•',
            'nivel' => $aviso['nivel'] ?? null,
            'url' => $aviso['url'],
            'destino_url' => $aviso['destino_url'] ?? $aviso['url'],
            'destino_etiqueta' => $aviso['destino_etiqueta'] ?? 'Ir al apartado',
            'leida' => $leida,
            'tiempo' => $aviso['fecha'] !== null
                ? $aviso['fecha']->diffForHumans()
                : 'reciente',
            'tiempo_corto' => self::tiempoCorto($aviso['fecha'] ?? null),
            'fecha_texto' => $aviso['fecha_texto']
                ?? ($aviso['fecha'] !== null ? $aviso['fecha']->format('Y-m-d H:i') : null),
            'icono' => $aviso['icono'],
            'prioridad' => $aviso['prioridad'],
        ];
    }

    /**
     * Tiempo corto estilo Facebook: "5 min", "4 h", "3 d", la forma futura
     * ("en 3 d") o la fecha ya pasada en español.
     */
    public static function tiempoCorto(?CarbonInterface $fecha): string
    {
        if (! $fecha) {
            return 'reciente';
        }

        $esFutura = $fecha->isFuture();
        $minutos = (int) round(abs($fecha->diffInMinutes(now())));

        if ($minutos < 1) {
            return $esFutura ? 'en unos segundos' : 'ahora mismo';
        }

        if ($minutos < 60) {
            return $esFutura ? "en {$minutos} min" : "{$minutos} min";
        }

        $horas = (int) round(abs($fecha->diffInHours(now())));

        if ($horas < 24) {
            return $esFutura ? "en {$horas} h" : "{$horas} h";
        }

        $dias = (int) round(abs($fecha->diffInDays(now())));

        if ($dias < 7) {
            return $esFutura ? "en {$dias} d" : "{$dias} d";
        }

        return $fecha->copy()->locale('es')->isoFormat('D MMM YYYY');
    }

    /** @return array<int, string> */
    public static function leidas(int $sucursalId, ?int $usuarioId): array
    {
        if (! $usuarioId) {
            return [];
        }

        /** @var Collection<int, object{entidad_tipo: string, entidad_id: int|null, fecha_creado: string|null, id_sucursal: int}> $lecturas */
        $lecturas = AlertaUsuario::query()
            ->join('alertas', 'alertas.id', '=', 'alertas_usuarios.id_alerta')
            ->where('alertas_usuarios.id_usuario', $usuarioId)
            ->where('alertas.id_sucursal', $sucursalId)
            ->where(function ($query): void {
                $query->where('alertas_usuarios.estado', AlertaUsuario::ESTADO_LEIDA)
                    ->orWhereNotNull('alertas_usuarios.fecha_leido');
            })
            ->select('alertas.entidad_tipo', 'alertas.entidad_id', 'alertas.fecha_creado', 'alertas.id_sucursal')
            ->get();

        $ids = [];

        foreach ($lecturas as $lectura) {
            $avisoId = self::avisoIdDesdeAlerta(
                (string) $lectura->entidad_tipo,
                $lectura->entidad_id === null ? null : (int) $lectura->entidad_id,
                $lectura->fecha_creado ? Carbon::parse($lectura->fecha_creado) : null,
                (int) $lectura->id_sucursal
            );

            if ($avisoId !== null) {
                $ids[] = $avisoId;
            }
        }

        return array_values(array_unique($ids));
    }

    /**
     * @param  array<int, string>  $ids
     */
    public static function marcarTodas(int $sucursalId, array $ids, ?int $usuarioId): void
    {
        if (! $usuarioId) {
            return;
        }

        $ids = array_values(array_unique(array_filter(array_map(trim(...), $ids))));

        foreach ($ids as $id) {
            self::marcarUna($sucursalId, $id, $usuarioId);
        }
    }

    public static function noLeidasCount(?int $sucursalId, ?int $usuarioId = null): int
    {
        if (! $sucursalId) {
            return 0;
        }

        // El globo de la campana se pinta en cada página (sidebar y dos
        // campanas). Sin caché, cada una reconstruye y sincroniza todo el feed
        // (decenas de consultas y escrituras). Se cachea unos segundos y se
        // invalida al marcar/desmarcar avisos.
        return (int) Cache::remember(
            self::claveConteo($sucursalId, $usuarioId),
            now()->addSeconds(45),
            fn (): int => collect(self::listado($sucursalId, $usuarioId))
                ->where('leida', false)
                ->count(),
        );
    }

    /**
     * Clave de caché del globo de no leídas.
     */
    private static function claveConteo(int $sucursalId, ?int $usuarioId): string
    {
        return 'alertas:no-leidas:'.$sucursalId.':'.($usuarioId ?? 0);
    }

    /**
     * Invalida el globo de no leídas tras cambiar el estado de lectura.
     */
    private static function olvidarConteo(int $sucursalId, ?int $usuarioId): void
    {
        Cache::forget(self::claveConteo($sucursalId, $usuarioId));
    }

    /**
     * Sincroniza el feed dinámico con la tabla alertas.
     *
     * Garantiza una fila ACTIVA por cada aviso vigente y resuelve
     * (RESUELTA) las que dejaron de estarlo: traspasos que salieron de
     * pendiente/enviado y resúmenes de ventas de días anteriores.
     *
     * @param  array<int, Aviso>|null  $avisos  Avisos ya calculados para evitar
     *                                          reconstruir el feed dos veces.
     */
    public static function sincronizar(int $sucursalId, ?array $avisos = null): void
    {
        foreach (($avisos ?? self::items($sucursalId)) as $aviso) {
            self::asegurarAlerta($sucursalId, $aviso['id']);
        }

        $pendientesIds = Traspaso::query()
            ->where(function ($query) use ($sucursalId): void {
                $query->where('sucursal_a', $sucursalId)
                    ->orWhere('sucursal_b', $sucursalId);
            })
            ->whereIn('estado', ['pendiente', 'enviado'])
            ->pluck('id')
            ->all();

        $tipoPendienteId = TipoAlerta::where('nombre', 'TRASPASO_PENDIENTE')->value('id');

        if ($tipoPendienteId) {
            $stale = Alerta::query()
                ->where('id_sucursal', $sucursalId)
                ->where('estado', Alerta::ESTADO_ACTIVA)
                ->where('id_tipo_alerta', $tipoPendienteId)
                ->where('entidad_tipo', 'traspaso');

            if ($pendientesIds !== []) {
                $stale->whereNotIn('entidad_id', $pendientesIds);
            }

            $stale->update(['estado' => Alerta::ESTADO_RESUELTA, 'fecha_resuelto' => now()]);
        }

        $tipoVentasId = TipoAlerta::where('nombre', 'VENTAS_RESUMEN')->value('id');

        if ($tipoVentasId) {
            Alerta::query()
                ->where('id_sucursal', $sucursalId)
                ->where('estado', Alerta::ESTADO_ACTIVA)
                ->where('id_tipo_alerta', $tipoVentasId)
                ->whereDate('fecha_creado', '<', Carbon::today())
                ->update(['estado' => Alerta::ESTADO_RESUELTA, 'fecha_resuelto' => now()]);
        }

        $tipoStockId = TipoAlerta::where('nombre', 'STOCK_BAJO')->value('id');

        $tipoCierreCajaId = TipoAlerta::where('nombre', 'CIERRE_CAJA')->value('id');

        if ($tipoCierreCajaId) {
            $cortesAbiertosIds = CorteCaja::query()
                ->where('id_sucursal', $sucursalId)
                ->where('estado', 'abierto')
                ->pluck('id')
                ->all();

            $staleCaja = Alerta::query()
                ->where('id_sucursal', $sucursalId)
                ->where('estado', Alerta::ESTADO_ACTIVA)
                ->where('id_tipo_alerta', $tipoCierreCajaId)
                ->where('entidad_tipo', 'corte_caja');

            if ($cortesAbiertosIds !== []) {
                $staleCaja->whereNotIn('entidad_id', $cortesAbiertosIds);
            }

            $staleCaja->update(['estado' => Alerta::ESTADO_RESUELTA, 'fecha_resuelto' => now()]);
        }

        if ($tipoStockId) {
            $stockBajoIds = self::stockBajoDeSucursal($sucursalId)
                ->pluck('producto.id')
                ->all();

            $evaluadosIds = Producto::query()
                ->where('productos.es_activo', true)
                ->whereHas('inventarios', fn ($query) => $query->where('inventario.id_sucursal', $sucursalId))
                ->pluck('id')
                ->all();

            $staleStock = Alerta::query()
                ->where('id_sucursal', $sucursalId)
                ->where('estado', Alerta::ESTADO_ACTIVA)
                ->where('id_tipo_alerta', $tipoStockId)
                ->where('entidad_tipo', 'producto')
                ->whereIn('entidad_id', $evaluadosIds);

            if ($stockBajoIds !== []) {
                $staleStock->whereNotIn('entidad_id', $stockBajoIds);
            }

            $staleStock->update(['estado' => Alerta::ESTADO_RESUELTA, 'fecha_resuelto' => now()]);
        }
    }

    /**
     * Lotes con existencia en la sucursal que deben avisar por caducidad.
     *
     * Solo entran los caducados y los que vencen dentro de 90 días
     * (la misma ventana de EstadoCaducidad::PorVencer). Los lotes sin
     * fecha se conservan para avisar que falta capturarla. Los lotes
     * con más de 90 días de vida no generan notificación.
     *
     * @return Builder<Lote>
     */
    private static function lotesPorCaducarQuery(int $sucursalId): Builder
    {
        return app(InventarioService::class)->lotesProximosACaducar($sucursalId, incluirSinFecha: true);
    }

    /**
     * Ids de lotes cuya caducidad está a más de 90 días.
     *
     * Los usa el listado para ocultar alertas persistidas que ya no
     * corresponden a la ventana de aviso de 3 meses.
     *
     * @param  array<int, int|null>  $loteIds
     * @return array<int, int>
     */
    private static function lotesFueraDeVentana(array $loteIds): array
    {
        $loteIds = array_values(array_filter(array_map('intval', $loteIds)));

        if ($loteIds === []) {
            return [];
        }

        $limite = Carbon::today()->addDays(90)->endOfDay();

        return Lote::query()
            ->whereKey($loteIds)
            ->whereRaw('COALESCE(fecha_de_caducidad, fecha_caducidad) > ?', [$limite])
            ->pluck('id')
            ->map(fn (mixed $id): int => (int) $id)
            ->all();
    }

    /**
     * Listado de alertas de la sucursal leído desde el modelo Alerta.
     *
     * Cada fila trae su grupo (stock|caducidad|traspasos|ventas), su subtipo
     * (nombre del tipo_alerta) y si el usuario ya la leyó según
     * alertas_usuarios (estado LEIDA o fecha_leido). Los avisos del feed
     * conservan su presentación rica; las alertas persistidas sin aviso
     * vigente (p. ej. traspasos recibidos o stock bajo) se presentan desde
     * su tipo y entidad.
     *
     * @return array<int, Aviso>
     */
    public static function listado(?int $sucursalId, ?int $usuarioId): array
    {
        if (! $sucursalId) {
            return [];
        }

        $avisos = self::items($sucursalId);

        self::sincronizar($sucursalId, $avisos);

        $items = collect($avisos)->keyBy('id');

        $alertas = Alerta::query()
            ->with(['tipoAlerta', 'lecturas'])
            ->where('id_sucursal', $sucursalId)
            ->where('estado', Alerta::ESTADO_ACTIVA)
            ->orderByDesc('fecha_creado')
            ->orderByDesc('id')
            ->get();

        $lotesFueraDeVentana = self::lotesFueraDeVentana(
            $alertas->where('entidad_tipo', 'lote')->pluck('entidad_id')->filter()->all()
        );

        $delFeed = [];
        $extras = [];

        foreach ($alertas as $alerta) {
            $lectura = $usuarioId ? $alerta->lecturas->firstWhere('id_usuario', $usuarioId) : null;
            $leida = $lectura !== null && $lectura->estaLeida();

            $avisoId = self::avisoIdDesdeAlerta(
                (string) $alerta->entidad_tipo,
                $alerta->entidad_id === null ? null : (int) $alerta->entidad_id,
                $alerta->fecha_creado,
                (int) $alerta->id_sucursal
            );

            $item = ($avisoId !== null && $items->has($avisoId)) ? $items->get($avisoId) : null;

            // Una alerta de caducidad persistida deja de mostrarse cuando el
            // lote ya está a más de 3 meses: solo avisamos al acercarse.
            if ($item === null
                && $alerta->entidad_tipo === 'lote'
                && in_array((int) $alerta->entidad_id, $lotesFueraDeVentana, true)) {
                continue;
            }

            $fila = self::presentarAlerta($alerta, $item, $leida, $sucursalId);

            // Los avisos de cierre de caja son personales: solo su dueño los ve.
            if (($fila['grupo'] ?? null) === self::GRUPO_CAJA
                && $usuarioId !== null
                && isset($fila['usuario_id'])
                && (int) $fila['usuario_id'] !== (int) $usuarioId) {
                continue;
            }

            if ($item !== null) {
                $delFeed[] = $fila;
            } else {
                $extras[] = $fila;
            }
        }

        $ordenFeed = array_flip($items->keys()->all());

        usort($delFeed, fn (array $a, array $b): int => ($ordenFeed[$a['id']] ?? PHP_INT_MAX) <=> ($ordenFeed[$b['id']] ?? PHP_INT_MAX));

        return array_merge($delFeed, $extras);
    }

    /**
     * Presenta una alerta como fila del centro de alertas.
     *
     * @param  Aviso|null  $item
     * @return Aviso
     */
    private static function presentarAlerta(Alerta $alerta, ?array $item, bool $leida, int $sucursalId): array
    {
        $subtipo = $alerta->tipoAlerta->nombre;
        $grupo = self::grupoDeTipo($subtipo);

        if ($item !== null) {
            return array_merge($item, [
                'alerta_id' => $alerta->id,
                'grupo' => $grupo,
                'subtipo' => $subtipo,
                'tipo' => $grupo,
                'leida' => $leida,
            ]);
        }

        $generica = match ($alerta->entidad_tipo) {
            'traspaso' => self::presentarTraspasoGenerico($alerta, $sucursalId),
            'lote' => self::presentarLoteGenerico($alerta, $sucursalId),
            'producto' => self::presentarProductoGenerico($alerta, $sucursalId),
            'corte_caja' => self::presentarCorteCajaGenerico($alerta, $sucursalId),
            default => null,
        };

        $fecha = $alerta->fecha_creado ?? now()->toImmutable();
        $prioridad = match ($alerta->tipoAlerta?->nivel) {
            TipoAlerta::NIVEL_CRITICA, TipoAlerta::NIVEL_ADVERTENCIA => 'alta',
            default => $grupo === self::GRUPO_VENTAS ? 'baja' : 'media',
        };

        /** @var Aviso $fila */
        $fila = array_merge([
            'id' => "alerta:{$alerta->id}",
            'alerta_id' => $alerta->id,
            'grupo' => $grupo,
            'subtipo' => $subtipo,
            'tipo' => $grupo,
            'titulo' => $subtipo !== '' ? ucfirst(strtolower(str_replace('_', ' ', $subtipo))) : 'Alerta',
            'detalle' => trim("{$alerta->entidad_tipo} #{$alerta->entidad_id}"),
            'mensaje' => null,
            'avatar' => '•',
            'url' => route('alertas.index', ['sucursal' => $sucursalId, 'filtro' => $grupo]),
            'fecha' => $fecha,
            'prioridad' => $prioridad,
            'icono' => '●',
            'leida' => $leida,
        ], array_filter($generica ?? []));

        return $fila;
    }

    /**
     * Presenta un traspaso sin aviso vigente (recibido o rechazado).
     *
     * @return array<string, mixed>
     */
    private static function presentarTraspasoGenerico(Alerta $alerta, int $sucursalId): array
    {
        $traspaso = $alerta->entidad_id === null ? null : Traspaso::query()
            ->with(['sucursalOrigen', 'detalles.lote.producto', 'solicitadoPor'])
            ->whereKey($alerta->entidad_id)
            ->first();

        $subtipo = $alerta->tipoAlerta->nombre;
        $sufijo = match ($subtipo) {
            'TRASPASO_RECIBIDO' => ' · recibido',
            'TRASPASO_RECHAZADO' => ' · rechazado',
            default => '',
        };

        if (! $traspaso) {
            return ['detalle' => "Traspaso #{$alerta->entidad_id}{$sufijo}"];
        }

        $totalUnidades = (int) $traspaso->detalles->sum('cantidad');
        $nombreProducto = $traspaso->detalles->first()?->lote->producto->nombre_producto ?? 'Lotes solicitados';

        return [
            'id' => "traspaso:{$traspaso->id}",
            'titulo' => "Traspaso T-{$traspaso->id}: {$nombreProducto}{$sufijo}",
            'detalle' => "{$totalUnidades} uds. desde {$traspaso->sucursalOrigen->nombre_sucursal} · pidió {$traspaso->solicitadoPor->name}",
            'mensaje' => $traspaso->motivo_respuesta ?? $traspaso->mensaje,
            'avatar' => mb_strtoupper(mb_substr($traspaso->sucursalOrigen->nombre_sucursal, 0, 1)),
            'url' => route('alertas.index', ['sucursal' => $sucursalId, 'filtro' => 'traspasos']),
            'fecha' => $traspaso->respondido_en ?? $traspaso->creado_en ?? $alerta->fecha_creado,
            'icono' => '⇄',
            'traspaso_id' => $subtipo === 'TRASPASO_PENDIENTE' ? $traspaso->id : null,
        ];
    }

    /**
     * Presenta un lote sin aviso vigente (fuera de la ventana del feed).
     *
     * @return array<string, mixed>
     */
    private static function presentarLoteGenerico(Alerta $alerta, int $sucursalId): array
    {
        $lote = $alerta->entidad_id === null ? null : Lote::query()->with('producto')->whereKey($alerta->entidad_id)->first();

        if (! $lote) {
            return [];
        }

        $producto = $lote->getRelation('producto');
        $nombre = $producto instanceof Producto ? $producto->nombre_producto : 'Producto sin nombre';
        $fecha = $lote->fecha_de_caducidad ?? $lote->fecha_caducidad ?? $alerta->fecha_creado ?? now();

        return [
            'id' => "caducidad:{$lote->id}",
            'titulo' => "Por caducar: {$nombre}",
            'detalle' => "Lote {$lote->folio}",
            'avatar' => mb_strtoupper(mb_substr($nombre, 0, 1)),
            'url' => route('alertas.index', ['sucursal' => $sucursalId, 'filtro' => 'caducidad']),
            'fecha' => $fecha instanceof CarbonInterface ? $fecha : Carbon::parse($fecha),
            'icono' => '●',
        ];
    }

    /**
     * Presenta un aviso de stock bajo desde su producto.
     *
     * @return array<string, mixed>
     */
    private static function presentarProductoGenerico(Alerta $alerta, int $sucursalId): array
    {
        $producto = $alerta->entidad_id === null ? null : Producto::query()->whereKey($alerta->entidad_id)->first();
        $nombre = $producto !== null ? $producto->nombre_producto : "Producto #{$alerta->entidad_id}";

        return [
            'titulo' => "Stock bajo: {$nombre}",
            'detalle' => $producto ? "Código {$producto->codigo_barras} · revisa existencias" : 'Revisa existencias',
            'avatar' => mb_strtoupper(mb_substr($nombre, 0, 1)),
            'url' => route('inventario.index', ['sucursal' => $sucursalId]),
            'icono' => '⚠',
        ];
    }

    /**
     * Presenta un aviso de cierre de caja desde su corte.
     *
     * @return array<string, mixed>
     */
    private static function presentarCorteCajaGenerico(Alerta $alerta, int $sucursalId): array
    {
        $corte = $alerta->entidad_id === null ? null : CorteCaja::query()->whereKey($alerta->entidad_id)->first();

        if ($corte === null) {
            return ['titulo' => 'Cierre de caja pendiente'];
        }

        $fin = $corte->finDeTurno();
        $horario = CorteCaja::HORARIOS[$corte->claveTurno()] ?? [];
        $turno = $horario['etiqueta'] ?? ucfirst($corte->claveTurno());

        return [
            'titulo' => 'Cierra tu caja: turno por terminar',
            'detalle' => "{$corte->caja} · turno {$turno}".($fin !== null ? " · termina a las {$fin->format('H:i')}" : ''),
            'avatar' => mb_strtoupper(mb_substr($corte->caja, 0, 1)),
            'url' => route('caja.index', ['sucursal' => $sucursalId]),
            'destino_url' => route('caja.index', ['sucursal' => $sucursalId]),
            'destino_etiqueta' => 'Ir a caja',
            'icono' => '⏱',
            'usuario_id' => (int) $corte->id_usuario,
            'corte_id' => (int) $corte->id,
        ];
    }

    /**
     * Traduce el id estable del aviso ("traspaso:5", "caducidad:3",
     * "ventas:1:2026-10-07") a su origen dinámico entidad_tipo + entidad_id.
     *
     * @return array{entidad_tipo: string, entidad_id: int|null}|null
     */
    private static function resolverAviso(string $avisoId): ?array
    {
        $partes = explode(':', $avisoId);

        if ($partes[0] === 'traspaso' && isset($partes[1]) && is_numeric($partes[1])) {
            return ['entidad_tipo' => 'traspaso', 'entidad_id' => (int) $partes[1]];
        }

        if ($partes[0] === 'caducidad' && isset($partes[1]) && is_numeric($partes[1])) {
            return ['entidad_tipo' => 'lote', 'entidad_id' => (int) $partes[1]];
        }

        if ($partes[0] === 'ventas' && isset($partes[1]) && is_numeric($partes[1])) {
            return ['entidad_tipo' => 'ventas', 'entidad_id' => (int) $partes[1]];
        }

        if ($partes[0] === 'stock' && isset($partes[1]) && is_numeric($partes[1])) {
            return ['entidad_tipo' => 'producto', 'entidad_id' => (int) $partes[1]];
        }

        if ($partes[0] === 'caja' && isset($partes[1]) && is_numeric($partes[1])) {
            return ['entidad_tipo' => 'corte_caja', 'entidad_id' => (int) $partes[1]];
        }

        return null;
    }

    /**
     * Reconstruye el id estable del aviso desde una fila de alertas.
     */
    private static function avisoIdDesdeAlerta(string $entidadTipo, ?int $entidadId, ?CarbonInterface $fechaCreado, int $sucursalId): ?string
    {
        if ($entidadTipo === 'traspaso' && $entidadId !== null) {
            return "traspaso:{$entidadId}";
        }

        if ($entidadTipo === 'lote' && $entidadId !== null) {
            return "caducidad:{$entidadId}";
        }

        if ($entidadTipo === 'ventas' && $entidadId !== null) {
            $fecha = ($fechaCreado ?? Carbon::today())->format('Y-m-d');

            return "ventas:{$entidadId}:{$fecha}";
        }

        if ($entidadTipo === 'corte_caja' && $entidadId !== null) {
            return "caja:{$entidadId}";
        }

        return null;
    }

    /**
     * Garantiza que exista la fila de alerta + tipo para un aviso del feed.
     */
    private static function asegurarAlerta(int $sucursalId, string $avisoId): ?Alerta
    {
        $origen = self::resolverAviso($avisoId);

        if (! $origen) {
            return null;
        }

        $nombreTipo = match ($origen['entidad_tipo']) {
            'traspaso' => self::tipoParaTraspaso($origen['entidad_id']),
            'lote' => self::tipoParaLote($origen['entidad_id']),
            'ventas' => 'VENTAS_RESUMEN',
            'producto' => 'STOCK_BAJO',
            'corte_caja' => 'CIERRE_CAJA',
            default => null,
        };

        if (! $nombreTipo) {
            return null;
        }

        $tipo = self::asegurarTipoAlerta($nombreTipo);

        if ($origen['entidad_tipo'] === 'ventas') {
            $existente = Alerta::query()
                ->where('id_tipo_alerta', $tipo->id)
                ->where('id_sucursal', $sucursalId)
                ->where('entidad_tipo', 'ventas')
                ->where('entidad_id', $origen['entidad_id'])
                ->whereDate('fecha_creado', Carbon::today())
                ->first();

            if ($existente) {
                return $existente;
            }
        } else {
            $existente = Alerta::query()
                ->where('id_tipo_alerta', $tipo->id)
                ->where('id_sucursal', $sucursalId)
                ->where('entidad_tipo', $origen['entidad_tipo'])
                ->where('entidad_id', $origen['entidad_id'])
                ->orderByDesc('id')
                ->first();

            if ($existente) {
                if ($existente->estado !== Alerta::ESTADO_ACTIVA) {
                    $existente->estado = Alerta::ESTADO_ACTIVA;
                    $existente->fecha_resuelto = null;
                    $existente->save();
                }

                return $existente;
            }
        }

        return Alerta::create([
            'id_tipo_alerta' => $tipo->id,
            'id_sucursal' => $sucursalId,
            'entidad_tipo' => $origen['entidad_tipo'],
            'entidad_id' => $origen['entidad_id'],
            'estado' => Alerta::ESTADO_ACTIVA,
        ]);
    }

    /**
     * Productos de la sucursal cuyo stock está por debajo del mínimo configurado.
     *
     * Solo aplica cuando la presentación principal tiene stock_minimo > 0:
     * sin mínimo explícito no se genera alerta de stock bajo.
     *
     * @return Collection<int, array{producto: Producto, stock: int, minimo: int}>
     */
    private static function stockBajoDeSucursal(int $sucursalId): Collection
    {
        return app(InventarioService::class)->productosConStockBajo($sucursalId);
    }

    private static function tipoParaTraspaso(?int $traspasoId): string
    {
        if ($traspasoId) {
            $estado = strtolower((string) Traspaso::whereKey($traspasoId)->value('estado'));

            if (in_array($estado, ['aceptado', 'recibido', 'aprobado', 'completado'], true)) {
                return 'TRASPASO_RECIBIDO';
            }

            if (in_array($estado, ['rechazado', 'cancelado'], true)) {
                return 'TRASPASO_RECHAZADO';
            }
        }

        return 'TRASPASO_PENDIENTE';
    }

    private static function tipoParaLote(?int $loteId): string
    {
        if ($loteId) {
            $lote = Lote::query()->whereKey($loteId)->first();

            if ($lote !== null && $lote->estaCaducado()) {
                return 'PRODUCTO_CADUCADO';
            }
        }

        return 'CADUCIDAD_PROXIMA';
    }

    /**
     * Garantiza que exista el tipo de alerta (útil en tests sin seeders).
     */
    private static function asegurarTipoAlerta(string $nombre): TipoAlerta
    {
        $existente = TipoAlerta::where('nombre', $nombre)->first();

        if ($existente) {
            return $existente;
        }

        $niveles = [
            'STOCK_BAJO' => TipoAlerta::NIVEL_ADVERTENCIA,
            'CADUCIDAD_PROXIMA' => TipoAlerta::NIVEL_ADVERTENCIA,
            'PRODUCTO_CADUCADO' => TipoAlerta::NIVEL_CRITICA,
            'TRASPASO_PENDIENTE' => TipoAlerta::NIVEL_ADVERTENCIA,
            'TRASPASO_RECIBIDO' => TipoAlerta::NIVEL_INFO,
            'TRASPASO_RECHAZADO' => TipoAlerta::NIVEL_ADVERTENCIA,
            'VENTAS_RESUMEN' => TipoAlerta::NIVEL_INFO,
            'CIERRE_CAJA' => TipoAlerta::NIVEL_ADVERTENCIA,
        ];

        $modulos = [
            'STOCK_BAJO' => 'Inventario',
            'CADUCIDAD_PROXIMA' => 'Lotes y caducidades',
            'PRODUCTO_CADUCADO' => 'Lotes y caducidades',
            'TRASPASO_PENDIENTE' => 'Traspasos',
            'TRASPASO_RECIBIDO' => 'Traspasos',
            'TRASPASO_RECHAZADO' => 'Traspasos',
            'VENTAS_RESUMEN' => 'Alertas',
            'CIERRE_CAJA' => 'Caja',
        ];

        $modulo = Modulo::firstOrCreate(['nombre_modulo' => $modulos[$nombre] ?? 'Alertas']);

        return TipoAlerta::create([
            'nombre' => $nombre,
            'id_modulo' => $modulo->id,
            'nivel' => $niveles[$nombre] ?? TipoAlerta::NIVEL_INFO,
            'activo' => true,
        ]);
    }

    /**
     * @return array{total_ventas: int, monto_total: float, ticket_promedio: float, ultima_venta: Venta|null}
     */
    private static function resumenVentasHoy(int $sucursalId): array
    {
        $ventasHoy = Venta::query()
            ->where('id_sucursal', $sucursalId)
            ->whereDate('creado_en', Carbon::today())
            ->orderByDesc('creado_en')
            ->get();

        $total = (int) $ventasHoy->count();
        $monto = (float) $ventasHoy->sum('total');

        return [
            'total_ventas' => $total,
            'monto_total' => round($monto, 2),
            'ticket_promedio' => $total > 0 ? round($monto / $total, 2) : 0.0,
            'ultima_venta' => $ventasHoy->first(),
        ];
    }
}
