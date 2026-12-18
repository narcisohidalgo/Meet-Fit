@if ($pagina->hasPages())
    <nav class="d-flex flex-wrap gap-2 align-items-center" aria-label="Páginas de resultados">
        @if (! $pagina->onFirstPage())
            <a class="btn btn-outline-primary btn-sm" rel="prev" href="{{ $pagina->previousPageUrl() }}">Anterior</a>
        @endif
        <span>Página {{ $pagina->currentPage() }}</span>
        @if ($pagina->hasMorePages())
            <a class="btn btn-outline-primary btn-sm" rel="next" href="{{ $pagina->nextPageUrl() }}">Siguiente</a>
        @endif
    </nav>
@endif
