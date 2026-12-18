<footer class="site-footer">
    <div class="container footer-inner">
        <a class="wordmark" href="{{ url('/') }}" aria-label="Meet &amp; Fit, inicio">
            <span class="brand-mark" aria-hidden="true"><span class="glyph-arrow"></span></span>
            Meet<span>&amp;</span>Fit
        </a>
        <nav aria-label="Navegación del pie de página">
            <a href="{{ route('actividades.catalogo') }}">Explorar actividades</a>
            @auth
                <a href="{{ route('usuario.actividades') }}">Mis inscripciones</a>
            @else
                <a href="{{ route('login') }}">Iniciar sesión</a>
            @endauth
        </nav>
    </div>
</footer>
</body>
</html>
