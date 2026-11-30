<script>
    function traspasoLotes() {
        return {
            rows: {!! json_encode(collect(old('lotes', []))->filter(fn ($item) => (string) ($item['lote'] ?? '') !== '')->map(fn ($item) => ['key' => uniqid(), 'lote' => (string) ($item['lote'] ?? ''), 'cantidad' => (int) ($item['cantidad'] ?? 1)])->values(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            mapaStock: {!! json_encode(($lotesDisponibles ?? collect())->mapWithKeys(fn ($lote) => [$lote->id => (int) ($lote->inventarios->firstWhere('id_sucursal', $origenLotesId)?->stock ?? 0)]), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            mapaDetalles: {!! json_encode(($lotesDisponibles ?? collect())->mapWithKeys(fn ($lote) => [$lote->id => $lote->folio . ' · ' . ($lote->producto?->nombre_producto ?? 'Sin producto') . ' · ' . ($lote->producto?->presentacionParaLote()?->presentacion?->presentacion ?? 'Unidad')]), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!},
            modalAbierto: false,
            init() {
                // Al cambiar la sucursal elegible se recarga el formulario
                // para que el modal de lotes consulte el inventario de la
                // sucursal origen con la elección ya aplicada. El panel del
                // selector está teleportado a <body>, así que el clic no
                // burbujea por el contenedor: se escucha el evento que
                // emite x-option-pick al elegir una opción.
                window.addEventListener('option-pick-changed', (event) => {
                    const picker = document.getElementById('picker-sucursal');

                    if (!picker || event.detail?.name !== (picker.dataset.input || '')) {
                        return;
                    }

                    this.recargarPorSucursal(event.detail.value);
                });
            },
            abrirModal() {
                this.modalAbierto = true;
            },
            cerrarModal() {
                this.modalAbierto = false;
            },
            yaAgregado(loteId) {
                return this.rows.some((row) => String(row.lote) === String(loteId));
            },
            agregarLote(loteId) {
                if (this.yaAgregado(loteId)) {
                    return;
                }

                this.rows.push({ key: `${Date.now()}-${this.rows.length}`, lote: String(loteId), cantidad: 1 });
            },
            eliminar(index) {
                this.rows.splice(index, 1);
            },
            etiquetaDe(loteId) {
                return this.mapaDetalles[String(loteId)] ?? '';
            },
            stockDe(loteId) {
                return this.mapaStock[String(loteId)] ?? 0;
            },
            totalUnidades() {
                const total = this.rows.reduce((sum, row) => sum + (Number(row.cantidad) || 0), 0);

                return this.rows.length === 0 ? '' : `${total} ${total === 1 ? 'unidad' : 'unidades'} en total.`;
            },
            recargarPorSucursal(valor) {
                const picker = document.getElementById('picker-sucursal');
                const input = picker?.dataset.input || '';
                const elegido = valor ?? ((input && picker?.querySelector('input[name="' + input + '"]')?.value) || '');
                const actual = picker?.dataset.actual || '';
                const param = picker?.dataset.param || '';

                if (param && elegido !== actual) {
                    const base = picker?.dataset.baseUrl || window.location.pathname;
                    window.location.href = elegido ? `${base}?${param}=${encodeURIComponent(elegido)}` : base;
                }
            },
        };
    }

    if (window.Alpine) {
        window.Alpine.data('traspasoLotes', traspasoLotes);
    }

    document.addEventListener('alpine:init', () => {
        window.Alpine.data('traspasoLotes', traspasoLotes);
    });
</script>
