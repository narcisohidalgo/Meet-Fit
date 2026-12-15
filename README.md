<h1>Meet&Fit</h1>
<p>Meet&Fit es una aplicación web donde los usuarios pueden registrarse para crear diferentes actividades deportivas y también tienen la opción de unirse a actividades deportivas creadas por otros usuarios</p>

## Arranque local

Desde un clon limpio, abre la raíz del proyecto y ejecuta el siguiente comando. Solo necesitas Git y Docker con Compose y contenedores Linux.

```sh
docker compose --env-file .env.example up --build -d --wait --wait-timeout 180
```

Abre [Meet&Fit](http://localhost:8000). Docker instala las dependencias desde los archivos de bloqueo, compila los activos, genera las credenciales locales y aplica las migraciones. Una base vacía recibe tres actividades de demostración. Crea una cuenta desde la interfaz para probar los flujos de inscripción y organización.

Usa [Mailpit](http://localhost:8025) para consultar el correo local. Laravel envía por SMTP dentro de Docker. El buzón es temporal y la instalación no configura reenvío. Usa direcciones de prueba con dominio .test.

La [guía de Docker](docs/docker.md) describe la persistencia, la separación entre proyectos y las opciones de arranque.

## API

Swagger UI está disponible en http://localhost:8000/api/documentacion con el entorno Docker en marcha. Consulta el [contrato OpenAPI y el uso de tokens](docs/api.md).

## Pruebas

La [guía de pruebas en Docker](docs/pruebas.md) reúne la suite de PHPUnit, la cobertura con PCOV y los recorridos Chromium de Playwright en un entorno aislado.
