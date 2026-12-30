@include('includes.header', ['tituloPagina' => $actividadProgramada ? 'Editar actividad' : 'Crear actividad'])

<main id="contenido" tabindex="-1" class="container page-shell">
    <h1 class="page-title mb-4">{{ $actividadProgramada ? 'Editar actividad' : 'Crear actividad' }}</h1>

    @if ($errors->any())
        <div class="alert alert-danger" role="alert">
            <p class="mb-1">Revisa los datos de la actividad.</p>
            <ul class="mb-0">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form class="card card-body" id="form-confirmar-R" method="POST"
        action="{{ $actividadProgramada ? route('actividades.actualizar', $actividadProgramada) : route('actividades.guardar') }}">
        @csrf
        @if ($actividadProgramada)
            @method('PATCH')
        @endif

        <div class="row g-3">
            <div class="col-md-6">
                <label for="actividad" class="form-label">Actividad</label>
                <select id="actividad" name="actividad" required class="form-select">
                    <option value="">Selecciona una actividad</option>
                    @foreach ($actividades as $actividad)
                        <option value="{{ $actividad->id }}" @selected($actividad->id === $seleccion['actividad'])>{{ $actividad->nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label for="provincia" class="form-label">Provincia</label>
                <select id="provincia" name="provincia" required class="form-select" data-municipios-url="{{ url('/obtener-municipios') }}">
                    <option value="">Selecciona una provincia</option>
                    @foreach ($provincias as $provincia)
                        <option value="{{ $provincia->id }}" @selected($provincia->id === $seleccion['provincia'])>{{ $provincia->nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label for="municipio" class="form-label">Municipio</label>
                <select id="municipio" name="municipio" required class="form-select" data-lugares-url="{{ url('/obtener-lugares') }}">
                    <option value="">Selecciona un municipio</option>
                    @foreach ($municipios as $municipio)
                        <option value="{{ $municipio->id }}" @selected($municipio->id === $seleccion['municipio'])>{{ $municipio->nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label for="lugar" class="form-label">Lugar</label>
                <select id="lugar" name="lugar" required class="form-select">
                    <option value="">Selecciona un lugar</option>
                    @foreach ($lugares as $lugar)
                        <option value="{{ $lugar->id }}" @selected($lugar->id === $seleccion['lugar'])>{{ $lugar->nombre }}</option>
                    @endforeach
                </select>
            </div>

            <div class="col-md-6">
                <label for="dia" class="form-label">Fecha</label>
                <input id="dia" name="dia" type="date" required value="{{ $seleccion['dia'] }}" class="form-control">
            </div>

            <div class="col-md-6">
                <label for="hora" class="form-label">Hora</label>
                <input id="hora" name="hora" type="time" step="60" required value="{{ $seleccion['hora'] }}" class="form-control">
            </div>
            <div class="col-md-6">
                <label for="aforo" class="form-label">Aforo</label>
                <input id="aforo" name="aforo" type="number" min="1" max="65535"
                    value="{{ $seleccion['aforo'] }}" class="form-control"
                    @if (!$actividadProgramada || $actividadProgramada->aforo !== null) required @endif>
                @if ($actividadProgramada && $actividadProgramada->aforo === null)
                    <p class="form-text">Deja el campo vacío para conservar el aforo sin límite.</p>
                @endif
            </div>
        </div>
        <p id="estado-ubicacion" class="form-text" role="status"></p>

        <div class="d-flex flex-wrap gap-2 mt-3">
            <button type="submit" class="btn btn-primary">{{ $actividadProgramada ? 'Guardar cambios' : 'Crear actividad' }}</button>
            <a class="btn btn-outline-secondary" href="{{ route('actividades.propias') }}">Cancelar</a>
        </div>
    </form>
</main>

@include('includes.footer')
