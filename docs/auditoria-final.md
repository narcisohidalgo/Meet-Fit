# Auditoría final de Meet&Fit

Auditoría del 16 de diciembre de 2026 sobre `feature/modernization`, a partir de `588cb075428e3b70ac71f2c983b86142135e6ec6`. Los resultados locales incluyen las correcciones de esta fase.

## Hallazgos y resolución

| Gravedad | Hallazgo e impacto | Resolución y evidencia |
| --- | --- | --- |
| Alta, abierta | La revocación o rotación de las credenciales que estuvieron en Git sigue sin acreditarse. El saneamiento de las referencias públicas deja fuera las copias previas, los forks, las cachés y las referencias internas. | Mantener bloqueada la recomendación de difusión pública del portfolio hasta que el titular confirme la revocación en los proveedores afectados y documente la fecha y el alcance sin valores sensibles. Evaluar GitHub Support para las copias que gestione GitHub. |
| Media, corregida | La ruta histórica de perfil autenticaba el token pero omitía el permiso exigido por la API v1 para leer los datos personales de esa misma cuenta. | Ambas rutas exigen `perfil:leer`. La prueba funcional cubre permiso insuficiente y válido. Los tokens con permiso global conservan el acceso y la ruta conserva su formato. |
| Media, corregida | Mis actividades y Mis inscripciones cargaban toda la colección de la cuenta en memoria y en el navegador. | Ambas consultas cargan sus relaciones por página, en orden de identificador, con 20 filas visibles. Pruebas de dos páginas, aislamiento entre cuentas y enlaces de navegación. |
| Baja, corregida | Los formularios de identidad esperaban texto al volver a mostrar datos rechazados. Un valor de otro tipo podía impedir que Blade mostrara el formulario y sus errores. | Registro, acceso, recuperación y perfil comprueban el tipo antes de mostrarlo con escape HTML. Se verificó el renderizado de los cinco formularios. |
| Baja, corregida | Git seguía registrando un manifiesto y cuatro recursos de una compilación Vite antigua. El roadmap aún presentaba la CI como prevista. | Retirada de los cinco artefactos del índice. Docker excluye esa carpeta del contexto y Vite genera los recursos vigentes. Se actualizó el inventario tecnológico. |

## Validaciones

| Área | Comprobación y resultado |
| --- | --- |
| Arquitectura y datos | Revisión de rutas, peticiones, controladores, recursos y consultas. Web y API reutilizan la acción transaccional de inscripciones. PHPUnit ejercitó en MySQL la concurrencia de altas, bajas, aforo y moderación y la reversión de promociones. La instalación aplicó las 16 migraciones en una base vacía. |
| Seguridad y API | La suite comprobó autenticación, permisos, CSRF, titularidad, moderación, recuperación, caducidad de tokens y respuestas de la API frente a OpenAPI. Composer y npm comunicaron cero avisos. El historial alcanzable desde la revisión auditada carece de entradas para la ruta raíz `.env`. |
| Instalación y funcionamiento | Clon local independiente mediante `git clone --no-local`, sin dependencias de la máquina anfitriona en el clon y con volúmenes nuevos. Se permitió la caché de capas de Docker. Aplicación con UID 33, web y Mailpit en loopback. Portada, catálogo, API, Swagger UI, contrato y Mailpit respondieron con HTTP 200. Persistieron las tres actividades de demostración al recrear la aplicación con las correcciones. Los tres recursos Vite de la portada respondieron con HTTP 200. |
| Pruebas y experiencia de uso | Pasaron 81 pruebas PHPUnit con 787 aserciones, Pint sobre el PHP afectado y tres recorridos Chromium de inscripción, recuperación y consentimiento del mapa. En ambas listas personales se verificaron el foco, la navegación con Enter y el enlace de regreso en la segunda página a 320 píxeles, sin desbordamiento horizontal. |
| Rendimiento y accesibilidad | La paginación personal limita las filas por petición. Se reutilizaron el análisis de índices del catálogo de la fase 11 y las comprobaciones de teclado, reflujo y axe-core de la fase 14. La auditoría no midió carga de producción ni certifica conformidad de accesibilidad. |
| GitHub Actions y documentación | Revisión de eventos, permisos de lectura, checkout sin credenciales persistidas, cancelación por referencia y pasos de seguridad, estilo, compilación y pruebas. La revisión de partida pasó el [workflow de cierre de la fase 18](https://github.com/narcisohidalgo/Meet-Fit/actions/runs/49624350799). La evidencia de las correcciones actuales es local. Se alinearon las guías de API y seguridad con el control de perfil. |

## Riesgos residuales

Los avisos de obsolescencia de Sass y las diferencias históricas de estilo identificadas en la fase 18 siguen siendo deuda de mantenimiento. El 94,68 % de cobertura de líneas corresponde a la medición de la fase 16. Docker y Mailpit se validaron como entorno local. Un despliegue público requerirá una decisión específica sobre alojamiento, HTTPS, correo y operación. La revisión de la fase 19 queda documentada y el bloqueo histórico de seguridad permanece abierto. [Guía de GitHub sobre datos sensibles en el historial](https://docs.github.com/en/authentication/keeping-your-account-and-data-secure/removing-sensitive-data-from-a-repository).
