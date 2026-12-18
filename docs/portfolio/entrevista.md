# Guion de entrevista técnica · Meet&Fit

## Apertura · 60 segundos

«Modernicé Meet&Fit, una aplicación para encontrar y organizar actividades deportivas. El reto que mejor resume el trabajo es la última plaza. Si llegan dos solicitudes a la vez, una obtiene plaza y la otra queda en espera. Lo resolví en MySQL con una transacción y un bloqueo por actividad, compartidos por el sitio web y la API. Preparé Docker para reproducir el entorno y GitHub Actions para comprobar el contrato y los flujos principales».

## Recorrido · 12 minutos

| Tiempo | Qué mostrar | Mensaje y evidencia |
| --- | --- | --- |
| 0–2 min | Portada y catálogo móvil | La página filtra por deporte, fechas y plazas. El mapa se carga a petición y la búsqueda del lugar más cercano se calcula en el navegador. [Catálogo](../capturas/catalogo-movil.jpg) · [Privacidad del mapa](../mapa.md) |
| 2–6 min | Actividad con una plaza y dos participantes | La baja de la persona confirmada promociona a la primera de la lista. Mostrar primero el resultado en pantalla, luego el bloqueo en el código. [Guion de demo](demo.md) · [Acción compartida](../../app/Actions/GestionarInscripciones.php) |
| 6–9 min | Swagger UI y permiso de perfil | El catálogo admite consultas públicas. Las operaciones privadas combinan el permiso del token con las reglas de titularidad que correspondan. [Contrato](../../resources/openapi/v1.json) · [Matriz de acceso](../seguridad.md) |
| 9–12 min | Docker y evidencia de CI | MySQL y el correo de prueba están aislados. El último commit verificado pasó 81 pruebas PHPUnit con 787 aserciones, tres recorridos Chromium y las auditorías de dependencias. [CI del historial saneado](https://github.com/narcisohidalgo/Meet-Fit/actions/runs/49995171908) |

## Preguntas y respuestas

**¿Dónde se garantiza el aforo?** En la transacción que adquiere el bloqueo de la fila de la actividad. El código calcula la ocupación allí y la restricción única impide duplicar la pareja actividad–participante. Las escrituras sobre la misma actividad esperan su turno. La demo ilustra el resultado funcional y las pruebas con conexiones independientes cubren la concurrencia. [Pruebas de concurrencia](../../tests/Feature/ActivityCapacityConcurrencyTest.php)

**¿Qué ocurre si falla el correo?** Laravel intenta enviarlo después de confirmar la transacción. La plaza conserva su estado aunque falle el aviso. La suite verifica el envío en Mailpit y el comportamiento ante un fallo SMTP. [Guía de pruebas](../pruebas.md)

**¿Qué cambió en la API durante la auditoría?** La ruta histórica de perfil pasó a exigir `perfil:leer`, como la versión actual. La forma de su respuesta se conservó. El contrato y las pruebas distinguen acceso público, token válido y permisos insuficientes. [Guía de la API](../api.md)

**¿Qué evidencia hay sobre escala y seguridad?** Se comprobaron consultas, paginación y concurrencia con datos de prueba. La medición de carga de producción queda fuera de lo validado. La CI del historial publicado pasó las auditorías. La revocación de Google y la retirada del entorno antiguo cerraron el riesgo de credenciales. Las dos ramas saneadas y sus metadatos ya se verificaron. [Auditoría final](../auditoria-final.md)
