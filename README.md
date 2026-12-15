<h1>Meet&Fit</h1>
<p>Meet&Fit es una aplicación web donde los usuarios pueden registrarse para crear diferentes actividades deportivas y también tienen la opción de unirse a actividades deportivas creadas por otros usuarios</p>

## Correo local

Con el entorno Docker preparado, arranca la aplicación con el archivo local de variables de Compose.

```sh
docker compose --env-file .env.docker.local up -d --wait app
```

El buzón de [Mailpit](http://127.0.0.1:8025) captura el correo que envía Laravel a mailpit:1025. Solo se publica su interfaz HTTP en localhost y el buzón es temporal. Usa direcciones ficticias terminadas en .test. Compose no configura ningún servicio externo de correo ni reenvío. Fuera de Docker, la plantilla local mantiene el transporte log.

Los avisos de inscripción se envían tras confirmar la operación. Cubren la plaza confirmada, la entrada en espera, la promoción y la retirada por el organizador. La baja voluntaria se confirma en pantalla. El correo de recuperación incluye un enlace de un solo uso y también llega a Mailpit.

La prueba de integración usa SQLite en memoria y direcciones únicas para comprobar los mensajes por SMTP y la API de Mailpit. Las demás pruebas usan un transporte en memoria.

```sh
docker compose --env-file .env.docker.local run --rm -e MEETFIT_TEST_MAILPIT=1 app php artisan test --filter=mailpit
```

## API

Swagger UI está disponible en http://127.0.0.1:8000/api/documentacion con el entorno Docker en marcha. Consulta el [contrato OpenAPI y el uso de tokens](docs/api.md).

## Pruebas

La [guía de pruebas en Docker](docs/pruebas.md) reúne la suite de PHPUnit, la cobertura con PCOV y los recorridos Chromium de Playwright en un entorno aislado.
