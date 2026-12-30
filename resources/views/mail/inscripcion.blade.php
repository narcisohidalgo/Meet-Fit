<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $asunto }} · Meet&amp;Fit</title>
</head>
<body style="font-family: system-ui, sans-serif; color: #17212b; margin: 24px;">
    <h1>{{ $asunto }}</h1>
    <p>Hola, {{ $nombre }}.</p>
    <p><strong>{{ $actividad }}</strong></p>
    @if ($detalle)
        <p>{{ $detalle }}</p>
    @endif
    <p>{{ $mensaje }}</p>
    <p><a href="{{ $url }}">{{ $accion }}</a></p>
    <p>Meet&amp;Fit</p>
</body>
</html>
