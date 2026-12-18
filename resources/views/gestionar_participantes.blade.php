@include('includes.header', ['tituloPagina' => 'Gestionar participantes'])

<main id="contenido" tabindex="-1" class="container page-shell">
    <h1 class="page-title">Participantes de {{ $actividad->actividad->nombre }}</h1>
    <p>{{ $actividad->confirmados->count() }} {{ $actividad->aforo === null ? 'plazas confirmadas, sin límite' : 'de '.$actividad->aforo.' plazas confirmadas' }}</p>
    @if ($actividad->oculta)
        <p class="alert alert-warning">Esta actividad está oculta del catálogo. Las nuevas inscripciones y promociones están pausadas.</p>
    @endif
    @if (session()->has('success'))
        <p class="alert alert-success" role="status">{{ session('success') }}</p>
    @endif

    <div class="row g-4 mb-4">
        @foreach (['Confirmados' => $actividad->confirmados, 'Lista de espera' => $actividad->enEspera] as $titulo => $inscripciones)
            <section class="col-md-6" aria-labelledby="inscripciones-{{ $loop->index }}">
                <h2 class="h4" id="inscripciones-{{ $loop->index }}">{{ $titulo }}</h2>
                <ol class="list-group list-group-numbered">
                    @forelse ($inscripciones as $inscripcion)
                        <li class="list-group-item d-flex flex-wrap align-items-center gap-2">
                            <span class="me-auto text-break">{{ $inscripcion->usuarios->name }}</span>
                            <form method="POST" action="{{ route('actividades.participantes.retirar', ['id' => $actividad->id, 'usuarioId' => $inscripcion->id_users]) }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-outline-danger btn-sm" type="submit" aria-label="Retirar a {{ $inscripcion->usuarios->name }}">Retirar</button>
                            </form>
                        </li>
                    @empty
                        <li class="list-group-item">Sin inscripciones.</li>
                    @endforelse
                </ol>
            </section>
        @endforeach
    </div>

    <a class="btn btn-outline-secondary" href="{{ route('actividades.propias') }}">Volver a Mis Actividades</a>
</main>

@include('includes.footer')
