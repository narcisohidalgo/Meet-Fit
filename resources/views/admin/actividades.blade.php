@extends('admin.layout')

@section('contenido')
    <h2 class="h4">Actividades</h2>
    <form method="GET" action="{{ route('admin.actividades') }}" class="row gy-2 gx-3 align-items-end mb-4">
        <div class="col-sm-4">
            <label for="actividad-id" class="form-label">ID de actividad</label>
            <input id="actividad-id" name="id" class="form-control" type="number" min="1" value="{{ $filtros['id'] ?? '' }}">
        </div>
        <div class="col-sm-4">
            <label for="estado" class="form-label">Visibilidad</label>
            <select id="estado" name="estado" class="form-select">
                <option value="">Todas</option>
                <option value="publicadas" @selected(($filtros['estado'] ?? null) === 'publicadas')>Publicadas</option>
                <option value="ocultas" @selected(($filtros['estado'] ?? null) === 'ocultas')>Ocultas</option>
            </select>
        </div>
        <div class="col-auto">
            <button type="submit" class="btn btn-primary">Filtrar</button>
            <a class="btn btn-outline-secondary" href="{{ route('admin.actividades') }}">Limpiar</a>
        </div>
    </form>

    <div class="table-panel mb-3"><div class="table-responsive" role="region" aria-label="Tabla de actividades" tabindex="0">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th scope="col">ID</th>
                    <th scope="col">Actividad</th>
                    <th scope="col">Fecha y lugar</th>
                    <th scope="col">Organizador</th>
                    <th scope="col">Inscripciones</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Acción</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($actividades as $actividad)
                    <tr>
                        <td>{{ $actividad->id }}</td>
                        <td>{{ $actividad->actividad->nombre }}</td>
                        <td>{{ \App\Support\FechaActividad::horario($actividad->dia, $actividad->hora) }}<br>{{ $actividad->lugar->nombre }}</td>
                        <td>{{ $actividad->usuario->name }}</td>
                        <td>{{ $actividad->confirmados_count }} confirmadas · {{ $actividad->en_espera_count }} en espera</td>
                        <td>{{ $actividad->oculta ? 'Oculta' : 'Publicada' }}</td>
                        <td><a class="btn btn-outline-primary btn-sm" href="{{ route('admin.actividades.confirmar', $actividad) }}">{{ $actividad->oculta ? 'Restaurar' : 'Ocultar' }}</a></td>
                    </tr>
                @empty
                    <tr><td colspan="7">No hay actividades en esta página.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
    @include('admin.paginacion', ['pagina' => $actividades])
@endsection
