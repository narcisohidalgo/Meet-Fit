# Meet&Fit

Meet&Fit es una plataforma web para descubrir, organizar y participar en actividades deportivas en grupo. Permite buscar actividades por deporte, ubicación y disponibilidad, organizar encuentros, reservar plazas y gestionar aforos y listas de espera.

La aplicación incorpora gestión de usuarios, mapas interactivos, notificaciones por correo electrónico, un panel de administración y una API REST documentada.

![Portada de Meet&Fit con el acceso al catálogo de actividades](docs/capturas/portada.jpg)

[Arranque con Docker](#arranque-con-docker) · [Arquitectura](#arquitectura) · [API REST](#api-rest) · [Pruebas](#pruebas)

## Funcionalidades

- Buscar actividades por deporte, provincia, fechas y plazas libres. El mapa se carga a petición y la búsqueda del lugar más cercano se calcula en el navegador.
- Crear y gestionar actividades, ajustar aforo y consultar asistentes. Si se agotan las plazas, la inscripción entra en lista de espera y se promociona por orden de alta.
- Gestionar el perfil y las inscripciones. El correo avisa de los cambios de plaza y permite recuperar la cuenta.
- Moderar actividades con permisos de administración e historial de acciones. La API ofrece un catálogo público y acceso autenticado al perfil y las inscripciones.

## Demostración

Capturas de la aplicación en Docker con datos ficticios. El catálogo móvil muestra los filtros y el primer resultado. La reserva se realizó en la interfaz web y el contrato se abrió en Swagger UI.

| Catálogo móvil | Inscripción confirmada y API |
| --- | --- |
| <img src="docs/capturas/catalogo-movil.jpg" width="300" alt="Catálogo móvil con filtros, la primera actividad de demostración y sus plazas disponibles"> | <img src="docs/capturas/inscripcion.jpg" width="560" alt="Vista Mis inscripciones con una plaza confirmada en pádel"><br><img src="docs/capturas/swagger.jpg" width="560" alt="Swagger UI de Meet&Fit con las operaciones públicas y autenticadas"> |

## Tecnologías

| Capa | Herramientas |
| --- | --- |
| Aplicación | PHP 8.5, Laravel 13, Blade, Eloquent y MySQL 8.4 LTS |
| Interfaz | Bootstrap 5.3, Sass, Vite 8 y Leaflet |
| API | Laravel Sanctum, OpenAPI 3.1 y Swagger UI |
| Desarrollo y calidad | Docker Compose, Mailpit, PHPUnit, Playwright con Chromium, Laravel Pint y GitHub Actions |

## Arranque con Docker

Meet&Fit dispone de un entorno reproducible mediante Docker Compose, que permite ejecutar la aplicación sin instalar PHP, Composer, Node.js ni MySQL directamente en el equipo.

### Requisitos previos

- Git.
- Docker con Docker Compose y motor Linux.

### Instalación y ejecución

```sh
git clone --branch main https://github.com/narcisohidalgo/Meet-Fit.git
cd Meet-Fit
docker compose --env-file .env.example up --build -d --wait --wait-timeout 180
```

Durante el primer arranque, Docker instala las dependencias, compila los recursos frontend, genera las credenciales locales, ejecuta las migraciones y carga los datos de demostración en una base de datos vacía.

### Acceso a los servicios

Una vez iniciados los contenedores, los servicios estarán disponibles en las siguientes direcciones locales:

| Servicio | Dirección |
|---|---|
| Aplicación web | `http://localhost:8000` |
| Swagger UI | `http://localhost:8000/api/documentacion` |
| Mailpit | `http://localhost:8025` |

Mailpit permite consultar los correos generados por la aplicación sin necesidad de configurar una cuenta SMTP externa.

### Detener la aplicación

```sh
docker compose --env-file .env.example down
```

Este comando detiene los servicios conservando los datos almacenados en los volúmenes de Docker.

Para consultar opciones de configuración, persistencia de datos y resolución de incidencias, accede a la [guía de Docker](docs/docker.md).

## Arquitectura

Una aplicación Laravel MVC sirve las vistas Blade y la API versionada. Ambas entradas comparten validación y lógica de inscripciones. Eloquent persiste en MySQL y Laravel entrega el correo de desarrollo a Mailpit.

```mermaid
flowchart LR
    W["Navegador"] --> B["Rutas web y vistas Blade"]
    C["Cliente API"] --> R["API REST v1 y Sanctum"]
    B --> V["Validación y autorización"]
    R --> V
    V --> Q["Consultas y acciones de Laravel"]
    Q --> D[("MySQL")]
    Q -->|"Tras confirmar la transacción"| M["Correo local en Mailpit"]
```

### Decisiones técnicas

- **Aforo consistente.** Las escrituras de inscripción, baja, cambio de aforo y moderación adquieren el bloqueo de la fila de actividad. Una restricción única impide duplicar la inscripción de una persona en la misma actividad. El correo se intenta después de confirmar la transacción. [Integridad y migraciones](database/README.md)
- **API con permisos por operación.** Sanctum valida el token Bearer, se comprueban titularidad y permisos, y los recursos de la API definen los campos que se devuelven. [Matriz de acceso](docs/seguridad.md)
- **Catálogo y ubicación.** Los filtros se aplican antes de paginar y las relaciones se cargan por adelantado. Leaflet solicita las teselas cuando la persona abre el mapa. El cálculo de proximidad usa la posición en el navegador. [Mapa y privacidad](docs/mapa.md)

## API REST

La aplicación dispone de una API REST versionada y documentada mediante OpenAPI 3.1 y Swagger UI.

La API utiliza el prefijo `/api/v1`. El catálogo de actividades es
de acceso público, mientras que las operaciones de perfil e
inscripciones requieren autenticación mediante Laravel Sanctum.

Una vez iniciada la aplicación con Docker, la API estará disponible en:

| Recurso | Dirección local |
|---|---|
| Swagger UI | `http://localhost:8000/api/documentacion` |
| OpenAPI JSON | `http://localhost:8000/api/openapi.json` |

Ejemplo de consulta:

```sh
curl "http://localhost:8000/api/v1/actividades"
```

**Documentación:**

- [Especificación OpenAPI](resources/openapi/v1.json)
- [Guía de API y autenticación](docs/api.md)

## Pruebas

```sh
docker compose --env-file .env.example -f compose.test.yaml up --build -d --wait --wait-timeout 180 app
docker compose --env-file .env.example -f compose.test.yaml exec -T app php artisan test --do-not-cache-result --fail-on-warning --fail-on-deprecation
docker compose --env-file .env.example -f compose.test.yaml run --rm --no-deps e2e
docker compose --env-file .env.example -f compose.test.yaml down
```

La suite usa una base MySQL temporal y un buzón de pruebas. GitHub Actions valida también la compilación, el estilo, OpenAPI, las dependencias y los secretos. La ejecución de integración en `main` pasó **81 pruebas PHPUnit, 787 aserciones y tres recorridos E2E**. Las auditorías de Composer y npm devolvieron cero avisos. [GitHub Actions](https://github.com/narcisohidalgo/Meet-Fit/actions/runs/50237244068) [Guía de pruebas](docs/pruebas.md) · [Workflow](.github/workflows/ci.yml) · [Resultados de la auditoría](docs/auditoria-final.md)
