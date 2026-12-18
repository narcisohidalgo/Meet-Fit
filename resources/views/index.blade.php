@include('includes.header', ['tituloPagina' => 'Encuentra tu próximo partido'])

<main id="contenido" tabindex="-1">
    @if (session()->has('success'))
        <div class="container pt-3">
            <p class="alert alert-success" role="status">{{ session('success') }}</p>
        </div>
    @endif
    <section class="home-hero" aria-labelledby="portada-titulo">
        <img class="hero-photo" src="{{ asset('img/meetfit-cancha.jpg') }}" width="1536" height="1024" alt="" fetchpriority="high">
        <div class="container hero-inner">
            <div class="hero-copy">
                <h1 id="portada-titulo">El deporte se juega <em>en equipo.</em></h1>
                <p>Encuentra gente con quien entrenar, reserva tu plaza u organiza el próximo encuentro.</p>
                <div class="d-flex flex-wrap gap-3">
                    <a class="btn btn-primary" href="{{ route('actividades.catalogo') }}">Explorar actividades <span class="glyph-arrow ms-2" aria-hidden="true"></span></a>
                    @auth
                        <a class="btn btn-outline-primary" href="{{ route('actividades.crear') }}">Organizar actividad</a>
                    @else
                        <a class="btn btn-outline-primary" href="{{ route('register') }}">Crear cuenta</a>
                    @endauth
                </div>
            </div>
        </div>
    </section>

    <section class="container home-routes" aria-labelledby="recorridos-titulo">
        <h2 id="recorridos-titulo">Tu próximo encuentro</h2>
        <div class="home-route-grid">
            <a class="home-route" href="{{ route('actividades.catalogo') }}">
                <span class="route-symbol" aria-hidden="true"><span class="glyph-arrow"></span></span>
                <strong>Encuentra un plan</strong>
                <span>Filtra por deporte, fecha y lugar.</span>
            </a>
            <a class="home-route" href="{{ route(auth()->check() ? 'usuario.actividades' : 'login') }}">
                <span class="route-symbol" aria-hidden="true">✓</span>
                <strong>Consulta tus plazas</strong>
                <span>Revisa tus inscripciones y listas de espera.</span>
            </a>
            <a class="home-route" href="{{ route(auth()->check() ? 'actividades.crear' : 'register') }}">
                <span class="route-symbol" aria-hidden="true">+</span>
                <strong>Reúne al equipo</strong>
                <span>Elige fecha, lugar y aforo para tu actividad.</span>
            </a>
        </div>
    </section>
</main>

@include('includes.footer')
