<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>API v1 · Meet&amp;Fit</title>
    @vite('resources/js/swagger.js')
</head>
<body>
    <main>
        <div id="swagger-ui" data-openapi-url="{{ route('api.openapi', absolute: false) }}"></div>
        <noscript><p>Swagger UI requiere JavaScript. <a href="{{ route('api.openapi') }}">Descargar el contrato OpenAPI</a>.</p></noscript>
    </main>
</body>
</html>
