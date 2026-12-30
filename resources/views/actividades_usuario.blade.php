@include('includes.header', ['tituloPagina' => 'Mis inscripciones'])

<main id="contenido" tabindex="-1" class="container page-shell">
    <h1 class="page-title mb-4">Mis inscripciones</h1>
    @if (session()->has('success'))
        <p class="alert alert-success" role="status">{{ session('success') }}</p>
    @endif

    @if ($actividades->isEmpty())
        <div class="empty-state">
            <p>Todavía no tienes inscripciones.</p>
            <a href="{{ route('actividades.catalogo') }}">Explorar actividades</a>
        </div>
    @else
        <ul class="activity-grid" role="list">
            @foreach ($actividades as $inscripcion)
                @php($actividad = $inscripcion->demandada)
                @php($confirmada = $inscripcion->estado === \App\Enums\EstadoInscripcion::Confirmada)
                <li>
                    <article class="card panel activity-card">
                        <p class="mb-0 text-body-secondary">{{ \App\Support\FechaActividad::horario($actividad->dia, $actividad->hora) }}</p>
                        <h2 class="h5 mt-2">{{ $actividad->actividad->nombre }}</h2>
                        <p>{{ $actividad->lugar->nombre }}</p>
                        <div class="d-flex flex-wrap gap-2 mb-3">
                            <span @class(['activity-state', 'waiting' => ! $confirmada])>{{ $confirmada ? 'Confirmada' : 'En lista de espera' }}</span>
                            @if ($actividad->oculta)
                                <span class="activity-state waiting">Actividad oculta del catálogo</span>
                            @endif
                        </div>
                        <form class="activity-actions" method="POST" action="{{ route('inscripciones.cancelar', $actividad) }}">
                            @csrf
                            @method('DELETE')
                            <button class="btn btn-outline-danger" type="submit">Cancelar inscripción</button>
                        </form>
                    </article>
                </li>
            @endforeach
        </ul>
    @endif
    @include('admin.paginacion', ['pagina' => $actividades])
</main>

@include('includes.footer')
