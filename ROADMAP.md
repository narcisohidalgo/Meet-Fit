# ROADMAP.md · Meet&Fit

## Objetivo final

Transformar Meet&Fit en una aplicación moderna, segura, mantenible y profesional, preparada para mostrar a recruiters, incluir en el CV, publicar en LinkedIn y defender en entrevistas técnicas.

El orden y los objetivos generales son los del roadmap oficial. Las dependencias técnicas y los criterios de aceptación de las fases 1 a 21 son propuestas para validar al iniciar cada fase. [PROGRESS.md](PROGRESS.md) recoge el estado y las evidencias. [AGENTS.md](AGENTS.md) reúne las reglas permanentes de trabajo.

## Tecnologías

| Estado | Alcance |
| --- | --- |
| Actual | PHP 8.5, Laravel 13, Eloquent y Blade. Bootstrap 5.3, Sass, jQuery y Leaflet compilados con Vite 8. Composer y npm para dependencias, PHPUnit 12 y Laravel Pint para desarrollo. Docker Compose con MySQL 8.4 LTS y Mailpit para desarrollo local. GitHub Actions ejecuta las pruebas PHPUnit y E2E con Chromium, la compilación, el control de estilo y las auditorías. |
| Previsto | Documentación final del portfolio y presentación profesional según las fases 20 y 21. |

## Fases oficiales

Las pruebas son transversales. Cada fase incluye verificaciones proporcionales a sus cambios y la fase 16 amplía y consolida la suite automatizada. Docker y Mailpit pueden introducirse antes de sus fases de consolidación si resultan necesarios y están dentro del alcance aprobado.

| Fase | Objetivo | Dependencia principal | Criterio de aceptación |
| --- | --- | --- | --- |
| 0 | Auditoría inicial y seguridad | Inventario inicial y subfases documentadas abajo. | Historial publicado contrastado con el clon limpio. Protección de `.env` verificada y documentación de la fase validada y consolidada. |
| 1 | Limpieza y preparación del proyecto | Cierre de la fase 0. | Dependencias generadas fuera del índice, archivos de bloqueo conservados e instalación y arranque de desarrollo reproducibles. |
| 2 | Actualización de PHP y Laravel | Entorno reproducible de la fase 1. | Compatibilidad de runtime, framework y paquetes validada. PHP 8.5 y Laravel 13 como objetivo, con instalación y pruebas pertinentes correctas. Cualquier ajuste de versiones se acuerda en esa fase. |
| 3 | Modernización del frontend | Base de Laravel y compilación reproducible. | Blade, Bootstrap y Vite actualizados según compatibilidad. Compilación de producción correcta y flujos existentes revisados en tamaños de pantalla representativos. |
| 4 | Modernización de la base de datos | Runtime, esquema y flujos actuales inventariados. | Compatibilidad con MySQL 8.4 LTS validada. Migraciones ensayadas con datos de prueba, integridad comprobada y procedimiento de recuperación documentado. |
| 5 | Refactorización de la arquitectura backend | Base de aplicación y esquema de las fases 2 y 4. | Responsabilidades de rutas, controladores, modelos y lógica de dominio delimitadas. Contratos y flujos cubiertos conservados salvo cambios aprobados. |
| 6 | Autenticación, autorización y seguridad | Arquitectura backend de la fase 5. | Flujos de autenticación y matriz de acceso revisados. Pruebas que cubran acceso permitido y denegado en operaciones sensibles. |
| 7 | Gestión de perfiles de usuario | Autenticación y permisos de la fase 6. | Consulta y edición del perfil con validación y control de titularidad. Casos válidos y no autorizados cubiertos. |
| 8 | Gestión de actividades deportivas | Modelo de datos y permisos de las fases 4 y 6. | Operaciones de actividad acordadas con validación y permisos. Flujos principales cubiertos por pruebas funcionales. |
| 9 | Participantes, aforo y listas de espera | Actividades de la fase 8. | Inscripción, baja, límite de plazas y lista de espera comprobados. Casos de aforo completo y operaciones concurrentes que afecten al límite cubiertos. |
| 10 | Geolocalización y mapas | Actividades y sus datos de ubicación disponibles. | Mapa Leaflet según la orientación prevista, ubicaciones válidas representadas y tratamiento de permisos o ubicaciones ausentes. Proveedor y condiciones de uso por validar. |
| 11 | Buscador y filtros avanzados | Datos de actividades y ubicaciones de las fases 8 a 10. | Búsqueda y filtros acordados combinables y paginados. Consultas y casos sin resultados verificados con datos representativos. |
| 12 | Notificaciones y correo electrónico | Flujos y eventos de perfiles, actividades y participantes. | Notificaciones de los eventos acordados comprobadas. Correo de prueba capturado por Mailpit en local, sin entrega real durante las pruebas. |
| 13 | Panel de administración | Permisos de la fase 6 y operaciones de dominio disponibles. | Acciones administrativas acordadas accesibles solo con los permisos correspondientes. Validación y pruebas de acceso y de operaciones sensibles. |
| 14 | Diseño y experiencia de usuario (UX/UI) | Frontend y flujos principales disponibles. | Recorridos principales revisados en móvil y escritorio, con comprobaciones de accesibilidad y estados de carga, error y vacío donde apliquen. |
| 15 | API REST y documentación OpenAPI | Operaciones de dominio y permisos estables. | Endpoints acordados con validación, autorización y respuestas coherentes. Contrato OpenAPI comprobado contra la implementación. |
| 16 | Pruebas automatizadas | Flujos web y API definidos en las fases anteriores. | Suite unitaria, funcional, de integración y de seguridad ejecutable en un entorno aislado, con escenarios críticos de dominio y acceso cubiertos. |
| 17 | Docker y contenerización | Runtime, base de datos, activos y pruebas reproducibles. | Docker Compose levanta la aplicación y sus servicios locales documentados, incluidos MySQL y Mailpit según compatibilidad. Arranque desde una instalación limpia verificado. |
| 18 | GitHub Actions, CI/CD y calidad del código | Compilación y pruebas reproducibles de las fases 16 y 17. | Workflow de GitHub Actions que ejecute las comprobaciones acordadas de instalación, calidad, compilación y pruebas. Credenciales gestionadas fuera del repositorio y despliegue definido si se aprueba un destino. |
| 19 | Auditoría final del proyecto | Implementación y controles de CI disponibles. | Revisión de seguridad, integridad, pruebas y configuración reproducible. Hallazgos clasificados y bloqueos de publicación tratados o aceptados explícitamente. |
| 20 | Documentación y preparación del portfolio | Auditoría de la fase 19. | README y materiales del portfolio con instalación, arquitectura, demostración y decisiones técnicas comprobables. Preparación para CV y entrevistas revisada. |
| 21 | Presentación profesional y publicación en LinkedIn | Materiales revisados de la fase 20. | Presentación con demo y enlaces comprobados, adaptada a recruiters y entrevistas. Publicación de LinkedIn únicamente tras autorización expresa. |

