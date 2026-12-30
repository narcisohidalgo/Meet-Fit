@include('includes.header', ['tituloPagina' => 'Mis actividades'])

<main id="contenido" tabindex="-1" class="container page-shell">
    <div class="d-flex flex-wrap justify-content-between align-items-start gap-3 mb-4">
        <h1 class="page-title">Mis actividades</h1>
        <a class="btn btn-primary" href="{{ route('actividades.crear') }}">Crear actividad</a>
    </div>

    @if (session()->has('success'))
        <p class="alert alert-success" role="status">{{ session('success') }}</p>
    @endif

    @if ($misactividades->isEmpty())
        <p class="empty-state">Todavía no has organizado ninguna actividad.</p>
    @else
        <ul class="activity-grid" role="list">
            @foreach ($misactividades as $actividad)
                <li>
                    <article class="card panel activity-card">
                        <p class="mb-0 text-body-secondary">{{ \App\Support\FechaActividad::horario($actividad->dia, $actividad->hora) }}</p>
                        <h2 class="h5 mt-2">{{ $actividad->actividad->nombre }}</h2>
                        <p>
                            {{ $actividad->lugar->nombre }}
                            @if ($actividad->oculta)
                                <span class="activity-state waiting d-inline-block ms-1">Oculta del catálogo</span>
                            @endif
                        </p>
                        <p>{{ $actividad->confirmados_count }}{{ $actividad->aforo !== null ? ' / '.$actividad->aforo.' confirmadas' : ' confirmadas' }} · {{ $actividad->en_espera_count }} en espera</p>

                        <div class="activity-actions">
                            <a class="btn btn-primary" href="{{ route('actividades.participantes', $actividad) }}">Gestionar participantes</a>
                            <a class="btn btn-outline-primary" href="{{ route('actividades.editar', $actividad) }}">Editar</a>
                        </div>
                        <details class="mt-3">
                            <summary>Eliminar actividad</summary>
                            <p class="mt-2 mb-2">Se eliminará la actividad y sus inscripciones.</p>
                            <form method="POST" action="{{ route('eliminar', ['id' => $actividad->id]) }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-outline-danger" type="submit">Confirmar eliminación</button>
                            </form>
                        </details>
                    </article>
                </li>
            @endforeach
        </ul>
    @endif
    @include('admin.paginacion', ['pagina' => $misactividades])
</main>

@include('includes.footer')
