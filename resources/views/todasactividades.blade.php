@include('includes.header', ['tituloPagina' => 'Explorar actividades'])

<main id="contenido" tabindex="-1" class="container page-shell">
    <div class="page-heading">
        <h1 class="page-title">Explorar actividades</h1>
        <p>Busca un encuentro por deporte, fecha o lugar.</p>
    </div>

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

    <form class="panel catalogue-filters" action="{{ route('actividades.catalogo') }}" method="GET" aria-label="Filtros de actividades">
        <div class="row g-3">
            <div class="col-lg-6">
                <label for="q" class="form-label">Deporte, lugar, municipio o provincia</label>
                <input type="search" name="q" id="q" class="form-control" maxlength="100" value="{{ $filtros['q'] ?? '' }}">
            </div>
            <div class="col-sm-6 col-lg-3">
                <label for="actividad_nombre" class="form-label">Deporte</label>
                <select name="actividad_nombre" id="actividad_nombre" class="form-select">
                    <option value="">Todos los deportes</option>
                    @foreach ($actividades as $deporte)
                        <option value="{{ $deporte->id }}" @selected(($filtros['actividad_nombre'] ?? null) === $deporte->id)>{{ $deporte->nombre }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-lg-3">
                <label for="provincia_nombre" class="form-label">Provincia</label>
                <select name="provincia_nombre" id="provincia_nombre" class="form-select">
                    <option value="">Todas las provincias</option>
                    @foreach ($provincias as $provincia)
                        <option value="{{ $provincia }}" @selected(($filtros['provincia_nombre'] ?? null) === $provincia)>{{ $provincia }}</option>
                    @endforeach
                </select>
            </div>
        </div>

        <fieldset class="catalogue-date my-3">
            <legend>Fecha</legend>
            <div class="row g-2">
                <div class="col-sm-4">
                    <label for="dia" class="form-label">Día exacto</label>
                    <input type="date" name="dia" id="dia" class="form-control" value="{{ $filtros['dia'] ?? '' }}">
                </div>
                <div class="col-sm-4">
                    <label for="desde" class="form-label">Desde</label>
                    <input type="date" name="desde" id="desde" class="form-control" value="{{ $filtros['desde'] ?? '' }}">
                </div>
                <div class="col-sm-4">
                    <label for="hasta" class="form-label">Hasta</label>
                    <input type="date" name="hasta" id="hasta" class="form-control" value="{{ $filtros['hasta'] ?? '' }}">
                </div>
            </div>
        </fieldset>

        <div class="d-flex flex-wrap justify-content-between align-items-center gap-3">
            <div class="form-check">
                <input type="checkbox" name="con_plazas" id="con_plazas" class="form-check-input" value="1" @checked(isset($filtros['con_plazas']))>
                <label for="con_plazas" class="form-check-label">Solo actividades con plazas libres</label>
            </div>
            <div class="d-flex flex-wrap gap-2">
                @if ($filtros !== [])
                    <a class="btn btn-outline-secondary" href="{{ route('actividades.catalogo') }}">Limpiar filtros</a>
                @endif
                <button class="btn btn-primary" type="submit">Buscar actividades</button>
            </div>
        </div>
    </form>

    <section aria-labelledby="resultados-titulo">
        <h2 id="resultados-titulo" class="h4 mb-3">Resultados</h2>

        @if ($todasactividades->isEmpty())
            <div class="empty-state">
                <p class="mb-2">No hay actividades que coincidan en esta página.</p>
                @if ($filtros !== [])
                    <a href="{{ route('actividades.catalogo') }}">Ver todas las actividades</a>
                @endif
            </div>
        @else
            <ul class="activity-grid" role="list">
                @foreach ($todasactividades as $actividad)
                    @php($completa = $actividad->aforo !== null && $actividad->confirmados_count >= $actividad->aforo)
                    <li>
                        <article class="card panel activity-card">
                            <p class="mb-0 text-body-secondary">{{ \App\Support\FechaActividad::horario($actividad->dia, $actividad->hora) }}</p>
                            <h3 class="h5">{{ $actividad->actividad->nombre }}</h3>
                            <dl class="activity-meta">
                                <div><dt>Lugar</dt><dd>{{ $actividad->lugar->nombre }}</dd></div>
                                <div><dt>Provincia</dt><dd>{{ $actividad->lugar->municipio->provincia->nombre }}</dd></div>
                                <div><dt>Plazas</dt><dd>{{ $actividad->aforo === null ? 'Sin límite' : max(0, $actividad->aforo - $actividad->confirmados_count).' de '.$actividad->aforo }}</dd></div>
                            </dl>

                            <div class="activity-actions">
                                @auth
                                    @if ($actividad->unido)
                                        <span class="activity-state">Inscripción confirmada</span>
                                    @elseif ($actividad->en_espera)
                                        <a class="activity-state waiting" href="{{ route('usuario.actividades') }}">En lista de espera</a>
                                    @else
                                        <form method="POST" action="{{ route('unirse', ['id' => $actividad->id]) }}">
                                            @csrf
                                            <button class="btn btn-primary" type="submit">{{ $completa ? 'Entrar en lista de espera' : 'Unirse' }}</button>
                                        </form>
                                    @endif

                                    @if ($actividad->unido || Auth::id() == $actividad->id_users)
                                        <button class="btn btn-outline-primary" type="button" aria-haspopup="dialog"
                                            data-participantes-url="{{ route('participantes.json', ['id' => $actividad->id]) }}">Ver participantes</button>
                                    @endif
                                @else
                                    <a class="btn btn-primary" href="{{ route('register') }}">Unirse</a>
                                @endauth
                            </div>
                        </article>
                    </li>
                @endforeach
            </ul>
        @endif

        @if ($todasactividades->hasPages())
            <nav class="d-flex flex-wrap justify-content-center align-items-center gap-2 my-3" aria-label="Páginas de actividades">
                @if ($todasactividades->isEmpty())
                    <a class="btn btn-outline-primary" href="{{ $todasactividades->url(1) }}">Volver a la primera página</a>
                @elseif (! $todasactividades->onFirstPage())
                    <a class="btn btn-outline-primary" rel="prev" href="{{ $todasactividades->previousPageUrl() }}">Anterior</a>
                @endif
                <span>Página {{ $todasactividades->currentPage() }}</span>
                @if ($todasactividades->hasMorePages())
                    <a class="btn btn-outline-primary" rel="next" href="{{ $todasactividades->nextPageUrl() }}">Siguiente</a>
                @endif
            </nav>
        @endif
    </section>

    @unless ($todasactividades->isEmpty())
        @include('includes.mapa_actividades')
    @endunless
    @auth
        @include('includes.modal_participantes')
    @endauth
</main>

@include('includes.footer')
