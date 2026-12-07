<header class="mb-6" aria-label="Acciones de usuario">
    <div>
        <div class="flex flex-wrap gap-2">
            @if($usuario->esSuperAdmin())
                <span class="theme-button theme-button-secondary cursor-not-allowed opacity-60" title="El SuperAdmin tiene todos los permisos">Permisos</span>
            @else
                <a href="{{ route('usuarios.permisos', $usuario) }}" class="theme-button theme-button-secondary">Permisos</a>
            @endif
        </div>
    </div>
</header>
