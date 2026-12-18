<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('titulo', $tituloPagina ?? 'Deporte en equipo') · Meet&amp;Fit</title>
    <link rel="icon" href="{{ asset('img/logodeporte.png') }}">
    @vite(['resources/sass/app.scss', 'resources/js/app.js'])
</head>
<body>
<a class="skip-link" href="#contenido">Saltar al contenido</a>
<header class="site-header">
    <nav class="navbar navbar-expand-lg container" aria-label="Navegación principal" data-bs-theme="dark">
        <a class="wordmark" href="{{ url('/') }}" aria-label="Meet &amp; Fit, inicio">
            <span class="brand-mark" aria-hidden="true"><span class="glyph-arrow"></span></span>
            Meet<span>&amp;</span>Fit
        </a>
        <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#menu-principal"
            aria-controls="menu-principal" aria-expanded="false" aria-label="Mostrar u ocultar el menú">
            <span class="navbar-toggler-icon"></span>
        </button>
        <div class="collapse navbar-collapse" id="menu-principal">
            <ul class="navbar-nav ms-lg-4 me-lg-auto">
                <li class="nav-item">
                    <a @class(['nav-link', 'active' => request()->routeIs('actividades.catalogo', 'filtro')])
                        href="{{ route('actividades.catalogo') }}"
                        @if (request()->routeIs('actividades.catalogo', 'filtro')) aria-current="page" @endif>Explorar actividades</a>
                </li>
                @auth
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => request()->routeIs('actividades.propias')])
                            href="{{ route('actividades.propias') }}"
                            @if (request()->routeIs('actividades.propias')) aria-current="page" @endif>Mis actividades</a>
                    </li>
                    <li class="nav-item">
                        <a @class(['nav-link', 'active' => request()->routeIs('usuario.actividades')])
                            href="{{ route('usuario.actividades') }}"
                            @if (request()->routeIs('usuario.actividades')) aria-current="page" @endif>Mis inscripciones</a>
                    </li>
                @endauth
            </ul>
            @auth
                <ul class="navbar-nav align-items-lg-center">
                    <li class="nav-item dropdown">
                        <button type="button" class="nav-link dropdown-toggle account-trigger" data-bs-toggle="dropdown"
                            aria-expanded="false">{{ auth()->user()->name }}</button>
                        <ul class="dropdown-menu dropdown-menu-end" data-bs-theme="light">
                            <li><a class="dropdown-item" href="{{ route('perfil') }}">Mi perfil</a></li>
                            @can('administrar')
                                <li><a class="dropdown-item" href="{{ route('admin.actividades') }}">Administración</a></li>
                            @endcan
                            <li>
                                <form action="{{ route('logout') }}" method="POST">
                                    @csrf
                                    <button class="dropdown-item" type="submit">Cerrar sesión</button>
                                </form>
                            </li>
                        </ul>
                    </li>
                    <li class="nav-item"><a class="btn btn-lime" href="{{ route('actividades.crear') }}">Crear actividad</a></li>
                </ul>
            @else
                <ul class="navbar-nav align-items-lg-center">
                    <li class="nav-item"><a class="nav-link" href="{{ route('login') }}" @if (request()->routeIs('login')) aria-current="page" @endif>Iniciar sesión</a></li>
                    <li class="nav-item"><a class="btn btn-lime" href="{{ route('register') }}" @if (request()->routeIs('register')) aria-current="page" @endif>Crear cuenta</a></li>
                </ul>
            @endauth
        </div>
    </nav>
</header>
