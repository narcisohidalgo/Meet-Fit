@include('includes.header')

<script>
    // Obtener la alerta
    document.addEventListener('DOMContentLoaded', function() {
        var alerta = document.getElementById("alerta");

        // Configurar el temporizador para ocultar la alerta después de 2 segundos
        setTimeout(function() {
            if (alerta) alerta.style.display = "none";
        }, 2500);
    }, );
</script>
<div class="misre mt-5">
    <br><br>
    <h1><strong>Actividades Disponibles</strong></h1>
</div>
@if (session()->has('success'))
    <div id="alerta" class="alert alert-success">
        {{ session('success') }}
    </div>
@endif

<form class="formulario" action="{{ route('actividades.catalogo') }}" method="GET">
    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <div class="mb-3">
        <label for="q" class="form-label">Buscar por deporte, lugar, municipio o provincia</label>
        <input type="search" name="q" id="q" class="form-control" maxlength="100" value="{{ $filtros['q'] ?? '' }}">
    </div>

    <div class="row g-3 mb-3">
        <div class="col-sm-6">
            <label for="actividad_nombre" class="form-label">Deporte</label>
            <select name="actividad_nombre" id="actividad_nombre" class="form-select">
                <option value="">Todos los deportes</option>
                @foreach ($actividades as $deporte)
                    <option value="{{ $deporte->id }}" @selected(($filtros['actividad_nombre'] ?? null) === $deporte->id)>{{ $deporte->nombre }}</option>
                @endforeach
            </select>
        </div>

        <div class="col-sm-6">
            <label for="provincia_nombre" class="form-label">Provincia</label>
            <select name="provincia_nombre" id="provincia_nombre" class="form-select">
                <option value="">Todas las provincias</option>
                @foreach ($provincias as $provincia)
                    <option value="{{ $provincia }}" @selected(($filtros['provincia_nombre'] ?? null) === $provincia)>{{ $provincia }}</option>
                @endforeach
            </select>
        </div>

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

    <div class="form-check mb-3">
        <input type="checkbox" name="con_plazas" id="con_plazas" class="form-check-input" value="1" @checked(isset($filtros['con_plazas']))>
        <label for="con_plazas" class="form-check-label">Solo actividades con plazas libres</label>
    </div>

    <div class="d-flex flex-wrap gap-2">
        <button class="btn btn-primary" type="submit">Buscar</button>
        <a class="btn btn-outline-secondary" href="{{ route('actividades.catalogo') }}">Limpiar filtros</a>
    </div>
</form>

@if ($todasactividades->isEmpty())
    <p class="container text-center my-4">No hay actividades que coincidan en esta página.</p>
@else
    @include('includes.mapa_actividades')

    <div class="table-responsive">
        <table class="styled-table">
            <thead>
                <tr>
                    <th scope="col">Hora</th>
                    <th scope="col">Día</th>
                    <th scope="col">Actividad</th>
                    <th scope="col">Provincia</th>
                    <th scope="col">Lugar</th>
                    <th scope="col">Plazas</th>
                    <th scope="col">Participantes</th>
                    <th scope="col">Inscripción</th>
                </tr>
            </thead>
            <tbody>
                @foreach ($todasactividades as $actividad)
                    <tr>
                        <td>{{ $actividad->hora }}</td>
                        <td>{{ $actividad->dia }}</td>
                        <td>{{ $actividad->actividad->nombre }}</td>
                        <td>{{ $actividad->lugar->municipio->provincia->nombre }}</td>
                        <td>{{ $actividad->lugar->nombre }}</td>
                        <td>{{ $actividad->aforo === null ? 'Sin límite' : max(0, $actividad->aforo - $actividad->confirmados_count).' de '.$actividad->aforo }}</td>

                        <td>
                            @if (Auth::check() && ($actividad->unido || Auth::id() == $actividad->id_users))
                                <button class="btn btn-primary" type="button" data-participantes-url="{{ route('participantes.json', ['id' => $actividad->id]) }}">Ver</button>
                            @endif
                        </td>

                        @if (Auth::check())
                            @if ($actividad->unido)
                                <td><span class="badge text-bg-success">Inscripción confirmada</span></td>
                            @elseif ($actividad->en_espera)
                                <td><a href="{{ route('usuario.actividades') }}">En lista de espera</a></td>
                            @else
                                <td>
                                    <form method="POST" action="{{ route('unirse', ['id' => $actividad->id]) }}">
                                        @csrf
                                        <button class="btn btn-secondary btn-md" type="submit">{{ $actividad->aforo !== null && $actividad->confirmados_count >= $actividad->aforo ? 'Entrar en lista de espera' : 'Unirse' }}</button>
                                    </form>
                                </td>
                            @endif
                        @else
                            <td><a class="btn btn-secondary btn-md" href="{{ route('register') }}">Unirse</a></td>
                        @endif
                    </tr>
                @endforeach
            </tbody>
        </table>
    </div>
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

@auth
    @include('includes.modal_participantes')
@endauth

@include('includes.footer')
