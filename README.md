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

## Integración continua

GitHub Actions ejecuta [el workflow de CI](.github/workflows/ci.yml) en las publicaciones a main y feature/modernization y en las pull requests dirigidas a esas ramas. En las pull requests que solo cambian documentación Markdown, ejecuta actionlint y el control de secretos. Las ejecuciones nuevas cancelan las anteriores de la misma referencia.

La ejecución completa reutiliza el Compose de pruebas para instalar las dependencias desde los archivos de bloqueo, compilar Vite y ejecutar PHPUnit y Chromium. También valida los manifiestos, el estilo PHP y OpenAPI, y audita las dependencias. Pint comprueba el PHP incorporado o modificado desde la base aplicable y mantiene comprobaciones fijas sobre acciones, peticiones, recursos y pruebas. Gitleaks revisa los cambios de Git con los hallazgos redactados. La única excepción local es el valor ficticio de la clave en el Compose de pruebas.
