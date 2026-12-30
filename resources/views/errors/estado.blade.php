<!doctype html>
<html lang="es">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $estado }} · {{ $titulo }} · Meet&amp;Fit</title>
    {{-- Sin Vite, sesión, navegación autenticada ni consultas a la base de datos. --}}
    <style>
        * { box-sizing: border-box; }
        body { margin: 0; color: #19231b; background: #edf2e8; font: 1.1rem/1.55 system-ui, sans-serif; }
        header { padding: 1rem 5%; color: #fff; background: #101914; font-size: 1.45rem; font-weight: 850; letter-spacing: -.06em; }
        header span { color: #d3f75d; }
        main { margin: clamp(2rem, 10vh, 7rem) auto; width: min(92%, 38rem); padding: clamp(1.25rem, 5vw, 3rem); background: white; border: 1px solid #d3ddce; border-radius: 1.15rem; overflow-wrap: anywhere; }
        strong { display: inline-block; padding: .2em .8em; background: #d3f75d; border-radius: 2rem; }
        h1 { margin: 1.25rem 0 0; font-size: clamp(1.7rem, 5vw, 2.6rem); line-height: 1.1; letter-spacing: -.04em; }
        p { color: #46564a; }
        a { display: inline-block; margin-top: .75rem; padding: .75rem 1.25rem; border-radius: .65rem; background: #101914; color: #d3f75d; font-weight: 750; text-decoration: none; }
        a:hover { text-decoration: underline; }
        a:focus-visible { outline: 3px solid #185748; outline-offset: 4px; }
    </style>
</head>
<body>
    <header>Meet<span>&amp;</span>Fit</header>
    <main>
        <strong>Error {{ $estado }}</strong>
        <h1>{{ $titulo }}</h1>
        <p>{{ $mensaje }}</p>
        <a href="/">Volver al inicio</a>
    </main>
</body>
</html>
