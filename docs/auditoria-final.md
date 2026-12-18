# Auditoría final de Meet&Fit

Auditoría del 16 de diciembre de 2026 sobre el contenido de `feature/modernization` que corresponde a la revisión saneada `123b2c2af7d3718350e7b644c0f8d349b0e0cc41`. Los resultados locales incluyen las correcciones de esta fase.

## Hallazgos y resolución

| Gravedad | Hallazgo e impacto | Resolución y evidencia |
| --- | --- | --- |
| Alta, cerrada | Credenciales del entorno histórico versionadas en Git. | El titular confirmó el cambio de contraseña de Google y la huella del SMTP histórico coincidió con la de la cuenta afectada. La revisión local confirmó la retirada de XAMPP para Meet&Fit. |
| Privacidad, corregida en las referencias anunciadas | El historial conservaba direcciones privadas en los campos de autor y confirmador. | Se sustituyeron las identidades autorizadas por `noreply`. GitHub anunció únicamente las dos puntas saneadas. El escaneo de los 10.705 objetos que alcanzan esas puntas no encontró ninguna de las direcciones comprobadas. |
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
| GitHub Actions y documentación | Revisión de eventos, permisos de lectura, checkout sin credenciales persistidas, cancelación por referencia y pasos de seguridad, estilo, compilación y pruebas. La revisión de partida pasó el workflow de cierre de la fase 18. Las correcciones de la auditoría se validaron localmente. Tras publicar el historial saneado, GitHub Actions volvió a pasar las auditorías, OpenAPI, 81 pruebas PHPUnit con 787 aserciones y tres recorridos Chromium. [Ejecución verificada](https://github.com/narcisohidalgo/Meet-Fit/actions/runs/49995171908) Se alinearon las guías de API y seguridad con el control de perfil. |

## Cierre del riesgo de credenciales

- El titular confirmó que Meet&Fit se ejecutó únicamente en XAMPP local. La revisión de solo lectura no detectó procesos ni servicios Apache o MySQL activos, una instalación de Meet&Fit en el directorio web de XAMPP, una referencia a la aplicación en su configuración ni un directorio para el esquema histórico.
- La cuenta cuya contraseña cambió el titular coincide con la cuenta del SMTP antiguo. El cambio revocó sus contraseñas de aplicación anteriores. [Ayuda de Google](https://support.google.com/accounts/answer/185833?hl=es).
- La clave de Laravel del respaldo queda retirada del uso operativo. Si se restaura el entorno histórico, se debe generar una clave nueva antes de arrancarlo. El archivo histórico tenía la contraseña MySQL vacía. Docker genera su clave y contraseñas en volúmenes separados y usa Mailpit, con el SMTP real aplazado. [Guía de Docker](docker.md).

## Publicación y validación del historial saneado

GitHub anunció únicamente `main` en `6b22e4afb67f242c9972669d0c15e8cd8808b3bc` y `feature/modernization` en `99429c00b1ebc2b00f01c147456f430485b92483` tras el push atómico con leases explícitos. Las puntas anunciadas coinciden con las que se comprobaron en local. La validación de integridad, el escaneo de direcciones y la comparación de árboles y relaciones se realizaron sobre el clon saneado. GitHub Actions ejecutó el workflow en `feature/modernization`. [GitHub Actions](https://github.com/narcisohidalgo/Meet-Fit/actions/runs/49995171908)

## Evaluación de referencias residuales

El inventario público del 18 de diciembre de 2026 mostró cero forks y cero pull requests visibles, además de las dos ramas anunciadas. Se consultaron referencias y recuentos públicos. La comprobación no cubre cachés, referencias internas, copias privadas ni clones de terceros.

Con las credenciales revocadas o retiradas y sin una referencia pública residual identificada, no procede abrir una solicitud a GitHub Support en este momento. Si se identifica una referencia pública residual que expone datos personales, o un dato sensible cuyo riesgo persiste tras la revocación, corresponde reevaluar la solicitud. Para ello bastan el repositorio, el identificador de la referencia y el motivo de la retirada, sin incluir valores sensibles. GitHub evalúa si la exposición puede mitigarse mediante la rotación. [Criterios de GitHub Support](https://docs.github.com/en/authentication/keeping-your-account-and-data-secure/removing-sensitive-data-from-a-repository#fully-removing-the-data-from-github)

## Integración definitiva y Netlify

- El PR #1 se integró en `main` mediante un commit de merge que conserva el historial saneado. El árbol integrado coincide con el de la rama revisada. [PR #1](https://github.com/narcisohidalgo/Meet-Fit/pull/1)
- GitHub Actions pasó en `main`, incluidas las auditorías de dependencias, OpenAPI, PHPUnit y Chromium. [Validación de main](https://github.com/narcisohidalgo/Meet-Fit/actions/runs/50237244068)
- El titular confirmó que detuvo las compilaciones automáticas de Netlify y configuró sus registros como privados. Los controles externos anteriores informaban de fallos de despliegue. Antes de integrar se comprobó que GitHub no exigía esos controles para `main`.

## Riesgos residuales

Los avisos de obsolescencia de Sass y las diferencias históricas de estilo identificadas en la fase 18 siguen siendo deuda de mantenimiento. El 94,68 % de cobertura de líneas corresponde a la medición de la fase 16. Docker y Mailpit se validaron como entorno local. Un despliegue público requerirá una decisión específica sobre alojamiento, HTTPS, correo y operación. La publicación profesional en LinkedIn queda pendiente de autorización expresa.
