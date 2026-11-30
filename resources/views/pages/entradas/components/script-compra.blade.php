<script>
    function compraLotes() {
        const presentaciones = {!! json_encode($presentacionPorProducto, JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
        const mapaDetalles = {!! json_encode($productos->mapWithKeys(fn ($producto) => [$producto->id => $producto->nombre_producto . ' · ' . $producto->codigo_barras]), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};
        const filasIniciales = {!! json_encode(collect(old('lotes', []))->filter(fn ($item) => (string) ($item['id_producto'] ?? '') !== '')->map(fn ($item) => ['key' => uniqid(), 'producto' => (string) ($item['id_producto'] ?? ''), 'cantidad' => (int) ($item['cantidad'] ?? 1), 'fecha_entrada' => (string) ($item['fecha_entrada'] ?? now()->toDateString()), 'fecha_caducidad' => (string) ($item['fecha_caducidad'] ?? '')])->values(), JSON_HEX_TAG | JSON_HEX_APOS | JSON_HEX_AMP | JSON_HEX_QUOT) !!};

        return {
            rows: filasIniciales,
            modalAbierto: false,
            presentacion(producto) {
                const info = presentaciones[producto] ?? null;

                return info ? `${info.nombre} · ${info.unidades} unidad(es)` : '';
            },
            etiquetaDe(productoId) {
                return mapaDetalles[String(productoId)] ?? '';
            },
            yaAgregado(productoId) {
                return this.rows.some((row) => String(row.producto) === String(productoId));
            },
            abrirModal() {
                this.modalAbierto = true;
            },
            cerrarModal() {
                this.modalAbierto = false;
            },
            agregarLote(productoId) {
                if (this.yaAgregado(productoId)) {
                    return;
                }

                this.rows.push({ key: `${Date.now()}-${this.rows.length}`, producto: String(productoId), cantidad: 1, fecha_entrada: '{{ now()->toDateString() }}', fecha_caducidad: '' });
            },
            eliminar(index) {
                this.rows.splice(index, 1);
            },
            totalUnidades() {
                const total = this.rows.reduce((sum, row) => sum + (Number(row.cantidad) || 0), 0);

                return this.rows.length === 0 ? '' : `${total} ${total === 1 ? 'unidad' : 'unidades'} en total.`;
            },
        };
    }

    function compraForm() {
        return {
            errorProveedor: '',
            init() {
                window.addEventListener('option-pick-changed', (event) => {
                    if (event.detail?.name === 'id_proveedor') {
                        this.errorProveedor = '';
                    }
                });
            },
            alEnviar(event) {
                const input = this.$el.querySelector('input[name="id_proveedor"]');
                const valor = input?.value ?? '';

                this.errorProveedor = valor === '' ? 'Faltan campos por llenar: selecciona el proveedor.' : '';

                if (this.errorProveedor !== '') {
                    event.preventDefault();
                }
            },
        };
    }

    if (window.Alpine) {
        window.Alpine.data('compraLotes', compraLotes);
        window.Alpine.data('compraForm', compraForm);
    }

    document.addEventListener('alpine:init', () => {
        window.Alpine.data('compraLotes', compraLotes);
        window.Alpine.data('compraForm', compraForm);
    });
</script>
