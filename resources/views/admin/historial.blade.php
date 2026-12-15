@extends('admin.layout')

@section('contenido')
    <h2 class="h4">Historial de moderación</h2>
    <div class="table-panel mb-3"><div class="table-responsive" role="region" aria-label="Tabla de historial" tabindex="0">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th scope="col">Fecha y hora</th>
                    <th scope="col">ID de administrador</th>
                    <th scope="col">ID de actividad</th>
                    <th scope="col">Acción</th>
                    <th scope="col">Motivo</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($historial as $evento)
                    <tr>
                        <td>{{ $evento->created_at->format('d/m/Y H:i:s') }}</td>
                        <td>{{ $evento->administrador_id }}</td>
                        <td>{{ $evento->actividad_id }}</td>
                        <td>{{ $evento->oculta ? 'Ocultación' : 'Restauración' }}</td>
                        <td>{{ $evento->motivoDescripcion() }}</td>
                    </tr>
                @empty
                    <tr><td colspan="5">No hay acciones de moderación en esta página.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div></div>
    @include('admin.paginacion', ['pagina' => $historial])
@endsection
