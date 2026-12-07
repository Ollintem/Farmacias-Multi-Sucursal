<x-layouts::app :title="__('Usuarios')">
    <div class="module-page pos-page noti-page relative isolate !overflow-hidden scrollbar-hide">
        {{-- Fondo agua POS — idéntico a Punto de venta (livewire/punto-de-venta) --}}
        <div class="pos-water" aria-hidden="true">
            <div class="pos-water-gradient"></div>
            <div class="pos-water-highlight"></div>
            <div class="pos-water-layer pos-water-layer--back">
                <div class="pos-wave-track pos-wave-track--slow">
                    <svg viewBox="0 0 1200 120" preserveAspectRatio="none" aria-hidden="true"><path d="M0,60 C150,85 350,35 600,60 C850,85 1050,35 1200,60 L1200,120 L0,120 Z" fill="rgba(6,182,212,0.20)"/></svg>
                    <svg viewBox="0 0 1200 120" preserveAspectRatio="none" aria-hidden="true"><path d="M0,60 C150,85 350,35 600,60 C850,85 1050,35 1200,60 L1200,120 L0,120 Z" fill="rgba(6,182,212,0.20)"/></svg>
                </div>
            </div>
            <div class="pos-water-layer pos-water-layer--mid">
                <div class="pos-wave-track pos-wave-track--mid">
                    <svg viewBox="0 0 1200 120" preserveAspectRatio="none" aria-hidden="true"><path d="M0,55 C180,90 380,30 600,58 C820,86 1000,28 1200,55 L1200,120 L0,120 Z" fill="rgba(14,147,132,0.18)"/></svg>
                    <svg viewBox="0 0 1200 120" preserveAspectRatio="none" aria-hidden="true"><path d="M0,55 C180,90 380,30 600,58 C820,86 1000,28 1200,55 L1200,120 L0,120 Z" fill="rgba(14,147,132,0.18)"/></svg>
                </div>
            </div>
            <div class="pos-water-layer">
                <div class="pos-wave-track pos-wave-track--fast">
                    <svg viewBox="0 0 1200 120" preserveAspectRatio="none" aria-hidden="true"><path d="M0,65 C160,95 340,25 600,65 C860,105 1020,20 1200,65 L1200,120 L0,120 Z" fill="rgba(34,211,238,0.24)"/></svg>
                    <svg viewBox="0 0 1200 120" preserveAspectRatio="none" aria-hidden="true"><path d="M0,65 C160,95 340,25 600,65 C860,105 1020,20 1200,65 L1200,120 L0,120 Z" fill="rgba(34,211,238,0.24)"/></svg>
                </div>
            </div>
        </div>
        <div class="module-page-inner noti-full noti-formal relative z-10">
            @if(session('success'))
                <div
                    x-data="{ show: true }"
                    x-init="setTimeout(() => show = false, 2000)"
                    x-show="show"
                    x-transition:leave="transition ease-in duration-300"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="rounded-xl border border-emerald-500/25 bg-emerald-500/10 px-4 py-3 text-sm text-emerald-600 dark:text-emerald-400"
                >
                    {{ session('success') }}
                </div>
            @endif

            @if(session('error'))
                <div
                    x-data="{ show: true }"
                    x-init="setTimeout(() => show = false, 2000)"
                    x-show="show"
                    x-transition:leave="transition ease-in duration-300"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="rounded-xl border border-red-500/25 bg-red-500/10 px-4 py-3 text-sm text-red-600 dark:text-red-400"
                >
                    {{ session('error') }}
                </div>
            @endif

            <div x-data="{
                rolSeleccionado: null,
                total: {{ $totalUsuarios }},
                modalRol: false,
                modalEditarRol: false,
                editarRolId: null,
                editarRolNombre: '',
                editarRolDescripcion: '',
                filtrar(id) {
                    this.rolSeleccionado = this.rolSeleccionado === id ? null : id;
                },
                abrirEditarRol(id, nombre, descripcion) {
                    this.editarRolId = id;
                    this.editarRolNombre = nombre;
                    this.editarRolDescripcion = descripcion;
                    this.modalEditarRol = true;
                }
            }" @open-modal-rol.window="modalRol = true" @keydown.escape.window="modalRol = false; modalEditarRol = false">

                {{-- Modal Nuevo Rol --}}
                <div
                    x-show="modalRol"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="fixed inset-0 z-50 flex items-center justify-center p-4"
                    style="display:none;"
                >
                    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" x-on:click="modalRol = false"></div>

                    <div
                        class="relative w-full max-w-lg max-h-[90dvh] overflow-y-auto overscroll-contain rounded-2xl border border-slate-200/80 bg-white/90 p-4 shadow-2xl backdrop-blur-sm dark:border-slate-700/60 dark:bg-slate-800/95 sm:p-6"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 scale-95"
                        x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 scale-100"
                        x-transition:leave-end="opacity-0 scale-95"
                        x-on:click.stop
                    >
                        <div class="mb-5 flex items-center justify-between">
                            <h2 class="text-lg font-bold">Nuevo rol</h2>
                            <button type="button" x-on:click="modalRol = false" class="opacity-50 hover:opacity-100 transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <form action="{{ route('roles.store') }}" method="POST">
                            @csrf

                            <div class="space-y-4">
                                <div>
                                    <label class="mb-2 block text-sm font-medium">Nombre del rol</label>
                                    <input
                                        name="tipo_rol"
                                        value="{{ old('tipo_rol') }}"
                                        class="theme-input"
                                        maxlength="50"
                                        required
                                    >
                                    @error('tipo_rol')
                                        <span class="mt-1 block text-xs text-red-500">{{ $message }}</span>
                                    @enderror
                                </div>

                                <div>
                                    <label class="mb-2 block text-sm font-medium">Descripcion <span class="opacity-50 font-normal">(opcional)</span></label>
                                    <input
                                        name="descripcion"
                                        value="{{ old('descripcion') }}"
                                        class="theme-input"
                                        maxlength="255"
                                    >
                                    @error('descripcion')
                                        <span class="mt-1 block text-xs text-red-500">{{ $message }}</span>
                                    @enderror
                                </div>
                            </div>

                            <div class="mt-6 flex justify-end gap-3">
                                <button type="button" x-on:click="modalRol = false" class="theme-button theme-button-secondary">Cancelar</button>
                                <button type="submit" class="theme-button theme-button-primary">Guardar rol</button>
                            </div>
                        </form>
                    </div>
                </div>

                {{-- Modal Editar Rol --}}
                <div
                    x-show="modalEditarRol"
                    x-transition:enter="transition ease-out duration-200"
                    x-transition:enter-start="opacity-0"
                    x-transition:enter-end="opacity-100"
                    x-transition:leave="transition ease-in duration-150"
                    x-transition:leave-start="opacity-100"
                    x-transition:leave-end="opacity-0"
                    class="fixed inset-0 z-50 flex items-center justify-center p-4"
                    style="display:none;"
                >
                    <div class="fixed inset-0 bg-black/50 backdrop-blur-sm" x-on:click="modalEditarRol = false"></div>

                    <div
                        class="relative w-full max-w-lg max-h-[90dvh] overflow-y-auto overscroll-contain rounded-2xl border border-slate-200/80 bg-white/90 p-4 shadow-2xl backdrop-blur-sm dark:border-slate-700/60 dark:bg-slate-800/95 sm:p-6"
                        x-transition:enter="transition ease-out duration-200"
                        x-transition:enter-start="opacity-0 scale-95"
                        x-transition:enter-end="opacity-100 scale-100"
                        x-transition:leave="transition ease-in duration-150"
                        x-transition:leave-start="opacity-100 scale-100"
                        x-transition:leave-end="opacity-0 scale-95"
                        x-on:click.stop
                    >
                        <div class="mb-5 flex items-center justify-between">
                            <h2 class="text-lg font-bold">Editar rol</h2>
                            <button type="button" x-on:click="modalEditarRol = false" class="opacity-50 hover:opacity-100 transition">
                                <svg class="w-5 h-5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M6 18L18 6M6 6l12 12"/></svg>
                            </button>
                        </div>

                        <form :action="'{{ url('/roles') }}/' + editarRolId" method="POST">
                            @csrf
                            @method('PUT')

                            <div class="space-y-4">
                                <div>
                                    <label class="mb-2 block text-sm font-medium">Nombre del rol</label>
                                    <input
                                        name="tipo_rol"
                                        x-model="editarRolNombre"
                                        class="theme-input"
                                        maxlength="50"
                                        required
                                    >
                                </div>

                                <div>
                                    <label class="mb-2 block text-sm font-medium">Descripcion <span class="opacity-50 font-normal">(opcional)</span></label>
                                    <input
                                        name="descripcion"
                                        x-model="editarRolDescripcion"
                                        class="theme-input"
                                        maxlength="255"
                                    >
                                </div>
                            </div>

                            <div class="mt-6 flex items-center justify-end gap-3">
                                <a
                                    :href="'{{ route('roles.permisos') }}?rol=' + editarRolId"
                                    class="theme-button theme-button-secondary mr-auto"
                                >
                                    Editar permisos
                                </a>
                                <button type="button" x-on:click="modalEditarRol = false" class="theme-button theme-button-secondary">Cancelar</button>
                                <button type="submit" class="theme-button theme-button-primary">Guardar cambios</button>
                            </div>
                        </form>
                    </div>
                </div>

                <div class="roles-cards-scroll">
                    <div
                        @click="filtrar(null)"
                        role="button"
                        tabindex="0"
                        @keydown.enter="filtrar(null)"
                        class="role-card pos-card-animate"
                        :class="rolSeleccionado === null ? 'active' : ''"
                        style="animation-delay: 0ms"
                    >
                        <div class="flex items-center gap-2 mb-2">
                            <span class="role-card-icon">
                                <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17 20h5v-2a3 3 0 00-5.356-1.857M17 20H7m10 0v-2c0-.656-.126-1.283-.356-1.857M7 20H2v-2a3 3 0 015.356-1.857M7 20v-2c0-.656.126-1.283.356-1.857m0 0a5.002 5.002 0 019.288 0M15 7a3 3 0 11-6 0 3 3 0 016 0z"/></svg>
                            </span>
                            <span class="role-card-title">Todos</span>
                        </div>
                        <div class="role-card-count" x-text="total"></div>
                        <div class="role-card-sub">usuarios</div>
                    </div>

                    @foreach($roles as $rol)
                        <div
                            @click="filtrar({{ $rol->id }})"
                            role="button"
                            tabindex="0"
                            @keydown.enter="filtrar({{ $rol->id }})"
                            class="role-card pos-card-animate"
                            :class="rolSeleccionado === {{ $rol->id }} ? 'active' : ''"
                            style="animation-delay: {{ ($loop->index + 1) * 45 }}ms"
                        >
                            <div class="flex items-center gap-2 mb-2">
                                <span class="role-card-icon role-card-icon-teal">
                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                                </span>
                                <span class="role-card-title">{{ $rol->tipo_rol }}</span>
                            </div>
                            <div class="role-card-count">{{ $rol->usuarios_count }}</div>
                            <div class="role-card-sub">usuarios</div>

                            @if($rol->tipo_rol !== 'SuperAdmin')
                            <div class="role-card-actions">
                                <button
                                    type="button"
                                    title="Editar rol"
                                    x-on:click.stop="abrirEditarRol({{ $rol->id }}, '{{ $rol->tipo_rol }}', '{{ $rol->descripcion ?? '' }}')"
                                >
                                    <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                </button>
                                <form
                                    action="{{ route('roles.destroy', $rol) }}"
                                    method="POST"
                                    onsubmit="return confirm('¿Eliminar el rol {{ $rol->tipo_rol }}? Se perderan los usuarios asignados.');"
                                    style="margin:0; padding:0;"
                                    x-on:click.stop
                                >
                                    @csrf
                                    @method('DELETE')
                                    <button
                                        type="submit"
                                        title="Eliminar rol"
                                    >
                                        <svg class="w-3.5 h-3.5" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                    </button>
                                </form>
                            </div>
                            @endif
                        </div>
                    @endforeach
                </div>

                <section class="module-card noti-listado pos-glass-highlight !bg-white/70 backdrop-blur-xl supports-[backdrop-filter]:!bg-white/60 !border-white/50 shadow-xl shadow-teal-900/5 dark:!bg-slate-800/60 dark:!border-white/10 flex flex-col flex-1 overflow-hidden min-h-[520px] lg:min-h-[640px]" aria-label="Listado de usuarios">
                    <header class="noti-listado-cabecera noti-listado-cabecera-empresa">
                        <div>
                            <h2>Listado de usuarios</h2>
                            <p class="theme-subtle text-sm">{{ $totalUsuarios }} usuario(s) · filtre por rol con las tarjetas</p>
                        </div>
                    </header>
                    <div>
                    <div class="module-table !rounded-none !border-0 !shadow-none">
                    <div class="overflow-x-auto">
                        <table class="users-table">
                            <thead>
                                <tr>
                                    <th>Nombre</th>
                                    <th>Email</th>
                                    <th>Rol</th>
                                    <th>Sucursal</th>
                                    <th>Estado</th>
                                    <th class="text-center">Permisos</th>
                                    <th class="text-right">Acciones</th>
                                </tr>
                            </thead>
                            <tbody>
                                @forelse($usuarios as $usuario)
                                    <tr
                                        x-show="rolSeleccionado === null || rolSeleccionado === {{ $usuario->id_rol ?? 'null' }}"
                                        class="pos-card-animate"
                                        style="animation-delay: {{ $loop->index * 35 }}ms"
                                    >
                                        <td>
                                            <div class="font-medium text-slate-800 dark:text-white">{{ $usuario->nombre }} {{ $usuario->apellido }}</div>
                                        </td>
                                        <td class="text-slate-500 dark:text-slate-400">{{ $usuario->email }}</td>
                                        <td>
                                            <span class="inline-flex items-center rounded-full bg-[#0c9f9c]/10 px-2.5 py-0.5 text-xs font-semibold text-[#0c9f9c]">{{ $usuario->rol?->tipo_rol ?? 'Sin rol' }}</span>
                                        </td>
                                        <td class="text-slate-500 dark:text-slate-400">{{ $usuario->sucursal?->nombre_sucursal ?? 'Sin sucursal' }}</td>
                                        <td>
                                            @if($usuario->es_activo)
                                                <span class="inline-flex rounded-full bg-emerald-500/15 px-2.5 py-1 text-xs font-semibold text-emerald-600 dark:text-emerald-400">Activo</span>
                                            @else
                                                <span class="inline-flex rounded-full bg-red-500/15 px-2.5 py-1 text-xs font-semibold text-red-600 dark:text-red-400">Inactivo</span>
                                            @endif
                                        </td>
                                        <td class="text-center">
                                            @php
                                                $pct = $permisosPorcentaje[$usuario->id] ?? 0;
                                                $activos = $permisosActivosCount[$usuario->id] ?? 0;
                                                $total = $permisosTotales ?? 48;
                                                $colorBar = $pct >= 80 ? 'bg-emerald-500' : ($pct >= 50 ? 'bg-[#0e9384]' : ($pct >= 25 ? 'bg-amber-500' : 'bg-red-500'));
                                                $colorText = $pct >= 80 ? 'text-emerald-700 dark:text-emerald-300' : ($pct >= 50 ? 'text-[#0c7569] dark:text-emerald-300' : ($pct >= 25 ? 'text-amber-700 dark:text-amber-300' : 'text-red-600 dark:text-red-300'));
                                            @endphp
                                            @if($usuario->esSuperAdmin())
                                                <span class="inline-flex cursor-not-allowed flex-col items-center gap-1 rounded-xl border border-slate-200 bg-slate-50 px-3 py-2 opacity-60 dark:border-slate-700 dark:bg-slate-800/60" title="El SuperAdmin tiene todos los permisos">
                                                    <span class="text-xs font-black {{ $colorText }}">{{ $pct }}%</span>
                                                    <span class="h-1.5 w-20 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                                                        <span class="block h-full rounded-full {{ $colorBar }}" style="width: {{ $pct }}%"></span>
                                                    </span>
                                                    <span class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">{{ $activos }}/{{ $total }}</span>
                                                </span>
                                            @else
                                            <a href="{{ route('usuarios.permisos', $usuario) }}" class="group inline-flex flex-col items-center gap-1 rounded-xl border border-slate-200 bg-white px-3 py-2 shadow-sm transition hover:border-[#0e9384]/30 hover:bg-teal-50/60 dark:border-slate-700 dark:bg-slate-800 dark:hover:bg-slate-700/60" title="Ver permisos de {{ $usuario->nombre }} — {{ $activos }}/{{ $total }} ({{ $pct }}%)">
                                                <span class="text-xs font-black {{ $colorText }}">{{ $pct }}%</span>
                                                <span class="h-1.5 w-20 overflow-hidden rounded-full bg-slate-200 dark:bg-slate-700">
                                                    <span class="block h-full rounded-full {{ $colorBar }} transition-all" style="width: {{ $pct }}%"></span>
                                                </span>
                                                <span class="text-[10px] font-semibold text-slate-500 dark:text-slate-400">{{ $activos }}/{{ $total }}</span>
                                            </a>
                                            @endif
                                        </td>
                                        <td class="text-right">
                                            <div class="flex items-center justify-end gap-3">
                                                <a href="{{ route('usuarios.edit', $usuario) }}" class="text-[#0c9f9c] hover:text-[#0a8582] transition" title="Editar">
                                                    <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M11 5H6a2 2 0 00-2 2v11a2 2 0 002 2h11a2 2 0 002-2v-5m-1.414-9.414a2 2 0 112.828 2.828L11.828 15H9v-2.828l8.586-8.586z"/></svg>
                                                </a>
                                                @if($usuario->id === auth()->id() || $usuario->esSuperAdmin())
                                                    <span class="text-slate-300 dark:text-slate-600 text-xs">Protegido</span>
                                                @else
                                                <form action="{{ route('usuarios.delete', $usuario) }}" method="POST" onsubmit="return confirm('¿Estás seguro de que deseas eliminar este usuario?');" style="margin:0; padding:0;">
                                                    @csrf
                                                    @method('DELETE')
                                                    <button type="submit" class="text-red-400 hover:text-red-600 transition" title="Eliminar" style="background:none; border:none; cursor:pointer; padding:0;">
                                                        <svg class="w-4 h-4" fill="none" stroke="currentColor" viewBox="0 0 24 24"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M19 7l-.867 12.142A2 2 0 0116.138 21H7.862a2 2 0 01-1.995-1.858L5 7m5 4v6m4-6v6m1-10V4a1 1 0 00-1-1h-4a1 1 0 00-1 1v3M4 7h16"/></svg>
                                                    </button>
                                                </form>
                                                @endif
                                            </div>
                                        </td>
                                    </tr>
                                @empty
                                    <tr>
                                        <td colspan="7" class="text-center py-10 text-slate-500 dark:text-slate-400">No hay usuarios registrados aún.</td>
                                    </tr>
                                @endforelse
                            </tbody>
                        </table>
                    </div>
                    </div>
                    </div>
                </section>
            </div>
        </div>
    </div>
</x-layouts::app>