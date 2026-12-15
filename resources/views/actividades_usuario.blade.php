@include('includes.header')

<main class="container py-5 mt-5">
    <h1 class="mb-4">Mis inscripciones</h1>
    @if (session()->has('success'))
        <p class="alert alert-success" role="status">{{ session('success') }}</p>
    @endif

    <div class="table-responsive">
        <table class="table align-middle">
            <thead>
                <tr>
                    <th scope="col">Fecha</th>
                    <th scope="col">Hora</th>
                    <th scope="col">Actividad</th>
                    <th scope="col">Lugar</th>
                    <th scope="col">Estado</th>
                    <th scope="col">Acciones</th>
                </tr>
            </thead>
            <tbody>
                @forelse ($actividades as $inscripcion)
                    @php($actividad = $inscripcion->demandada)
                    <tr>
                        <td>{{ $actividad->dia }}</td>
                        <td>{{ $actividad->hora }}</td>
                        <td>{{ $actividad->actividad->nombre }}</td>
                        <td>{{ $actividad->lugar->nombre }}</td>
                        <td>
                            {{ $inscripcion->estado === \App\Enums\EstadoInscripcion::Confirmada ? 'Confirmada' : 'En lista de espera' }}
                            @if ($actividad->oculta)
                                <span class="d-block text-body-secondary">Actividad oculta del catálogo</span>
                            @endif
                        </td>
                        <td>
                            <form method="POST" action="{{ route('inscripciones.cancelar', $actividad) }}">
                                @csrf
                                @method('DELETE')
                                <button class="btn btn-outline-danger btn-sm" type="submit">Cancelar inscripción</button>
                            </form>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="6">Todavía no tienes inscripciones.</td></tr>
                @endforelse
            </tbody>
        </table>
    </div>
</main>

@include('includes.footer')
