# Demostración local · Meet&Fit

Duración prevista de 6 a 8 minutos. Usa un clon del historial saneado de `feature/modernization`, una base nueva y tres cuentas ficticias con sesiones separadas. Credenciales y correo se quedan en el entorno local. Los ejemplos y el buzón son de demostración. [Guía de Docker](../docker.md)

## Preparación

Ejecuta este comando desde la raíz del clon.

```sh
docker compose --env-file .env.example -p meetfit-portfolio-demo up --build -d --wait --wait-timeout 180
```

Comprueba las páginas [Web](http://localhost:8000), [Swagger UI](http://localhost:8000/api/documentacion) y [Mailpit](http://localhost:8025). Si otro entorno ocupa esos puertos, configura otros valores de loopback antes de arrancar según la guía. Registra tres cuentas con direcciones de prueba `organiza-demo@meetfit.test`, `reserva-demo@meetfit.test` y `espera-demo@meetfit.test` usando tres perfiles o contextos de navegador independientes. En la primera cuenta, crea una actividad con uno de los deportes y lugares disponibles, una fecha futura distinta de las de los ejemplos y aforo de **1**. Anota esa fecha para localizarla en la demo. Deja abierto el formulario o el resultado según el tiempo disponible.

## Recorrido en directo

| Tiempo | Acción | Qué se debe ver |
| --- | --- | --- |
| 0:00–1:15 | Abrir la portada y entrar en **Explorar actividades**. Filtrar por el día de la actividad y mostrar **Solo actividades con plazas libres** antes de reservar. Usar vista móvil si el tiempo lo permite. | El catálogo encuentra la actividad creada con una plaza libre. El mapa ofrece un control para cargarlo a petición. [Portada](../capturas/portada.jpg) · [Catálogo móvil](../capturas/catalogo-movil.jpg) |
| 1:15–2:30 | Con la primera persona participante, pulsar **Unirse**. En la otra sesión, buscar la misma actividad por fecha con el filtro de plazas libres desmarcado y pulsar **Entrar en lista de espera**. | Una sesión muestra **Inscripción confirmada** y la otra **En lista de espera**. [Inscripción confirmada](../capturas/inscripcion.jpg) |
| 2:30–4:00 | En la primera sesión, entrar en **Mis inscripciones** y cancelar la plaza. Recargar **Mis inscripciones** en la segunda sesión. | La segunda inscripción pasa a **Confirmada**. En Mailpit se puede mostrar el asunto del aviso de promoción usando únicamente datos de prueba. |
| 4:00–5:00 | Abrir Swagger UI, ejecutar **GET /actividades** con la fecha elegida y mostrar el resultado. | La consulta pública devuelve HTTP 200 y un resultado filtrado. Explicar el acceso privado mediante permisos sin abrir un cuadro con tokens. [Swagger UI](../capturas/swagger.jpg) · [Guía de API](../api.md) |
| 5:00–6:00 | Mostrar la ejecución de GitHub Actions y, si hay tiempo, la prueba de concurrencia. | Las verificaciones cubren el contrato y los flujos, además de casos concurrentes en MySQL. [Ejecución de CI](https://github.com/narcisohidalgo/Meet-Fit/actions/runs/49995171908) · [Prueba de concurrencia](../../tests/Feature/ActivityCapacityConcurrencyTest.php) |

## Alternativa sin demo en vivo

Recorre las cuatro capturas reales en el orden de la tabla. Explica la promoción con el escenario automatizado, que verifica ambos estados y la cancelación en Chromium. [Recorrido E2E](../../tests/e2e/recorridos.spec.js)

Al terminar, detén los servicios conservando los volúmenes:

```sh
docker compose --env-file .env.example -p meetfit-portfolio-demo down
```