## Fase 0 · Comprobaciones y subfases registradas

El inventario inicial se conserva sin numeración. Las subfases enumeradas corresponden a las que se acordaron durante la preparación y el saneamiento.

| Fase | Objetivo | Depende de | Criterio de aceptación |
| --- | --- | --- | --- |
| Comprobación inicial | Establecer la referencia del entorno y las dependencias declaradas. | Acceso de lectura al repositorio de trabajo. | Directorio, remoto, rama, HEAD, estado y herramientas inventariados. |
| 0.7.1 | Preparar la protección de archivos de entorno. | Comprobación inicial. | Eliminación de `.env` preparada, reglas de exclusión verificadas y plantilla con valores de ejemplo y transporte de correo `log`. |
| 0.7.2 | Delimitar la exposición histórica mediante metadatos. | 0.7.1. | Inventario de commits, rutas y referencias relevantes, con un plan de saneamiento que proteja el contenido legítimo. |
| 0.7.3.1 | Preparar las herramientas de saneamiento y escaneo. | 0.7.2. | Python, pip, git-filter-repo y Gitleaks instalados y verificados fuera del repositorio. |
| 0.7.3.2 | Establecer la referencia del escaneo automatizado. | 0.7.2 y 0.7.3.1. | Historial y árbol de trabajo escaneados con redacción completa. Alcance, códigos de salida y hallazgos clasificados. |
| 0.7.3.3 | Crear un espejo independiente y preservar los dos archivos seguros. | 0.7.3.2 y autorización para consultar y clonar. | Referencias del espejo iguales a las anunciadas por GitHub, almacén de objetos independiente, `git fsck --full` correcto y SHA-256 de las dos copias coincidentes. |
| 0.7.3.4.1 | Reescribir el historial del espejo para retirar `.env`. | 0.7.3.3 y autorización de reescritura. | Ruta y blob históricos ausentes, integridad correcta y contenido legítimo de cada árbol conservado según `commit-map`. |
| 0.7.3.4.2 | Auditar el historial saneado y los archivos preservados. | 0.7.3.4.1 y escaneo de referencia de 0.7.3.2. | Cobertura de los cinco commits, comparación de árboles correcta, escaneo de los insumos y revisión de cualquier hallazgo nuevo. |
| 0.7.3.4.3 | Incorporar `.gitignore` y `.env.example` en `Meet-Fit-Clean`. | 0.7.3.4.2 y autorización de clon y commit. | Clon independiente, SHA-256 de ambos archivos conservado tras normalización, un commit autorizado con solo esos cambios, seis commits y árbol limpio. |
| 0.7.3.5 | Publicar el historial saneado en `main`. | 0.7.3.4.3, inventario remoto esperado y autorización explícita de publicación. | Envío limitado a `main` con lease explícito del SHA anterior. SHA publicado e inventario de referencias comprobados después. |
| 0.7.4 | Verificar la publicación y preparar el relevo del entorno de trabajo. | 0.7.3.5. | Historial anunciado idéntico al clon limpio, `.env` ausente e ignorado, plan de sustitución y datos preparados para una posible solicitud a GitHub Support. |
| 0.7.5 | Sincronizar el clon limpio y abrir la rama de modernización. | 0.7.4 y autorización de cambio de remoto y rama. | `origin` oficial, `main` y `origin/main` en el commit saneado y `feature/modernization` activa desde ese commit con árbol limpio. |
| 0.7.6 | Crear las instrucciones permanentes del proyecto. | 0.7.5 y autorización de escritura. | Solo `AGENTS.md` añadido al árbol de trabajo. Upstream `origin/main` de `main` verificado. |
| 0.7.7 | Documentar el roadmap oficial, las evidencias y el siguiente paso. | 0.7.6, planificación oficial y autorización de escritura. | `ROADMAP.md` y `PROGRESS.md` coherentes con las evidencias, con `AGENTS.md` intacto y los tres documentos como únicos cambios del árbol de trabajo. |

## Transición a fase 1

La fase 1 sigue a la validación y consolidación de la documentación de la fase 0. Para la fase 1 se propone retirar `vendor/` y `node_modules/` del índice, con los archivos de bloqueo como base de la instalación reproducible.
