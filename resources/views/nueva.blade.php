@include('includes.header', ['tituloPagina' => 'Deportes'])

<main id="contenido" tabindex="-1" class="container page-shell">
    <div class="page-heading">
        <h1 class="page-title">Deportes</h1>
        <p>Elige un deporte para consultar las actividades programadas.</p>
    </div>

    <ul class="list-group mb-4">
        @forelse ($actividades as $actividad)
            <li class="list-group-item d-flex flex-wrap align-items-center justify-content-between gap-2 py-3">
                <a href="{{ route('actividades.catalogo', ['actividad_nombre' => $actividad->id]) }}">{{ $actividad->nombre }}</a>
                <span>{{ $actividad->tipo }}</span>
            </li>
        @empty
            <li class="list-group-item">Todavía no hay deportes en el catálogo.</li>
        @endforelse
    </ul>
    @auth
        <a class="btn btn-primary" href="{{ route('actividades.crear') }}">Crear actividad</a>
    @endauth
</main>

@include('includes.footer')
