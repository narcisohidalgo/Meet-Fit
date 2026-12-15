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

<form class="formulario" action="{{ route('filtro') }}" method="POST">
    @csrf

    <div class="mb-3">
    <label for="dia" class="form-label">Día:</label>
    <input type="date" name="dia" id="dia" class="form-control">
</div>


<div class="mb-3">
    <label for="actividad_nombre" class="form-label">Nombre de la Actividad:</label>
    <select name="actividad_nombre" id="actividad_nombre" class="form-select">
        <option value="">Selecciona una actividad</option>
        @foreach ($actividades as $actividad)
            <option value="{{ $actividad->id }}">{{ $actividad->nombre }}</option>
        @endforeach
    </select>
</div>


<div class="mb-3">
    <label for="provincia_nombre" class="form-label">Provincia</label>
    <select name="provincia_nombre" id="provincia_nombre" class="form-select">
        <option value="">Selecciona una provincia</option>
        @foreach ($provincias as $provincia)
            <option value="{{ $provincia->nombre }}">{{ $provincia->nombre }}</option>
        @endforeach
    </select>
</div>

<div class="form-btn mt-3 ">
    <button class="btn btn-primary" type="submit">Filtrar</button>
</div>


</form>


@include('includes.mapa_actividades')

<div class="table-responsive">
<table class="styled-table">
    <thead>
        <tr>
            <th>Hora</th>
            <th>Dia</th>
            <th>Actividad</th>
            <th>Provincia</th>
            <th>Lugar</th>      
            <th>Plazas</th>
            <th>Participantes</th>
            <th>Inscripción</th>
        </tr>
    </thead>

    @isset($todasactividades)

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
                <td><a class="btn btn-secondary btn-md" href="register">Unirse</a></td>
            @endif


            </tr>
        @endforeach
    @endisset
</table>
</div>

@auth
    @include('includes.modal_participantes')
@endauth

@include('includes.footer')
