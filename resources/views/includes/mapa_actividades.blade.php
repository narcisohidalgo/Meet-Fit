<section class="panel map-panel" aria-labelledby="mapa-actividades-titulo">
    <h2 class="h4" id="mapa-actividades-titulo">Mapa de actividades</h2>

    @if ($lugaresMapa->isEmpty())
        <p>No hay lugares con coordenadas válidas para estas actividades.</p>
    @else
        <p id="aviso-mapa">
            Al cargar el mapa, el proveedor cartográfico recibe tu dirección IP y las áreas del mapa que consultas.
            <a href="{{ config('mapa.privacidad') }}">Privacidad del proveedor</a>
        </p>
        <p id="aviso-ubicacion">Puedes buscar el lugar más cercano. La distancia se calcula en este navegador. Meet&amp;Fit no recibe ni guarda tu ubicación ni la envía al proveedor del mapa.</p>

        <div class="d-flex flex-wrap gap-2 mb-2" data-controles-mapa hidden>
            <button type="button" class="btn btn-outline-primary" data-cargar-mapa aria-controls="mapa-actividades" aria-describedby="aviso-mapa">Cargar mapa</button>
            <button type="button" class="btn btn-outline-primary" data-usar-ubicacion aria-describedby="aviso-ubicacion">Buscar lugar más cercano</button>
        </div>

        <p data-estado-ubicacion role="status"></p>
        <p data-estado-mapa role="status"></p>

        <figure data-figura-mapa hidden>
            <div id="mapa-actividades" class="mapa-actividades border rounded" role="region" aria-label="Mapa de lugares deportivos"
                data-teselas="{{ config('mapa.teselas') }}"
                data-lugares="{{ json_encode($lugaresMapa, JSON_THROW_ON_ERROR | JSON_INVALID_UTF8_SUBSTITUTE) }}"></div>
            <figcaption class="mt-1">
                <a href="{{ config('mapa.licencia') }}">{{ config('mapa.atribucion') }}</a>
            </figcaption>
        </figure>

        <noscript><p>El mapa requiere JavaScript. Puedes consultar los lugares en el listado.</p></noscript>
    @endif
</section>
