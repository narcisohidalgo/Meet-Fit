@include('includes.header', ['tituloPagina' => 'Administración'])

<main id="contenido" tabindex="-1" class="container page-shell">
    <h1 class="page-title mb-3">Administración</h1>
    <nav class="nav nav-pills flex-wrap gap-2 mb-4" aria-label="Secciones de administración">
        @foreach (['actividades' => 'Actividades', 'usuarios' => 'Cuentas', 'historial' => 'Historial de moderación'] as $seccion => $titulo)
            <a @class(['nav-link', 'active' => request()->routeIs('admin.'.$seccion)])
                href="{{ route('admin.'.$seccion) }}"
                @if (request()->routeIs('admin.'.$seccion)) aria-current="page" @endif>{{ $titulo }}</a>
        @endforeach
    </nav>

    @if (session()->has('success'))
        <p class="alert alert-success" role="status">{{ session('success') }}</p>
    @endif
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    @yield('contenido')
</main>

@include('includes.footer')
