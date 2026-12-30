# Pruebas de Meet&Fit

La suite usa una configuración Compose propia. Levanta Laravel, MySQL y Mailpit sin publicar puertos ni usar la configuración local de desarrollo. Genera los recursos con npm ci y los bloqueos versionados. Playwright usa la imagen oficial de la misma versión que el paquete y ejecuta Chromium en Docker.

## Ejecutar la suite completa

Ejecuta estos comandos desde la raíz con el motor Linux de Docker operativo.

```sh
docker compose --env-file .env.example -f compose.test.yaml up --build -d --wait --wait-timeout 180 app
docker compose --env-file .env.example -f compose.test.yaml exec -T app php -d pcov.enabled=1 -d pcov.directory=/app/app vendor/bin/phpunit --coverage-text --cache-directory /tmp/meetfit-phpunit --do-not-cache-result --fail-on-warning --fail-on-deprecation
docker compose --env-file .env.example -f compose.test.yaml run --rm --no-deps e2e
docker compose --env-file .env.example -f compose.test.yaml down
```

El entorno usa la base temporal meetfit_test_suite y cuentas ficticias. Al detener la suite se descartan MySQL y el buzón temporal. Ejecuta down antes de repetir una ejecución interrumpida para volver al estado inicial de los recorridos. Los volúmenes de dependencias y compilación son independientes de los de desarrollo.

Los recorridos SMTP usan Mailpit. El navegador recibe una posición simulada y las peticiones de teselas se interceptan. La cobertura PCOV corresponde a líneas PHP de app/ ejecutadas durante PHPUnit. Las pruebas de navegador y los procesos PHP secundarios se verifican por sus resultados.

## Cobertura priorizada

| Capa | Escenarios |
| --- | --- |
| Unitaria | Formatos de fecha, años bisiestos, entradas inválidas y límites de coordenadas del mapa. |
| Funcional | Titularidad, moderación, filtros, perfil, validación en español, páginas de error y contrato OpenAPI. Un fallo de correo conserva la reserva y deja un registro sin datos privados. |
| Integración | MySQL valida aforo concurrente, orden de espera y reversión de promociones sin aviso prematuro. Mailpit captura por SMTP los avisos individuales de cancelación para ambas listas. Se comprueban también la reversión de la cancelación y el fallo de un envío. |
| Seguridad | Autorización y caducidad de tokens, comprobación CSRF en las peticiones simuladas, rechazo de tokens en la URL y respuestas privadas sin caché ni acceso desde otros orígenes. |
| E2E | Publicación, reserva y cancelación con tres cuentas, recuperación mediante un correo capturado, consentimiento de mapa y ubicación en móvil, aislamiento del perfil y navegación por teclado. |
