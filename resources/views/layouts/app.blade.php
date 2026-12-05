<!DOCTYPE html>
<html lang="es">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>@yield('title', 'Sistema de Horarios') - UDLA</title>

    <!-- Bootstrap 5 y Bootstrap Icons -->
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <!-- Estilos propios compilados desde SCSS con BEM y mixins -->
    <link href="{{ asset('css/estilos.css') }}" rel="stylesheet">
</head>
<body class="bg-light">

<div class="d-flex">
    <!-- Barra lateral usando clases BEM -->
    <div class="udla-sidebar bg-dark text-white d-flex flex-column p-3">
        <!-- Marca del sistema -->
        <a href="{{ route('admin.dashboard') }}" class="udla-sidebar__marca">
            <i class="bi bi-mortarboard-fill fs-3 text-danger me-2"></i>
            <span class="fs-5 fw-bold">UDLA Horarios</span>
        </a>
        <hr class="text-secondary">

        <!-- Informacion del usuario conectado -->
        <div class="mb-3 small">
            <div class="text-secondary">Conectado como:</div>
            <div class="fw-bold">{{ Auth::user()->name ?? 'Usuario' }}</div>
            <span class="badge {{ Auth::user()->role === 'admin' ? 'bg-danger' : 'bg-primary' }}">
                Rol: {{ strtoupper(Auth::user()->role ?? 'Invitado') }}
            </span>
        </div>
        <hr class="text-secondary">

        <!-- Menu de navegacion segun el rol -->
        <ul class="nav nav-pills flex-column mb-auto">
            @if(Auth::check() && Auth::user()->role === 'admin')
                <li class="nav-item">
                    <a href="{{ route('admin.dashboard') }}" class="nav-link udla-sidebar__link {{ request()->routeIs('admin.dashboard') ? 'udla-sidebar__link--activo' : '' }}">
                        <i class="bi bi-speedometer2 me-2"></i> Panel Principal
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('profesores.index') }}" class="nav-link udla-sidebar__link {{ request()->routeIs('profesores.*') ? 'udla-sidebar__link--activo' : '' }}">
                        <i class="bi bi-person-video3 me-2"></i> Profesores
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('estudiantes.index') }}" class="nav-link udla-sidebar__link {{ request()->routeIs('estudiantes.*') ? 'udla-sidebar__link--activo' : '' }}">
                        <i class="bi bi-people me-2"></i> Estudiantes
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('materias.index') }}" class="nav-link udla-sidebar__link {{ request()->routeIs('materias.*') ? 'udla-sidebar__link--activo' : '' }}">
                        <i class="bi bi-book me-2"></i> Materias
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('aulas.index') }}" class="nav-link udla-sidebar__link {{ request()->routeIs('aulas.*') ? 'udla-sidebar__link--activo' : '' }}">
                        <i class="bi bi-building me-2"></i> Aulas
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('periodos.index') }}" class="nav-link udla-sidebar__link {{ request()->routeIs('periodos.*') ? 'udla-sidebar__link--activo' : '' }}">
                        <i class="bi bi-calendar3 me-2"></i> Períodos
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('franjas.index') }}" class="nav-link udla-sidebar__link {{ request()->routeIs('franjas.*') ? 'udla-sidebar__link--activo' : '' }}">
                        <i class="bi bi-clock-history me-2"></i> Franjas Horarias
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('paralelos.index') }}" class="nav-link udla-sidebar__link {{ request()->routeIs('paralelos.*') ? 'udla-sidebar__link--activo' : '' }}">
                        <i class="bi bi-diagram-3 me-2"></i> Paralelos
                    </a>
                </li>
                <li class="nav-item">
                    <a href="{{ route('horarios.index') }}" class="nav-link udla-sidebar__link {{ request()->routeIs('horarios.*') ? 'udla-sidebar__link--activo' : '' }}">
                        <i class="bi bi-calendar-check me-2"></i> Generar Horarios
                    </a>
                </li>
            @endif

            <!-- Opcion disponible para todos los usuarios -->
            <li class="nav-item mt-2">
                <a href="{{ route('mi-horario') }}" class="nav-link udla-sidebar__link {{ request()->routeIs('mi-horario') ? 'udla-sidebar__link--activo' : '' }}">
                    <i class="bi bi-clock me-2"></i> Mi Horario
                </a>
            </li>
        </ul>

        <hr class="text-secondary">

        <!-- Boton para cerrar sesion -->
        <form action="{{ route('logout') }}" method="POST">
            @csrf
            <button type="submit" class="btn btn-outline-light btn-sm w-100">
                <i class="bi bi-box-arrow-right me-1"></i> Cerrar Sesión
            </button>
        </form>
    </div>

    <!-- Zona principal donde se cargan las vistas -->
    <div class="flex-grow-1 p-4">
        @if(session('success'))
            <div class="alert alert-success alert-dismissible fade show" role="alert">
                <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('warning'))
            <div class="alert alert-warning alert-dismissible fade show" role="alert">
                <i class="bi bi-exclamation-triangle me-1"></i> {{ session('warning') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @if(session('error'))
            <div class="alert alert-danger alert-dismissible fade show" role="alert">
                <i class="bi bi-x-circle me-1"></i> {{ session('error') }}
                <button type="button" class="btn-close" data-bs-dismiss="alert"></button>
            </div>
        @endif

        @yield('content')
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
@stack('scripts')
</body>
</html>
