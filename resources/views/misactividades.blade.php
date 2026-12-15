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
    <h1><strong>Mis Actividades</strong></h1>
    <a class="btn btn-secondary btn-md" href="{{ route('actividades.crear') }}">Crear Nueva Actividad</a>
</div>
@if (session()->has('success'))
    <div id="alerta" class="alert alert-success">
        {{ session('success') }}
    </div>
@endif


<table class="styled-table">
    <thead>
        <tr>
            <th>Hora</th>
            <th>Dia</th>
            <th>Actividad</th>
            <th>Lugar</th>
            <th>Participantes</th>
            <th>Acciones</th>
        </tr>
    </thead>

    @isset($misactividades)

        @foreach ($misactividades as $actividad)
        <tr>
            <td>{{ $actividad->hora }}</td>
            <td>{{ $actividad->dia }}</td>
            <td>
                {{ $actividad->actividad->nombre }}
                @if ($actividad->oculta)
                    <span class="d-block text-body-secondary">Oculta del catálogo</span>
                @endif
            </td>
            <td>{{ $actividad->lugar->nombre }}</td>
            <td>{{ $actividad->confirmados_count }}{{ $actividad->aforo !== null ? ' / '.$actividad->aforo : ' confirmadas' }} · {{ $actividad->en_espera_count }} en espera</td>
            <td>
                <div class="d-flex flex-wrap gap-2">
                    <a class="btn btn-primary btn-md" href="{{ route('actividades.participantes', $actividad) }}">Gestionar participantes</a>
                    <a class="btn btn-outline-primary btn-md" href="{{ route('actividades.editar', $actividad) }}">Editar</a>
                    <form method="POST" action="{{ route('eliminar', ['id' => $actividad->id]) }}">
                        @csrf
                        @method('DELETE')
                        <button class="btn btn-secondary btn-md" type="submit">Eliminar</button>
                    </form>
                </div>
            </td>

            </tr>
        @endforeach
    @endisset
</table>

@include('includes.footer')
