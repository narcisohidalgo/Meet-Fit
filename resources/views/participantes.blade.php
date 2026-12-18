@include('includes.header', ['tituloPagina' => 'Participantes'])

<main id="contenido" tabindex="-1" class="container page-shell">
    <div class="page-heading">
        <h1 class="page-title">Participantes</h1>
        <p>{{ $actividad->nombre }}</p>
    </div>
    @if (session()->has('success'))
        <p class="alert alert-success" role="status">{{ session('success') }}</p>
    @endif

    <ul class="list-group mb-4">
        @forelse ($participantes as $participante)
            <li class="list-group-item">{{ $participante }}</li>
        @empty
            <li class="list-group-item">Todavía no hay participantes.</li>
        @endforelse
    </ul>
    <a class="btn btn-outline-primary" href="{{ route('actividades.catalogo') }}">Volver a actividades</a>
</main>

@include('includes.footer')
