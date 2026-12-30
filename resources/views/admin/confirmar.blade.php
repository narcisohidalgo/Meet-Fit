@extends('admin.layout')

@section('contenido')
    <h2 class="h4">{{ $accion === 'ocultar' ? 'Ocultar actividad' : 'Restaurar actividad' }}</h2>
    <p><strong>{{ $actividad->actividad->nombre }}</strong> · ID {{ $actividad->id }} · {{ \App\Support\FechaActividad::horario($actividad->dia, $actividad->hora) }}</p>
    @if ($accion === 'ocultar')
        <p>La actividad saldrá del catálogo. Se conservarán las inscripciones y se pausarán las nuevas altas y promociones.</p>
    @else
        <p>La actividad volverá al catálogo y se reanudará la lista de espera según el aforo disponible.</p>
    @endif

    <form method="POST" action="{{ route('admin.actividades.moderar', $actividad) }}" class="panel col-lg-7">
        @csrf
        @method('PATCH')
        <input type="hidden" name="accion" value="{{ $accion }}">
        <div class="mb-3">
            <label for="motivo" class="form-label">Motivo</label>
            <select id="motivo" name="motivo" class="form-select" required>
                <option value="">Selecciona un motivo</option>
                @foreach ($motivos as $codigo => $motivo)
                    <option value="{{ $codigo }}" @selected(old('motivo') === $codigo)>{{ $motivo }}</option>
                @endforeach
            </select>
        </div>
        <div class="mb-3">
            <label for="current-password" class="form-label">Contraseña actual</label>
            <input type="password" id="current-password" name="current_password" autocomplete="current-password" class="form-control" required>
        </div>
        <button type="submit" @class(['btn', 'btn-warning' => $accion === 'ocultar', 'btn-primary' => $accion === 'restaurar'])>Confirmar</button>
        <a class="btn btn-outline-secondary" href="{{ route('admin.actividades') }}">Cancelar</a>
    </form>
@endsection
