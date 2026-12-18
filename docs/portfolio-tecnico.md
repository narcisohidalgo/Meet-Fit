# Meet&Fit · Ficha técnica para CV y entrevistas

## Entrada para el CV

**Meet&Fit | Modernización de aplicación web deportiva** · PHP 8.5, Laravel 13, MySQL 8.4, Docker Compose y GitHub Actions

- Modernicé una aplicación para descubrir y organizar actividades deportivas, con catálogo filtrable y un flujo de reserva con aforo y lista de espera.
- Implementé control de concurrencia en MySQL y una API REST versionada con Sanctum y OpenAPI. Preparé el entorno reproducible con Docker y validé el proyecto con 81 pruebas PHPUnit y tres recorridos Chromium en CI.

## Presentación de un minuto

Meet&Fit permite publicar actividades deportivas, reservar plazas y gestionar asistentes. El problema técnico central era decidir correctamente quién consigue la última plaza si llegan dos solicitudes a la vez. La reserva y la promoción desde la lista de espera usan la misma transacción y el mismo bloqueo de fila. La web y la API comparten esa decisión de negocio. La suite combina pruebas de concurrencia en MySQL, comprobaciones del contrato HTTP y recorridos de navegador. Docker permite reproducir tanto la demo como la integración continua.

## Demo técnica de cinco minutos

| Tiempo | Recorrido | Evidencia |
| --- | --- | --- |
| 0:00–1:00 | Abrir el catálogo local y filtrar por deporte o plazas. Cambiar a una ventana estrecha. | [Catálogo móvil](capturas/catalogo-movil.jpg) y [decisión de privacidad del mapa](mapa.md). |
| 1:00–2:00 | Iniciar sesión con una cuenta ficticia, reservar plaza en una actividad con aforo libre y abrir Mis inscripciones. | [Reserva confirmada](capturas/inscripcion.jpg) y [recorrido E2E del aforo y la promoción](../tests/e2e/recorridos.spec.js). |
| 2:00–3:30 | Abrir Swagger UI, ejecutar la consulta pública de actividades y explicar el permiso de lectura del perfil. | [Captura de Swagger](capturas/swagger.jpg) y [contrato OpenAPI](../resources/openapi/v1.json). |
| 3:30–5:00 | Explicar cómo se serializan dos solicitudes por la última plaza y mostrar la evidencia documentada de CI. | [Acción compartida](../app/Actions/GestionarInscripciones.php), [prueba de concurrencia](../tests/Feature/ActivityCapacityConcurrencyTest.php) y [Validaciones de la auditoría](auditoria-final.md#validaciones). |

Prepara la [instalación local](docker.md) antes de la sesión. Usa la web en `http://localhost:8000`, Swagger en `http://localhost:8000/api/documentacion` y el buzón de desarrollo en `http://localhost:8025`.

## Preguntas para la entrevista

**¿Cómo evita el sistema vender dos veces la última plaza?** MySQL serializa las escrituras sobre la actividad mediante un bloqueo de fila. Dentro de la transacción se cuenta la ocupación, se promocionan las esperas en orden y se registra el resultado. La restricción única protege la pareja persona–actividad incluso ante reintentos. El coste es que las escrituras de una misma actividad esperan su turno. [Decisión y validación de integridad](../database/README.md)

```mermaid
sequenceDiagram
    participant E as Web o API
    participant G as GestionarInscripciones
    participant D as MySQL
    participant C as Correo
    E->>G: Solicitar plaza
    G->>D: Iniciar transacción y bloquear actividad
    G->>D: Promocionar esperas y registrar inscripción
    G->>D: Confirmar transacción
    D-->>G: Transacción confirmada
    G->>C: Intentar aviso tras confirmar
    G-->>E: Plaza confirmada o lista de espera
```

**¿Cómo se comprueba la autorización?** La sesión web usa protección CSRF. La API usa tokens Bearer con caducidad y permisos por operación, además de titularidad en las escrituras. La auditoría alineó la ruta de perfil histórica con el permiso de la versión actual. [Controles y matriz de acceso](seguridad.md)

**¿Qué da confianza al migrar el proyecto?** Se aplicaron 16 migraciones en un clon limpio con MySQL y se comprobó la persistencia tras recrear la aplicación. La CI combina PHPUnit, Playwright, contrato OpenAPI y auditorías. Los resultados corresponden a un entorno aislado con datos ficticios. [Resultados y alcance de la auditoría](auditoria-final.md)

**¿Qué queda por resolver antes de una difusión pública?** El riesgo de credenciales se cerró tras la revocación de Google y la retirada del entorno XAMPP. El historial saneado ya se publicó y verificó. La difusión profesional y la publicación en LinkedIn quedan pendientes de autorización expresa. Las evidencias de rendimiento corresponden a las consultas y la paginación verificadas, y la validación Docker corresponde al entorno local. [Hallazgo y riesgos residuales](auditoria-final.md)
