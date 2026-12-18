# LinkedIn · Borrador privado

**Estado de difusión.** La publicación requiere autorización expresa. El repositorio saneado ya está disponible y las capturas usan datos ficticios. [Validación de seguridad](../auditoria-final.md#publicación-y-validación-del-historial-saneado)

## Texto de la publicación

¿Qué pasa cuando dos personas intentan reservar la última plaza de un partido al mismo tiempo?

Esa fue una de las preguntas que guiaron mi trabajo en **Meet&Fit**, una aplicación para organizar actividades deportivas en grupo. Modernicé el proyecto con PHP 8.5 y Laravel 13. Ahora puedes filtrar el catálogo, reservar plaza y consultar tu estado de inscripción desde el móvil.

Para gestionar el aforo, las reservas sobre la misma actividad se resuelven en una transacción en MySQL. Si se agotan las plazas, la siguiente persona entra en espera. Cuando alguien cancela, la primera persona de la lista obtiene la plaza.

También preparé una API REST documentada con OpenAPI y Swagger UI, un entorno reproducible con Docker y un flujo de integración continua con 81 pruebas PHPUnit y tres recorridos de navegador.

En la demo se ve cómo una plaza liberada pasa a la primera persona en espera. ¿Cómo abordarías ese flujo si cada actividad recibiera muchas solicitudes simultáneas?

#Laravel #PHP #MySQL #Docker

## Material para acompañar el texto

Usar la [portada](../capturas/portada.jpg) como primera imagen y la [inscripción confirmada](../capturas/inscripcion.jpg) como segunda. Para el enlace del proyecto, usa la [rama de modernización publicada](https://github.com/narcisohidalgo/Meet-Fit/tree/feature/modernization). El README incluye las instrucciones para reproducir la demo con Docker.
